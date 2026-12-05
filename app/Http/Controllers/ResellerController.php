<?php

namespace App\Http\Controllers;

use App\Helpers\ResellerHelper;
use App\Models\ResellerCommission;
use App\Models\ResellerWithdrawal;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ResellerController extends Controller
{
    /**
     * Halaman reseller: penjelasan keuntungan + formulir pendaftaran
     * untuk yang belum bergabung, dasbor untuk yang sudah jadi reseller.
     */
    public function index()
    {
        ResellerHelper::ensureSchema();
        $settings = ResellerHelper::getSettings();
        $categories = ResellerHelper::$categories;
        $user = auth()->user();

        $dashboard = null;
        if ($user && $user->is_reseller) {
            $monthCount = ResellerCommission::where('reseller_user_id', $user->id)
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count();
            $totalCommission = (int) ResellerCommission::where('reseller_user_id', $user->id)->sum('commission_amount');
            $history = ResellerCommission::where('reseller_user_id', $user->id)
                ->latest()
                ->paginate(15);

            // Info produk yang stoknya kosong, memakai aturan yang sama
            // seperti halaman produk: status bukan available, atau punya
            // kolam stok fisik yang sudah habis. Layanan Transfer Saldo
            // dikecualikan karena stok produknya tidak menentukan layanan
            // bisa dipakai atau tidak.
            $emptyProducts = \App\Models\GameProduct::with('game:id,name,category')
                ->withCount([
                    'stocks as stocks_total',
                    'stocks as stocks_available' => function ($q) {
                        $q->where('status', 'available');
                    },
                ])
                ->get()
                ->filter(function ($prod) {
                    $category = strtolower($prod->game->category ?? '');
                    if (str_contains($category, 'transfer')) {
                        return false;
                    }
                    if ($prod->status === 'discontinued') {
                        return false; // sudah tidak dijual, bukan stok kosong
                    }
                    if ($prod->status !== 'available') {
                        return true;
                    }
                    return $prod->stocks_total > 0 && $prod->stocks_available <= 0;
                })
                ->map(fn ($prod) => [
                    'game_name' => $prod->game->name ?? '-',
                    'product_name' => $prod->name,
                ])
                ->sortBy([['game_name', 'asc'], ['product_name', 'asc']])
                ->values();

            $withdrawals = ResellerWithdrawal::where('user_id', $user->id)
                ->latest()
                ->take(10)
                ->get();
            $lastWithdrawal = $withdrawals->first();

            $dashboard = compact('monthCount', 'totalCommission', 'history', 'emptyProducts', 'withdrawals', 'lastWithdrawal');
        }

        return view('reseller.index', compact('settings', 'categories', 'user', 'dashboard'));
    }

    /**
     * Daftar jadi reseller: langsung aktif, kode referral dipilih sendiri
     * dan harus unik. Admin dapat menonaktifkan reseller kapan pun.
     */
    public function register(Request $request)
    {
        ResellerHelper::ensureSchema();
        $user = auth()->user();

        if ($user->is_reseller) {
            return redirect()->route('reseller.index')->with('success', 'Anda sudah terdaftar sebagai reseller.');
        }

        $validated = $request->validate([
            'referral_code' => [
                'required', 'string', 'min:4', 'max:20', 'regex:/^[A-Za-z0-9_]+$/',
                Rule::unique('users', 'referral_code'),
            ],
        ], [
            'referral_code.regex' => 'Kode referral hanya boleh berisi huruf, angka, dan garis bawah.',
            'referral_code.unique' => 'Kode referral itu sudah dipakai reseller lain. Silakan pilih kode lain.',
        ]);

        $user->update([
            'is_reseller' => true,
            'referral_code' => strtoupper($validated['referral_code']),
            'reseller_joined_at' => now(),
        ]);

        return redirect()->route('reseller.index')
            ->with('success', 'Selamat! Anda resmi menjadi Reseller ToTap Store. Bagikan link referral Anda dan mulai kumpulkan komisi.');
    }

    // ==================== ADMIN ====================

    /**
     * Ajukan penarikan komisi: saldo langsung dipotong sebesar nominal +
     * biaya penarikan sebagai pengunci, dan dikembalikan utuh bila admin
     * menolak permintaan. Tujuan tersimpan di permintaan ini (snapshot),
     * dan permintaan terakhir dipakai untuk mengisi awal formulir.
     */
    public function withdrawStore(Request $request)
    {
        ResellerHelper::ensureSchema();
        $user = auth()->user();
        abort_unless($user && $user->is_reseller, 403);

        $settings = ResellerHelper::getSettings();
        $fee = (int) $settings['withdraw_fee'];
        $min = (int) $settings['min_withdraw'];

        $balance = (int) floor((float) $user->balance);
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'destination_type' => 'required|in:bank,ewallet',
            'destination_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:50',
            'account_name' => 'required|string|max:100',
            'amount' => 'required|integer|min:' . max(1, $min) . '|max:' . max(0, $balance),
        ], [
            'amount.min' => 'Minimal penarikan adalah Rp ' . number_format($min, 0, ',', '.') . '.',
            'amount.max' => 'Nominal penarikan tidak boleh melebihi Saldo Akun Anda (Rp ' . number_format($balance, 0, ',', '.') . ').',
        ]);

        if ((int) $validated['amount'] <= $fee) {
            return back()->with('error', 'Nominal penarikan harus lebih besar dari biaya penarikan Rp ' . number_format($fee, 0, ',', '.') . '.')->withInput();
        }

        // Biaya penarikan dipotong dari nominal: saldo berkurang sebesar
        // nominal, reseller menerima nominal dikurangi biaya.
        $total = (int) $validated['amount'];

        $withdrawal = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $validated, $fee, $total) {
            $locked = User::where('id', $user->id)->lockForUpdate()->first();
            if ((float) $locked->balance < $total) {
                return null;
            }
            $locked->decrement('balance', $total);

            return ResellerWithdrawal::create([
                'user_id' => $user->id,
                'amount' => (int) $validated['amount'],
                'fee' => $fee,
                'destination_type' => $validated['destination_type'],
                'destination_name' => $validated['destination_name'],
                'account_number' => $validated['account_number'],
                'account_name' => $validated['account_name'],
                'email' => $validated['email'],
                'status' => 'pending',
            ]);
        });

        if (!$withdrawal) {
            return back()->with('error', 'Saldo Akun tidak cukup untuk penarikan ini.')->withInput();
        }

        return back()->with('success', 'Permintaan penarikan terkirim. Saldo sebesar Rp ' . number_format($total, 0, ',', '.') . ' sudah dikunci; Anda akan menerima Rp ' . number_format($total - $fee, 0, ',', '.') . ' di tujuan setelah admin mentransfer dan mengirim buktinya.');
    }

    public function adminIndex()
    {
        ResellerHelper::ensureSchema();
        $settings = ResellerHelper::getSettings();
        $categories = ResellerHelper::$categories;

        $resellers = User::where('is_reseller', true)
            ->withCount(['resellerCommissions as attributed_transactions'])
            ->withSum('resellerCommissions as total_commission', 'commission_amount')
            ->orderBy('reseller_joined_at', 'desc')
            ->paginate(20);

        $recentCommissions = ResellerCommission::with('reseller')
            ->latest()
            ->take(20)
            ->get();

        $pendingWithdrawals = ResellerWithdrawal::with('user')
            ->where('status', 'pending')
            ->oldest()
            ->get();
        $recentWithdrawals = ResellerWithdrawal::with('user')
            ->whereIn('status', ['completed', 'rejected'])
            ->latest()
            ->take(20)
            ->get();

        $totalCommissionAll = (int) ResellerCommission::sum('commission_amount');
        $totalResellers = User::where('is_reseller', true)->count();

        return view('admin.reseller.index', compact(
            'settings', 'categories', 'resellers', 'recentCommissions', 'totalCommissionAll', 'totalResellers',
            'pendingWithdrawals', 'recentWithdrawals'
        ));
    }

    public function adminUpdateSettings(Request $request)
    {
        ResellerHelper::ensureSchema();

        $rules = [
            'reseller_wa_group' => 'nullable|string|max:255',
            'percents' => 'required|array',
        ];
        foreach (array_keys(ResellerHelper::$categories) as $code) {
            $rules['percents.' . $code] = 'required|numeric|min:0|max:100';
        }
        $validated = $request->validate($rules);

        $percents = [];
        foreach (array_keys(ResellerHelper::$categories) as $code) {
            $percents[$code] = (float) $validated['percents'][$code];
        }

        Setting::set('reseller_withdraw_fee', (string) max(0, (int) $request->input('reseller_withdraw_fee', 2500)));
        Setting::set('reseller_min_withdraw', (string) max(0, (int) $request->input('reseller_min_withdraw', 50000)));
        Setting::set('reseller_commission_values', json_encode($percents));
        Setting::set('reseller_wa_group', trim((string) ($validated['reseller_wa_group'] ?? '')));
        Setting::set('reseller_active', $request->has('reseller_active') ? '1' : '0');

        return back()->with('success', 'Pengaturan reseller berhasil disimpan.');
    }

    /**
     * Tandai penarikan selesai: admin mengunggah bukti transfer dan bukti
     * itu dikirim ke email yang ditulis reseller pada formulir penarikan.
     * Saldo sudah dipotong saat permintaan dibuat, jadi tidak berubah lagi.
     */
    public function adminCompleteWithdrawal(Request $request, $id)
    {
        ResellerHelper::ensureSchema();
        $withdrawal = ResellerWithdrawal::where('id', $id)->where('status', 'pending')->firstOrFail();

        $request->validate([
            'proof_image' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        $uploadDir = public_path('images/proofs');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        $file = $request->file('proof_image');
        $fileName = time() . '_wdproof_' . \Illuminate\Support\Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($uploadDir, $fileName);
        $proofPath = 'images/proofs/' . $fileName;

        $withdrawal->update([
            'status' => 'completed',
            'proof_image' => $proofPath,
            'proof_sent_at' => now(),
        ]);

        try {
            \Illuminate\Support\Facades\Mail::to($withdrawal->email)->send(new \App\Mail\WithdrawalProofMail($withdrawal->fresh(), $proofPath));
        } catch (\Throwable $e) {
            return back()->with('error', 'Penarikan ditandai selesai, tetapi email bukti gagal dikirim: ' . $e->getMessage());
        }

        return back()->with('success', 'Penarikan ' . $withdrawal->user->name . ' selesai dan bukti terkirim ke ' . $withdrawal->email . '.');
    }

    /**
     * Tolak penarikan: saldo yang dikunci (nominal + biaya) dikembalikan
     * utuh ke Saldo Akun reseller.
     */
    public function adminRejectWithdrawal($id)
    {
        ResellerHelper::ensureSchema();
        $withdrawal = ResellerWithdrawal::where('id', $id)->where('status', 'pending')->firstOrFail();

        \Illuminate\Support\Facades\DB::transaction(function () use ($withdrawal) {
            $withdrawal->update(['status' => 'rejected']);
            User::where('id', $withdrawal->user_id)->increment('balance', (int) $withdrawal->amount);
        });

        return back()->with('success', 'Penarikan ' . $withdrawal->user->name . ' ditolak dan saldonya dikembalikan.');
    }

    public function adminToggle(User $user)
    {
        ResellerHelper::ensureSchema();

        $user->update([
            'is_reseller' => !$user->is_reseller,
            'reseller_joined_at' => !$user->is_reseller ? ($user->reseller_joined_at ?? now()) : $user->reseller_joined_at,
        ]);

        $status = $user->is_reseller ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Reseller {$user->name} berhasil {$status}.");
    }
}
