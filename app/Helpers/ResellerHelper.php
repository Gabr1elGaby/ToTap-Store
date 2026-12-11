<?php

namespace App\Helpers;

use App\Models\ResellerCommission;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class ResellerHelper
{
    public static array $categories = [
        'games'    => 'Top Up Game',
        'apps'     => 'Aplikasi Premium',
        'software' => 'Software',
        'voucher'  => 'Voucher',
        'transfer' => 'Transfer Saldo',
    ];

    public static array $defaultPercents = [
        'games'    => 2,
        'apps'     => 5,
        'software' => 5,
        'voucher'  => 2,
        'transfer' => 0,
    ];

    /**
     * Buat kolom dan tabel reseller secara lazy bila belum ada,
     * mengikuti pola yang sama dengan fitur lain di codebase ini.
     * Migrasi resmi tetap disediakan; fungsi ini pengaman runtime.
     */
    public static function ensureSchema(): void
    {
        try {
            if (!Schema::hasColumn('users', 'is_reseller')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->boolean('is_reseller')->default(false);
                    $table->string('referral_code', 30)->nullable();
                    $table->timestamp('reseller_joined_at')->nullable();
                });
            }
        } catch (\Throwable $e) {}

        try {
            if (!Schema::hasColumn('transactions', 'referral_referrer_id')) {
                Schema::table('transactions', function (Blueprint $table) {
                    $table->unsignedBigInteger('referral_referrer_id')->nullable();
                });
            }
        } catch (\Throwable $e) {}

        try {
            if (!Schema::hasTable('reseller_withdrawals')) {
                Schema::create('reseller_withdrawals', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id');
                    $table->unsignedBigInteger('amount');
                    $table->unsignedBigInteger('fee')->default(0);
                    $table->string('destination_type', 20)->default('bank');
                    $table->string('destination_name');
                    $table->string('account_number');
                    $table->string('account_name');
                    $table->string('email');
                    $table->string('status', 20)->default('pending');
                    $table->string('proof_image')->nullable();
                    $table->timestamp('proof_sent_at')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {}

        try {
            if (!Schema::hasTable('reseller_commissions')) {
                Schema::create('reseller_commissions', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('reseller_user_id');
                    $table->unsignedBigInteger('buyer_user_id')->nullable();
                    $table->string('transaction_id', 100)->unique();
                    $table->string('product_name')->nullable();
                    $table->string('category_code', 20)->default('games');
                    $table->unsignedBigInteger('base_amount')->default(0);
                    $table->decimal('percent', 5, 2)->default(0);
                    $table->unsignedBigInteger('commission_amount')->default(0);
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function getSettings(): array
    {
        $percents = self::$defaultPercents;
        $raw = Setting::get('reseller_commission_values');
        if (!empty($raw)) {
            $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
            if (is_array($decoded)) {
                foreach (self::$categories as $code => $label) {
                    if (isset($decoded[$code]) && is_numeric($decoded[$code])) {
                        $percents[$code] = max(0, min(100, (float) $decoded[$code]));
                    }
                }
            }
        }

        return [
            'active'      => (string) Setting::get('reseller_active', '1') === '1',
            'wa_group'    => (string) (Setting::get('reseller_wa_group') ?? ''),
            'percents'    => $percents,
            'withdraw_fee' => max(0, (int) Setting::get('reseller_withdraw_fee', 2500)),
            'min_withdraw' => max(0, (int) Setting::get('reseller_min_withdraw', 50000)),
        ];
    }

    public static function percentForCategory(string $code, ?array $settings = null): float
    {
        $settings = $settings ?? self::getSettings();
        return (float) ($settings['percents'][$code] ?? 0);
    }

    /**
     * Cari reseller pemilik sebuah kode referral (tidak peka huruf besar kecil).
     */
    public static function findResellerByCode(?string $code): ?User
    {
        if (empty($code)) {
            return null;
        }
        $code = strtoupper(trim($code));
        if ($code === '') {
            return null;
        }

        try {
            return User::where('is_reseller', true)
                ->whereRaw('UPPER(referral_code) = ?', [$code])
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Tentukan reseller yang berhak atas komisi sebuah checkout.
     * Prioritas: kode referral yang diisi pembeli atau yang menempel dari
     * link referral (cookie/sesi). Kode milik pembeli sendiri tidak berlaku.
     * Mengembalikan id user reseller atau null.
     */
    public static function resolveReferrerId(?User $buyer, ?string $inputCode, ?string $cookieCode = null, ?string $sessionCode = null): ?int
    {
        self::ensureSchema();
        $settings = self::getSettings();
        if (!$settings['active']) {
            return null;
        }

        foreach ([$inputCode, $cookieCode, $sessionCode] as $code) {
            $reseller = self::findResellerByCode($code);
            if ($reseller && (!$buyer || (int) $reseller->id !== (int) $buyer->id)) {
                return (int) $reseller->id;
            }
        }

        return null;
    }

    public static function categoryCodeForTransaction(Transaction $transaction): string
    {
        try {
            $game = $transaction->game;
            if ($game) {
                $cat = strtolower($game->category ?? '');
                if (str_contains($cat, 'transfer')) {
                    return 'transfer';
                }
                return PromoHelper::resolveCategoryCode($game);
            }
        } catch (\Throwable $e) {}

        return 'games';
    }

    /**
     * Nominal dasar perhitungan komisi: harga produk setelah promo,
     * TIDAK termasuk Biaya QRIS (biaya itu milik gateway, bukan omzet).
     */
    public static function baseAmountForTransaction(Transaction $transaction): int
    {
        $snap = [];
        if (!empty($transaction->snap_token)) {
            $decoded = json_decode((string) $transaction->snap_token, true);
            if (is_array($decoded)) {
                $snap = $decoded;
            }
        }

        if (isset($snap['base_amount']) && (int) $snap['base_amount'] > 0) {
            return (int) $snap['base_amount'];
        }

        $amount = (int) $transaction->amount;
        if (isset($snap['qris_fee']) && (int) $snap['qris_fee'] > 0) {
            return max(0, $amount - (int) $snap['qris_fee']);
        }

        return $amount;
    }

    public static function productNameForTransaction(Transaction $transaction): string
    {
        try {
            $game = $transaction->game;
            $product = $transaction->gameProduct ?? $transaction->product ?? null;
            if ($game && $product) {
                return $game->name . ' (' . $product->name . ')';
            }
            if ($product) {
                return (string) $product->name;
            }
            if ($game) {
                return (string) $game->name;
            }
        } catch (\Throwable $e) {}

        return 'Produk ToTap Store';
    }

    /**
     * Kreditkan komisi reseller untuk sebuah transaksi yang sudah sukses.
     * Aman dipanggil berkali kali dari titik mana pun: transaksi yang sama
     * hanya menghasilkan satu komisi (transaction_id unik) dan komisi hanya
     * dibuat bila status transaksi success atau completed.
     *
     * Atribusi: kode referral yang tercatat di transaksi didahulukan;
     * bila tidak ada, pembelian oleh akun reseller sendiri menghasilkan
     * komisi untuk dirinya (jalur akun).
     */
    public static function creditForTransaction(Transaction $transaction): ?ResellerCommission
    {
        try {
            // Transaksi keranjang belanja komisinya dikreditkan per barang
            // oleh CartFulfillmentService; jalur induk ini harus dilewati
            // agar komisi tidak dobel.
            if ($transaction->isCart()) {
                return null;
            }

            self::ensureSchema();

            if (!in_array(strtolower((string) $transaction->status), ['success', 'completed'], true)) {
                return null;
            }

            $settings = self::getSettings();
            if (!$settings['active']) {
                return null;
            }

            if (ResellerCommission::where('transaction_id', $transaction->id)->exists()) {
                return null;
            }

            $referrer = null;
            if (!empty($transaction->referral_referrer_id)) {
                $candidate = User::find($transaction->referral_referrer_id);
                if ($candidate && $candidate->is_reseller) {
                    $referrer = $candidate;
                }
            }

            if (!$referrer && !empty($transaction->user_id)) {
                $buyer = $transaction->user ?? User::find($transaction->user_id);
                if ($buyer && $buyer->is_reseller) {
                    $referrer = $buyer;
                }
            }

            if (!$referrer) {
                return null;
            }

            // Pembeli tidak boleh memanen komisi dari kode referral miliknya sendiri.
            if (!empty($transaction->referral_referrer_id)
                && !empty($transaction->user_id)
                && (int) $transaction->user_id === (int) $referrer->id
                && (int) $transaction->referral_referrer_id === (int) $referrer->id) {
                return null;
            }

            $categoryCode = self::categoryCodeForTransaction($transaction);
            $percent = self::percentForCategory($categoryCode, $settings);
            if ($percent <= 0) {
                return null;
            }

            $baseAmount = self::baseAmountForTransaction($transaction);
            $commission = (int) floor($baseAmount * $percent / 100);
            if ($commission < 1) {
                return null;
            }

            $row = DB::transaction(function () use ($transaction, $referrer, $categoryCode, $baseAmount, $percent, $commission) {
                $row = ResellerCommission::create([
                    'reseller_user_id'  => $referrer->id,
                    'buyer_user_id'     => $transaction->user_id ?: null,
                    'transaction_id'    => $transaction->id,
                    'product_name'      => self::productNameForTransaction($transaction),
                    'category_code'     => $categoryCode,
                    'base_amount'       => $baseAmount,
                    'percent'           => $percent,
                    'commission_amount' => $commission,
                ]);

                $referrer->increment('balance', $commission);

                return $row;
            });

            Log::info("Reseller: komisi Rp{$commission} ({$percent}% kategori {$categoryCode}) untuk user {$referrer->id} dari transaksi {$transaction->id}");

            return $row;
        } catch (\Throwable $e) {
            // Kegagalan komisi tidak boleh mengganggu alur transaksi utama.
            Log::warning('Reseller: gagal kredit komisi transaksi ' . ($transaction->id ?? '?') . ': ' . $e->getMessage());
            return null;
        }
    }
}
