<?php

namespace App\Http\Controllers;

use App\Helpers\ResellerHelper;
use App\Models\ResellerCommission;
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

            $dashboard = compact('monthCount', 'totalCommission', 'history', 'emptyProducts');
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

        $totalCommissionAll = (int) ResellerCommission::sum('commission_amount');
        $totalResellers = User::where('is_reseller', true)->count();

        return view('admin.reseller.index', compact(
            'settings', 'categories', 'resellers', 'recentCommissions', 'totalCommissionAll', 'totalResellers'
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

        Setting::set('reseller_commission_values', json_encode($percents));
        Setting::set('reseller_wa_group', trim((string) ($validated['reseller_wa_group'] ?? '')));
        Setting::set('reseller_active', $request->has('reseller_active') ? '1' : '0');

        return back()->with('success', 'Pengaturan reseller berhasil disimpan.');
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
