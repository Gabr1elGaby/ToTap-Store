<?php

namespace App\Services;

use App\Helpers\PromoHelper;
use App\Helpers\ResellerHelper;
use App\Models\GameProductStock;
use App\Models\ResellerCommission;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Pemenuhan transaksi keranjang belanja: tiap barang dikirim
 * sendiri sendiri setelah pembayaran induk lunas.
 *
 * - Barang manual: alokasi satu stok dari kolam stok produk.
 *   Stok habis berarti barang menunggu stok admin, bukan refund.
 * - Barang VIP Reseller: order ke provider per barang. Gagal karena
 *   saldo provider berarti menunggu saldo admin. Gagal karena sebab
 *   lain berarti harga final barang itu kembali ke Saldo Akun pembeli.
 * - Komisi reseller dikreditkan per barang yang berhasil, dengan
 *   kunci idempoten per barang di reseller_commissions.
 *
 * Seluruh proses aman dipanggil ulang dari webhook, halaman invoice,
 * maupun polling status: barang yang sudah success atau refunded
 * dilewati, refund dan komisi tidak pernah dobel.
 */
class CartFulfillmentService
{
    public static function fulfill(Transaction $parent): array
    {
        $summary = [
            'status'     => $parent->status,
            'success'    => 0,
            'processing' => 0,
            'refunded'   => 0,
            'pending'    => 0,
        ];

        try {
            TransactionItem::ensureSchema();

            $parentStatus = strtolower((string) $parent->status);
            if (!in_array($parentStatus, ['processing', 'paid', 'success'], true)) {
                return $summary;
            }

            $items = TransactionItem::where('transaction_id', $parent->id)
                ->orderBy('id')
                ->get();

            if ($items->isEmpty()) {
                return $summary;
            }

            foreach ($items as $item) {
                self::processItem($parent, $item);
            }

            // Komisi per barang yang berhasil. Dilakukan terpisah setelah
            // pengiriman agar barang success dari panggilan sebelumnya yang
            // komisinya belum sempat terkredit tetap mendapat komisi.
            $items = TransactionItem::where('transaction_id', $parent->id)
                ->orderBy('id')
                ->get();
            foreach ($items as $item) {
                if (strtolower((string) $item->status) === 'success') {
                    self::creditCommissionForItem($parent, $item);
                }
            }

            foreach ($items as $item) {
                $st = strtolower((string) $item->status);
                if (isset($summary[$st])) {
                    $summary[$st]++;
                }
            }

            $summary['status'] = self::recomputeParentStatus($parent);
        } catch (\Throwable $e) {
            Log::error('Keranjang: gagal fulfill transaksi ' . $parent->id . ': ' . $e->getMessage());
        }

        return $summary;
    }

    /**
     * Turunkan status induk dari status barang-barangnya: masih ada yang
     * pending/diproses berarti induk processing; ada yang refund dan
     * tidak ada yang sukses berarti induk refunded; selain itu success.
     * Dipakai bersama oleh fulfill() dan aksi admin per barang.
     */
    public static function recomputeParentStatus(Transaction $parent): string
    {
        try {
            $items = TransactionItem::where('transaction_id', $parent->id)->get();
            if ($items->isEmpty()) {
                return (string) $parent->status;
            }

            $counts = ['success' => 0, 'processing' => 0, 'pending' => 0, 'refunded' => 0];
            foreach ($items as $item) {
                $st = strtolower((string) $item->status);
                if (isset($counts[$st])) {
                    $counts[$st]++;
                }
            }

            if ($counts['processing'] > 0 || $counts['pending'] > 0) {
                $newStatus = 'processing';
            } elseif ($counts['refunded'] > 0 && $counts['success'] === 0) {
                $newStatus = 'refunded';
            } else {
                $newStatus = 'success';
            }

            if ($newStatus !== $parent->status) {
                $parent->update(['status' => $newStatus]);
            }

            return $newStatus;
        } catch (\Throwable $e) {
            Log::error('Keranjang: gagal hitung ulang status induk ' . $parent->id . ': ' . $e->getMessage());
            return (string) $parent->status;
        }
    }

