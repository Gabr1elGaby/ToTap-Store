<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CvPaymentController extends Controller
{
    /**
     * Ambil CV beserta template-nya dari access_token (atau id lama).
     */
    private function findCv($token)
    {
        return DB::table('cvs')
            ->join('cv_templates', 'cvs.template_id', '=', 'cv_templates.id')
            ->where('cvs.access_token', $token)
            ->orWhere('cvs.id', $token)
            ->select('cvs.*', 'cv_templates.name as template_name', 'cv_templates.price', 'cv_templates.slug as template_slug')
            ->first();
    }

    private function authorizeOwner($cv): void
    {
        // Owner check: if cv has user_id and user is logged in, ensure ownership unless admin
        if ($cv->user_id && auth()->check() && auth()->id() !== $cv->user_id && !auth()->user()->is_admin) {
            abort(403, 'Akses tidak diizinkan untuk CV ini.');
        }
    }

    /**
     * Batas pembayaran invoice CV: 24 jam sejak CV dibuat, sama seperti
     * masa berlaku QRIS/VA Fintar yang diterbitkan untuk invoice ini.
     */
    private function expiresAt($cv): \Carbon\Carbon
    {
        return \Carbon\Carbon::parse($cv->created_at ?? now())->addHours(24);
    }

    private function isExpired($cv): bool
    {
        return ($cv->status ?? 'PENDING') !== 'PAID' && now()->greaterThan($this->expiresAt($cv));
    }

    public function show(Request $request, $token)
    {
        $cv = $this->findCv($token);

        if (!$cv) {
            abort(404, 'CV not found');
        }

        $this->authorizeOwner($cv);

        $isPaid = ($cv->status ?? 'PENDING') === 'PAID';
        $expiresAt = $this->expiresAt($cv);
        $isExpired = $this->isExpired($cv);

        // Pilihan metode pembayaran lewat query string; QRIS adalah
        // perilaku lama dan tetap menjadi bawaan.
        $method = strtolower((string) $request->query('method', 'qris'));
        if (!in_array($method, ['qris', 'va', 'saldo'], true)) {
            $method = 'qris';
        }

        $vaBanks = \App\Services\FintarService::VA_BANKS;
        $bankSlug = strtolower((string) $request->query('bank', 'bri'));
        $bankCode = 'va_' . $bankSlug;
        if (!isset($vaBanks[$bankCode])) {
            $bankCode = 'va_bri';
            $bankSlug = 'bri';
        }

        $price = (int) $cv->price;
        $qrString = null;
        $vaNumber = null;
        $vaBankName = $vaBanks[$bankCode];
        $vaInstructions = null;
        $paymentError = null;

        if ($method === 'va') {
            // Biaya VA Fintar dibebankan ke pembeli (gross up).
            $feeCalc = \App\Helpers\VaFeeHelper::grossUp($price);
            $fee = $feeCalc['fee'];
            $payTotal = $feeCalc['total'];
            $feeLabel = 'Biaya Virtual Account';
        } elseif ($method === 'saldo') {
            $fee = 0;
            $payTotal = $price;
            $feeLabel = 'Biaya Saldo Akun';
        } else {
            // Biaya QRIS Fintar dibebankan ke pembeli (gross up).
            $feeCalc = \App\Helpers\QrisFeeHelper::grossUp($price);
            $fee = $feeCalc['fee'];
            $payTotal = $feeCalc['total'];
            $feeLabel = 'Biaya QRIS';
        }

        // Transaksi Fintar hanya dibuat untuk metode yang sedang dibuka,
        // dan tidak dibuat lagi untuk invoice yang sudah kedaluwarsa.
        if (!$isPaid && !$isExpired && $method === 'qris') {
            $cacheKey = 'cv_fintar_qr_v2_' . $cv->id;
            $cached = Cache::get($cacheKey);

            if (!empty($cached['qr_string'])) {
                $qrString = $cached['qr_string'];
            } else {
                // Satu-satunya gateway QRIS adalah Fintar. external_id
                // CV-{id} dipertahankan agar invoice lama tetap valid.
                $fintarRes = app(\App\Services\FintarService::class)->createTransaction([
                    'external_id'    => 'CV-' . $cv->id,
                    'amount'         => $payTotal,
                    'product_name'   => 'CV ATS - ' . ($cv->template_name ?? 'Template CV'),
                    'customer_name'  => $cv->name ?? 'Pelanggan ToTap',
                    'customer_email' => $cv->email ?? 'customer@totapstore.com',
                    'return_url'     => 'https://totapstore.com/checkout/cv/' . ($cv->access_token ?? $cv->id),
                ]);

                if (!empty($fintarRes['success']) && !empty($fintarRes['qr_string'])) {
                    $qrString = $fintarRes['qr_string'];
                    Cache::put($cacheKey, [
                        'fintar_id' => $fintarRes['id'] ?? null,
                        'qr_string' => $qrString,
                    ], now()->addHours(24));
                } else {
                    Log::error('Fintar CV creation failed for CV #' . $cv->id . ': ' . ($fintarRes['message'] ?? ''));
                    $paymentError = 'QRIS pembayaran sedang tidak tersedia. Silakan muat ulang halaman ini beberapa saat lagi, atau pilih metode pembayaran lain. Jangan membayar ke QRIS lain.';
                }
            }
        }

        if (!$isPaid && !$isExpired && $method === 'va') {
            $cacheKey = 'cv_fintar_va_' . $cv->id . '_' . $bankSlug;
            $cached = Cache::get($cacheKey);

            if (!empty($cached['va_number'])) {
                $vaNumber = $cached['va_number'];
                $vaBankName = $cached['va_bank_name'] ?? $vaBankName;
                $vaInstructions = $cached['instructions'] ?? null;
            } else {
                // external_id unik per bank agar tidak bentrok dengan
                // transaksi QRIS CV-{id}; webhook membaca awalan CV-
                // lalu mengambil id CV dari angka sesudahnya.
                $fintarRes = app(\App\Services\FintarService::class)->createVaTransaction([
                    'external_id'    => 'CV-' . $cv->id . '-VA-' . strtoupper($bankSlug),
                    'amount'         => $payTotal,
                    'bank_code'      => $bankCode,
                    'product_name'   => 'CV ATS - ' . ($cv->template_name ?? 'Template CV'),
                    'customer_name'  => $cv->name ?? 'Pelanggan ToTap',
                    'customer_email' => $cv->email ?? 'customer@totapstore.com',
                    'return_url'     => 'https://totapstore.com/checkout/cv/' . ($cv->access_token ?? $cv->id),
                ]);

                if (!empty($fintarRes['success']) && !empty($fintarRes['va_code'])) {
                    $vaNumber = $fintarRes['va_code'];
                    $vaBankName = $fintarRes['va_bank_name'] ?? $vaBankName;
                    $vaInstructions = $fintarRes['instructions'] ?? null;
                    Cache::put($cacheKey, [
                        'fintar_id' => $fintarRes['id'] ?? null,
                        'va_number' => $vaNumber,
                        'va_bank_name' => $vaBankName,
                        'instructions' => $vaInstructions,
                    ], now()->addHours(24));
                } else {
                    Log::error('Fintar CV VA creation failed for CV #' . $cv->id . ' bank ' . $bankCode . ': ' . ($fintarRes['message'] ?? ''));
                    $paymentError = 'Virtual Account ' . $vaBankName . ' sedang tidak tersedia. Silakan coba bank lain atau metode pembayaran lain beberapa saat lagi.';
                }
            }
        }

        $userBalance = auth()->check() ? (float) auth()->user()->balance : 0;

        // Nama variabel lama dipertahankan untuk tampilan.
        $qrisFee = $fee;

        return view('checkout.cv', compact(
            'cv', 'qrString', 'qrisFee', 'payTotal',
            'method', 'bankSlug', 'bankCode', 'vaBanks',
            'vaNumber', 'vaBankName', 'vaInstructions',
            'fee', 'feeLabel', 'paymentError',
            'expiresAt', 'isExpired', 'userBalance'
        ));
    }

    /**
     * Bayar CV memakai Saldo Akun: potong saldo dan tandai PAID dalam
     * satu transaksi database dengan kunci baris user dan baris CV,
     * supaya klik ganda tidak memotong saldo dua kali.
     */
    public function payWithBalance($token)
    {
        $cv = $this->findCv($token);

        if (!$cv) {
            abort(404, 'CV not found');
        }

        $this->authorizeOwner($cv);

        $invoiceUrl = route('cv.checkout.show', $cv->access_token ?? $cv->id);

        if (($cv->status ?? 'PENDING') === 'PAID') {
            return redirect($invoiceUrl)->with('success', 'CV ini sudah lunas, PDF-nya bisa langsung diunduh.');
        }

        if ($this->isExpired($cv)) {
            return redirect($invoiceUrl)->with('error', 'Invoice CV ini sudah kedaluwarsa. Silakan buat CV baru dari halaman template.');
        }

        if (!auth()->check()) {
            return redirect($invoiceUrl . '?method=saldo')->with('error', 'Silakan login terlebih dahulu untuk membayar memakai Saldo Akun.');
        }

        // Saldo yang dipotong adalah saldo pemilik CV sendiri.
        if ($cv->user_id && (int) $cv->user_id !== (int) auth()->id()) {
            return redirect($invoiceUrl . '?method=saldo')->with('error', 'Pembayaran Saldo Akun hanya bisa dilakukan oleh pemilik CV ini. Silakan pilih QRIS atau Virtual Account.');
        }

        $price = (int) $cv->price;
        $userId = auth()->id();

        $result = DB::transaction(function () use ($cv, $price, $userId) {
            $lockedCv = DB::table('cvs')->where('id', $cv->id)->lockForUpdate()->first();
            if (!$lockedCv || ($lockedCv->status ?? 'PENDING') === 'PAID') {
                return 'already_paid';
            }

            $lockedUser = \App\Models\User::where('id', $userId)->lockForUpdate()->first();
            if (!$lockedUser || (float) $lockedUser->balance < $price) {
                return 'insufficient';
            }

            $lockedUser->decrement('balance', $price);
            DB::table('cvs')->where('id', $cv->id)->update([
                'status' => 'PAID',
                'updated_at' => now(),
            ]);

            return 'paid';
        });

        if ($result === 'insufficient') {
            $balance = (float) auth()->user()->fresh()->balance;
            return redirect($invoiceUrl . '?method=saldo')->with('error',
                'Saldo Akun Anda (Rp' . number_format($balance, 0, ',', '.') . ') tidak mencukupi untuk pembayaran ini (Total Tagihan: Rp' . number_format($price, 0, ',', '.') . '). Silakan isi saldo dulu atau pilih QRIS / Virtual Account.');
        }

        return redirect($invoiceUrl)->with('success', 'Pembayaran memakai Saldo Akun berhasil. PDF CV Anda sudah aktif dan bisa diunduh.');
    }

    public function statusApi($token)
    {
        $cv = DB::table('cvs')
            ->where('access_token', $token)
            ->orWhere('id', $token)
            ->first();

        if (!$cv) {
            return response()->json(['status' => 'NOT_FOUND'], 404);
        }

        // Jika webhook belum sampai, verifikasi langsung ke Fintar untuk
        // semua referensi yang pernah diterbitkan bagi CV ini: QRIS dan
        // Virtual Account tiap bank. Satu saja lunas, CV ditandai PAID.
        if ($cv->status !== 'PAID') {
            $cacheKeys = ['cv_fintar_qr_v2_' . $cv->id];
            foreach (array_keys(\App\Services\FintarService::VA_BANKS) as $bankCode) {
                $cacheKeys[] = 'cv_fintar_va_' . $cv->id . '_' . substr($bankCode, 3);
            }

            foreach ($cacheKeys as $cacheKey) {
                $cached = Cache::get($cacheKey);
                if (empty($cached['fintar_id'])) {
                    continue;
                }

                $check = app(\App\Services\FintarService::class)->checkTransaction($cached['fintar_id']);
                if (!empty($check['is_paid'])) {
                    DB::table('cvs')->where('id', $cv->id)->update(['status' => 'PAID', 'updated_at' => now()]);
                    $cv->status = 'PAID';
                    break;
                }
            }
        }

        return response()->json([
            'status' => $cv->status,
            'is_paid' => ($cv->status === 'PAID'),
            'is_expired' => $this->isExpired($cv),
            'download_url' => route('cv.download', $cv->access_token ?? $cv->id),
        ]);
    }
}
