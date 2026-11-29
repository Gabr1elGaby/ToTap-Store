<?php

namespace App\Http\Controllers;

use App\Helpers\InvoiceHelper;
use App\Models\Deposit;
use App\Services\FintarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DepositController extends Controller
{
    public function index()
    {
        // Otomatis bersihkan tagihan pending yang sudah lewat 15 menit
        \Illuminate\Support\Facades\Artisan::call('invoices:delete-expired-pending');

        $user = Auth::user();
        $deposits = Deposit::where('user_id', $user->id)->latest()->paginate(10);
        $presets = [10000, 20000, 50000, 100000, 200000, 500000];

        return view('deposit.index', compact('user', 'deposits', 'presets'));
    }

    public function process(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:5000|max:5000000',
        ], [
            'amount.required' => 'Silakan pilih atau masukkan nominal isi saldo.',
            'amount.min' => 'Nominal isi saldo minimal adalah Rp5.000.',
            'amount.max' => 'Nominal isi saldo maksimal adalah Rp5.000.000.',
        ]);

        $amount = (int) $request->amount;
        $invoiceId = InvoiceHelper::generateDepositInvoice();
        $user = Auth::user();

        // Satu-satunya gateway QRIS adalah Fintar: buat transaksi QRIS
        // dinamis di Fintar. Biaya QRIS dibebankan ke pembeli (gross up):
        // pembeli membayar nominal + biaya, saldo yang masuk tetap nominal.
        $qrisFeeCalc = \App\Helpers\QrisFeeHelper::grossUp($amount);
        $qrisFee = $qrisFeeCalc['fee'];
        $payAmount = $qrisFeeCalc['total'];

        $fintar = app(FintarService::class);
        $fintarRes = $fintar->createTransaction([
            'external_id'    => $invoiceId,
            'amount'         => $payAmount,
            'product_name'   => 'Isi Saldo Akun ToTap Store',
            'customer_name'  => $user->name ?? 'Pelanggan ToTap',
            'customer_email' => $user->email ?? 'customer@totapstore.com',
            'return_url'     => 'https://totapstore.com/deposit/' . $invoiceId,
        ]);

        if (empty($fintarRes['success'])) {
            \Illuminate\Support\Facades\Log::error('Fintar deposit creation failed: ' . ($fintarRes['message'] ?? ''));
            return back()->with('error', 'Pembayaran QRIS sedang bermasalah. Silakan coba lagi beberapa saat lagi.');
        }

        $deposit = Deposit::create([
            'id'             => $invoiceId,
            'user_id'        => Auth::id(),
            'amount'         => $amount,
            'payment_method' => 'qris',
            'status'         => 'pending',
            'snap_token'     => json_encode([
                'type'         => 'dynamic_qris',
                'gateway'      => 'fintar',
                'fintar_id'    => $fintarRes['id'] ?? null,
                'method'       => 'qris',
                'qr_string'    => $fintarRes['qr_string'] ?? null,
                'qr_url'       => $fintarRes['qr_url'] ?? null,
                'checkout_url' => $fintarRes['checkout_url'] ?? null,
                'base_amount'  => $amount,
                'qris_fee'     => $qrisFee,
                'unique_code'  => 0,
                'amount'       => $payAmount,
            ]),
        ]);

        return redirect()->route('deposit.show', $deposit->id);
    }

    public function show($id)
    {
        $user = Auth::user();
        $deposit = Deposit::where('id', $id)->where('user_id', $user->id)->firstOrFail();

        $snapData = json_decode($deposit->snap_token, true) ?? [];
        // Hanya tampilkan QRIS dari Fintar. Deposit lama tanpa qr_string
        // Fintar tidak lagi difallback ke QRIS statis.
        $qrisString = $snapData['qr_string'] ?? null;

        return view('deposit.show', compact('deposit', 'qrisString'));
    }

    public function statusApi($id)
    {
        $deposit = Deposit::where('id', $id)->where('user_id', Auth::id())->firstOrFail();

        // Jika webhook belum sampai, verifikasi langsung ke Fintar.
        if ($deposit->status === 'pending') {
            $snapData = json_decode($deposit->snap_token, true) ?? [];
            if (($snapData['gateway'] ?? '') === 'fintar' && !empty($snapData['fintar_id'])) {
                $check = app(FintarService::class)->checkTransaction($snapData['fintar_id']);
                if (!empty($check['is_paid'])) {
                    \Illuminate\Support\Facades\DB::transaction(function () use ($deposit) {
                        $fresh = Deposit::where('id', $deposit->id)->lockForUpdate()->first();
                        if ($fresh && $fresh->status === 'pending') {
                            $fresh->update(['status' => 'success', 'paid_at' => now()]);
                            $fresh->user?->increment('balance', (int) $fresh->amount);
                        }
                    });
                    $deposit->refresh();
                }
            }
        }

        return response()->json([
            'id'     => $deposit->id,
            'status' => $deposit->status,
            'paid'   => in_array($deposit->status, ['success', 'paid']),
        ]);
    }
}