    /**
     * Tandai satu barang sukses secara manual oleh admin, misalnya
     * setelah admin menginput SN/akun sendiri. Barang yang sudah
     * refunded tidak pernah dihidupkan lagi. Komisi barang ini tetap
     * dikreditkan (idempoten) dan status induk dihitung ulang.
     */
    public static function markItemSuccess(Transaction $parent, TransactionItem $item, ?string $sn = null): void
    {
        try {
            if (strtolower((string) $item->status) === 'refunded') {
                return;
            }

            $updates = ['status' => 'success'];
            if ($sn !== null && trim($sn) !== '') {
                $updates['provider_sn'] = trim($sn);
            } elseif (in_array($item->provider_sn, ['MENUNGGU STOK ADMIN', 'MENUNGGU SALDO ADMIN', 'MENUNGGU KONFIRMASI ADMIN'], true)) {
                // Penanda antrean bukan SN sungguhan; jangan tampilkan
                // sebagai data terkirim di invoice pembeli.
                $updates['provider_sn'] = null;
            }
            $item->update($updates);

            self::creditCommissionForItem($parent, $item->fresh());
            self::recomputeParentStatus($parent);
        } catch (\Throwable $e) {
            Log::error('Keranjang: gagal tandai sukses item ' . $item->id . ': ' . $e->getMessage());
        }
    }

    /**
     * Refund semua barang yang belum terkirim ke Saldo Akun pembeli.
     * Barang yang sudah sukses tidak disentuh, jadi nominal barang
     * terkirim tidak ikut kembali. Mengembalikan total rupiah yang
     * benar-benar di-refund pada panggilan ini.
     */
    public static function refundUndeliveredItems(Transaction $parent): int
    {
        $total = 0;

        try {
            $items = TransactionItem::where('transaction_id', $parent->id)
                ->orderBy('id')
                ->get();

            foreach ($items as $item) {
                if (in_array(strtolower((string) $item->status), ['success', 'refunded'], true)) {
                    continue;
                }
                self::refundItem($parent, $item, 'Refund manual oleh admin untuk barang yang belum terkirim.');
                $item->refresh();
                if (strtolower((string) $item->status) === 'refunded') {
                    $total += (int) $item->price_final;
                }
            }

            self::recomputeParentStatus($parent);
        } catch (\Throwable $e) {
            Log::error('Keranjang: gagal refund barang belum terkirim transaksi ' . $parent->id . ': ' . $e->getMessage());
        }

        return $total;
    }

    /**
     * Batalkan pesanan keranjang: barang pending/diproses menjadi
     * failed dan induk menjadi failed. Barang yang sudah sukses atau
     * refunded tidak diubah; induk yang sudah success/refunded juga
     * tidak ditimpa.
     */
    public static function cancelCart(Transaction $parent): void
    {
        try {
            TransactionItem::where('transaction_id', $parent->id)
                ->whereIn('status', ['pending', 'processing'])
                ->update(['status' => 'failed']);

            if (!in_array(strtolower((string) $parent->status), ['success', 'refunded'], true)) {
                $parent->update(['status' => 'failed']);
            }
        } catch (\Throwable $e) {
            Log::error('Keranjang: gagal batalkan transaksi ' . $parent->id . ': ' . $e->getMessage());
        }
    }

    protected static function processItem(Transaction $parent, TransactionItem $item): void
    {
        $status = strtolower((string) $item->status);
        if (in_array($status, ['success', 'refunded'], true)) {
            return;
        }

        $product = $item->gameProduct;
        if (!$product) {
            // Produk sudah tidak ada di katalog; pembeli tidak boleh rugi.
            self::refundItem($parent, $item, 'Produk tidak ditemukan lagi.');
            return;
        }

        $game = $item->game ?: ($product->game ?? null);

        if (self::isManualProduct($product, $game)) {
            self::fulfillManualItem($parent, $item, $product);
            return;
        }

        // Barang VIP yang sudah terkirim ke provider: sinkronkan statusnya,
        // jangan pernah order ulang.
        if ($status === 'processing' && !empty($item->provider_trx_id)) {
            self::syncVipItem($parent, $item);
            return;
        }

        // Barang VIP yang menunggu sebab lain selain saldo provider
        // (misalnya hasil order tidak pasti) tidak diorder ulang otomatis;
        // admin yang memutuskan tindak lanjutnya.
        if ($status === 'processing' && ($item->provider_sn ?? '') !== 'MENUNGGU SALDO ADMIN') {
            return;
        }

        self::orderVipItem($parent, $item, $product);
    }

    /**
     * Penentuan produk manual meniru aturan checkout satu produk yang
     * sudah berjalan (TopUpController::process).
     */
    protected static function isManualProduct($product, $game): bool
    {
        if ($product->provider === 'manual' || empty($product->product_code)) {
            return true;
        }
        if (!$game) {
            return false;
        }
        if ($game->category === 'manual') {
            return true;
        }
        $slug = strtolower($game->slug ?? '');
        $name = strtolower($game->name ?? '');
        foreach (['chatgpt', 'youku', 'claude'] as $needle) {
            if (str_contains($slug, $needle) || str_contains($name, $needle)) {
                return true;
            }
        }
        return false;
    }

    protected static function fulfillManualItem(Transaction $parent, TransactionItem $item, $product): void
    {
        try {
            DB::transaction(function () use ($parent, $item, $product) {
                $locked = TransactionItem::where('id', $item->id)->lockForUpdate()->first();
                if (!$locked || in_array(strtolower((string) $locked->status), ['success', 'refunded'], true)) {
                    return;
                }

                $stockItem = GameProductStock::where('game_product_id', $product->id)
                    ->where('status', 'available')
                    ->lockForUpdate()
                    ->first();

                if ($stockItem) {
                    $stockItem->update([
                        'status'         => 'used',
                        'transaction_id' => $parent->id,
                        'used_at'        => now(),
                    ]);
                    $locked->update([
                        'status'          => 'success',
                        'provider_trx_id' => 'STOCK-' . $stockItem->id,
                        'provider_sn'     => $stockItem->content,
                    ]);

                    if ($product->availableStocks()->count() <= 0) {
                        $product->update(['status' => 'empty']);
                    }
                } else {
                    // Stok habis: barang masuk antrean menunggu admin
                    // mengisi stok, uang pembeli tidak dikembalikan.
                    if ($locked->status !== 'processing' || $locked->provider_sn !== 'MENUNGGU STOK ADMIN') {
                        $locked->update([
                            'status'      => 'processing',
                            'provider_sn' => 'MENUNGGU STOK ADMIN',
                        ]);
                    }
                }
            });
        } catch (\Throwable $e) {
            Log::error('Keranjang: gagal alokasi stok item ' . $item->id . ': ' . $e->getMessage());
        }
    }

    protected static function orderVipItem(Transaction $parent, TransactionItem $item, $product): void
    {
        try {
            $vipService = app(VipResellerService::class);
            if (method_exists($vipService, 'order')) {
                $orderRes = $vipService->order(
                    $product->product_code,
                    $item->target_field_1,
                    $item->target_field_2 ?? '',
                    $parent->id . '-' . $item->id
                );
            } else {
                $orderRes = $vipService->createOrder(
                    $product->product_code,
                    $item->target_field_1,
                    $item->target_field_2 ?? ''
                );
            }
        } catch (\Throwable $e) {
            // Hasil order di provider tidak pasti; jangan order ulang
            // otomatis agar tidak terkirim dobel. Admin menindaklanjuti.
            Log::error('Keranjang: exception order VIP item ' . $item->id . ': ' . $e->getMessage());
            $item->update([
                'status'      => 'processing',
                'provider_sn' => 'MENUNGGU KONFIRMASI ADMIN',
            ]);
            return;
        }

        if (isset($orderRes['result']) && $orderRes['result'] === true) {
            $pData = $orderRes['data'] ?? [];
            $provStatus = strtolower(is_array($pData) ? ($pData['status'] ?? 'processing') : 'processing');
            $item->update([
                'status'          => $provStatus === 'success' ? 'success' : 'processing',
                'provider_trx_id' => is_array($pData) ? ($pData['trxid'] ?? ($pData['id'] ?? null)) : null,
                'provider_sn'     => VipResellerService::extractSnFromData($pData),
            ]);
            return;
        }

        $errMsg = (string) ($orderRes['message'] ?? 'Provider gagal memproses pesanan.');
        $isSaldoIssue = str_contains(strtolower($errMsg), 'saldo')
            || str_contains(strtolower($errMsg), 'balance');

        if ($isSaldoIssue) {
            // Saldo provider habis: masuk antrean, dicoba lagi pada
            // panggilan fulfill berikutnya setelah admin mengisi saldo.
            $item->update([
                'status'      => 'processing',
                'provider_sn' => 'MENUNGGU SALDO ADMIN',
            ]);
            return;
        }

        Log::warning('Keranjang: item ' . $item->id . ' gagal di provider: ' . $errMsg);
        self::refundItem($parent, $item, $errMsg);
    }

    protected static function syncVipItem(Transaction $parent, TransactionItem $item): void
    {
        try {
            $vipService = app(VipResellerService::class);
            $statusRes = $vipService->checkOrderStatus($item->provider_trx_id);

            if (!isset($statusRes['result']) || $statusRes['result'] !== true || empty($statusRes['data'])) {
                return;
            }

            $pData = $statusRes['data'];
            if (is_array($pData) && isset($pData[0]) && is_array($pData[0])) {
                $pData = $pData[0];
            }

            $pStatus = is_array($pData) ? strtolower($pData['status'] ?? '') : '';

            if ($pStatus === 'success') {
                $sn = VipResellerService::extractSnFromData($pData);
                $item->update([
                    'status'      => 'success',
                    'provider_sn' => $sn ?: $item->provider_sn,
                ]);
            } elseif ($pStatus === 'error' || $pStatus === 'failed') {
                self::refundItem($parent, $item, 'Provider menyatakan pesanan gagal.');
            }
        } catch (\Throwable $e) {
            Log::warning('Keranjang: gagal sinkron status item ' . $item->id . ': ' . $e->getMessage());
        }
    }

    /**
     * Kembalikan harga final satu barang ke Saldo Akun pembeli.
     * Idempoten: barang yang sudah refunded atau success tidak disentuh.
     */
    protected static function refundItem(Transaction $parent, TransactionItem $item, string $reason = ''): void
    {
        try {
            DB::transaction(function () use ($parent, $item) {
                $locked = TransactionItem::where('id', $item->id)->lockForUpdate()->first();
                if (!$locked || in_array(strtolower((string) $locked->status), ['success', 'refunded'], true)) {
                    return;
                }

                $amount = (int) $locked->price_final;
                if ($amount > 0 && !empty($parent->user_id)) {
                    $user = User::find($parent->user_id);
                    if ($user) {
                        $user->increment('balance', $amount);
                    }
                }

                $locked->update(['status' => 'refunded']);
            });

            Log::info('Keranjang: item ' . $item->id . ' transaksi ' . $parent->id
                . ' di-refund ke Saldo Akun pembeli. ' . $reason);
        } catch (\Throwable $e) {
            Log::error('Keranjang: gagal refund item ' . $item->id . ': ' . $e->getMessage());
        }
    }

    /**
     * Kreditkan komisi reseller untuk satu barang yang berhasil.
     * Atribusi dan aturan sama persis dengan
     * ResellerHelper::creditForTransaction, tetapi basisnya harga final
     * barang ini dan kunci uniknya per barang (induk#itemN) pada kolom
     * transaction_id varchar(100) yang sudah ada, sehingga webhook yang
     * terpanggil ulang tidak pernah mengkreditkan komisi dobel.
     */
    protected static function creditCommissionForItem(Transaction $parent, TransactionItem $item): void
    {
        try {
            ResellerHelper::ensureSchema();

            $settings = ResellerHelper::getSettings();
            if (!$settings['active']) {
                return;
            }

            $commissionKey = $parent->id . '#item' . $item->id;
            if (ResellerCommission::where('transaction_id', $commissionKey)->exists()) {
                return;
            }

            $referrer = null;
            if (!empty($parent->referral_referrer_id)) {
                $candidate = User::find($parent->referral_referrer_id);
                if ($candidate && $candidate->is_reseller) {
                    $referrer = $candidate;
                }
            }

            if (!$referrer && !empty($parent->user_id)) {
                $buyer = $parent->user ?? User::find($parent->user_id);
                if ($buyer && $buyer->is_reseller) {
                    $referrer = $buyer;
                }
            }

            if (!$referrer) {
                return;
            }

            // Pembeli tidak boleh memanen komisi dari kode referral miliknya sendiri.
            if (!empty($parent->referral_referrer_id)
                && !empty($parent->user_id)
                && (int) $parent->user_id === (int) $referrer->id
                && (int) $parent->referral_referrer_id === (int) $referrer->id) {
                return;
            }

            $game = $item->game;
            $categoryCode = 'games';
            if ($game) {
                $cat = strtolower($game->category ?? '');
                $categoryCode = str_contains($cat, 'transfer')
                    ? 'transfer'
                    : PromoHelper::resolveCategoryCode($game);
            }

            $percent = ResellerHelper::percentForCategory($categoryCode, $settings);
            if ($percent <= 0) {
                return;
            }

            $baseAmount = (int) $item->price_final;
            $commission = (int) floor($baseAmount * $percent / 100);
            if ($commission < 1) {
                return;
            }

            DB::transaction(function () use ($parent, $item, $referrer, $commissionKey, $categoryCode, $baseAmount, $percent, $commission) {
                ResellerCommission::create([
                    'reseller_user_id'  => $referrer->id,
                    'buyer_user_id'     => $parent->user_id ?: null,
                    'transaction_id'    => $commissionKey,
                    'product_name'      => $item->product_name,
                    'category_code'     => $categoryCode,
                    'base_amount'       => $baseAmount,
                    'percent'           => $percent,
                    'commission_amount' => $commission,
                ]);

                $referrer->increment('balance', $commission);
            });

            Log::info("Keranjang: komisi Rp{$commission} ({$percent}% kategori {$categoryCode}) untuk user {$referrer->id} dari item {$item->id} transaksi {$parent->id}");
        } catch (\Throwable $e) {
            // Kegagalan komisi tidak boleh mengganggu pengiriman barang.
            Log::warning('Keranjang: gagal kredit komisi item ' . $item->id . ': ' . $e->getMessage());
        }
    }
}
