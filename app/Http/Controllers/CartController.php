<?php

namespace App\Http\Controllers;

use App\Helpers\InvoiceHelper;
use App\Helpers\PromoHelper;
use App\Helpers\QrisFeeHelper;
use App\Helpers\ResellerHelper;
use App\Helpers\VaFeeHelper;
use App\Models\GameProduct;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\CartFulfillmentService;
use App\Services\FintarService;
use App\Services\NotificationService;
use App\Services\VipResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Keranjang belanja: beberapa produk berbeda dibayar sekali jalan.
 *
 * Keranjang hanya hidup di sesi browser (kunci cart_items) dan tidak
 * disimpan ke akun. Versi pertama hanya untuk produk checkout utama
 * (top up game, aplikasi premium, voucher), maksimal 5 barang.
 * Transfer Saldo, software, dan CV tetap memakai alurnya sendiri.
 * Checkout satu produk yang sudah ada tidak berubah sama sekali.
 */
class CartController extends Controller
{
    public const MAX_ITEMS = 5;
    public const SESSION_KEY = 'cart_items';

    public function index()
    {
        $lines = $this->buildLines(true);

        $promoItems = [];
        foreach ($lines as $line) {
            $promoItems[] = [
                'game'           => $line['game'],
                'price_original' => (int) $line['product']->price_sell,
                'price_modal'    => (float) $line['product']->price_modal,
            ];
        }

        PromoHelper::ensureSchema();
        $discountInfo = PromoHelper::calculateCartDiscount(auth()->user(), $promoItems, null);

        $subtotal = (int) $discountInfo['original_amount'];
        $discountAmount = (int) $discountInfo['discount_amount'];
        $total = (int) $discountInfo['final_amount'];
        $promoTitle = $discountInfo['promo_title'];
        $discounts = $discountInfo['discounts'];

        $vaBanks = FintarService::VA_BANKS;
        $userBalance = auth()->check() ? (float) auth()->user()->balance : 0;
        $refPrefill = session('ref_code') ?? request()->cookie('ref_code');

        return view('cart.index', compact(
            'lines', 'subtotal', 'discountAmount', 'total', 'promoTitle',
            'discounts', 'vaBanks', 'userBalance', 'refPrefill'
        ));
    }

    public function add(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:game_products,id',
            'player_id'  => 'required|string|max:255',
            'zone_id'    => 'nullable|string|max:255',
        ]);

        $product = GameProduct::with('game')->findOrFail($request->product_id);
        $game = $product->game;

        if (!$game) {
            return back()->with('error', 'Produk ini sudah tidak tersedia.');
        }

        if ($this->isTransferGame($game)) {
            return back()->with('error', 'Produk Transfer Saldo tidak bisa masuk keranjang. Silakan beli langsung lewat tombol Beli Sekarang.');
        }

        if ($product->status !== 'available') {
            return back()->with('error', 'Mohon maaf, nominal ' . $product->name . ' sedang kosong atau tidak tersedia dari provider.');
        }

        $items = $this->sessionItems();
        if (count($items) >= self::MAX_ITEMS) {
            return back()->with('error', 'Keranjang sudah penuh, maksimal ' . self::MAX_ITEMS . ' barang dalam satu pembayaran. Selesaikan dulu pembayaran keranjang Anda.');
        }

        $items[] = [
            'product_id'     => (int) $product->id,
            'target_field_1' => trim((string) $request->player_id),
            'target_field_2' => trim((string) ($request->zone_id ?? '')) ?: null,
        ];
        session([self::SESSION_KEY => $items]);

        return back()->with('success', $game->name . ' ' . $product->name . ' ditambahkan ke keranjang (' . count($items) . '/' . self::MAX_ITEMS . '). Klik ikon keranjang di atas untuk membayar semuanya sekaligus, atau lanjut belanja dulu.');
    }

    public function remove(Request $request)
    {
        $index = (int) $request->input('index', -1);
        $items = $this->sessionItems();

        if (isset($items[$index])) {
            unset($items[$index]);
            session([self::SESSION_KEY => array_values($items)]);
        }

        return back()->with('success', 'Barang dihapus dari keranjang.');
    }

    public function checkout(Request $request)
    {
        // Sama seperti checkout sekarang: login wajib saat membayar.
        // Menambah barang ke keranjang boleh sebelum login.
        if (!auth()->check()) {
            return redirect()->route('cart.index')
                ->with('error', 'Silakan masuk (login) ke akun ToTap Store Anda terlebih dahulu untuk melanjutkan pembayaran.');
        }

        $items = $this->sessionItems();
        if (empty($items)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        // Data tujuan boleh diperbaiki di halaman keranjang; simpan dulu
        // ke sesi agar tidak hilang bila ada barang yang gagal validasi.
        $targets = $request->input('targets', []);
        if (is_array($targets)) {
            foreach ($items as $i => $entry) {
                if (isset($targets[$i]) && is_array($targets[$i])) {
                    if (array_key_exists('player_id', $targets[$i])) {
                        $items[$i]['target_field_1'] = trim((string) $targets[$i]['player_id']);
                    }
                    if (array_key_exists('zone_id', $targets[$i])) {
                        $items[$i]['target_field_2'] = trim((string) $targets[$i]['zone_id']) ?: null;
                    }
                }
            }
            session([self::SESSION_KEY => $items]);
        }

        if (count($items) > self::MAX_ITEMS) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang maksimal ' . self::MAX_ITEMS . ' barang dalam satu pembayaran.');
        }

        // Muat ulang produk dan game dari database; harga dari sesi atau
        // form tidak pernah dipercaya.
        $lines = [];
        foreach ($items as $entry) {
            $product = GameProduct::with('game')->find($entry['product_id'] ?? 0);
            if (!$product || !$product->game) {
                return redirect()->route('cart.index')
                    ->with('error', 'Salah satu produk di keranjang sudah tidak tersedia. Hapus barang itu lalu coba lagi.');
            }

            $game = $product->game;
            $playerId = trim((string) ($entry['target_field_1'] ?? ''));
            $zoneId = trim((string) ($entry['target_field_2'] ?? ''));

            $error = $this->validateLine($game, $product, $playerId, $zoneId);
            if ($error) {
                return redirect()->route('cart.index')->with('error', $error);
            }

            $gameSlug = strtolower($game->slug ?? '');
            $isZoneRequired = $game->requires_zone_id
                || str_contains($gameSlug, 'magic-chess')
                || str_contains($gameSlug, 'mobile-legend');

            $lines[] = [
                'game'    => $game,
                'product' => $product,
                'target1' => $playerId,
                'target2' => $isZoneRequired ? $zoneId : null,
            ];
        }

        $user = auth()->user();
        $paymentMethod = $request->payment_method === 'balance'
            ? 'balance'
            : ($request->payment_method === 'va' ? 'va' : 'qris');

        $referrerId = ResellerHelper::resolveReferrerId(
            $user,
            $request->input('referral_code'),
            $request->cookie('ref_code'),
            $request->session()->get('ref_code')
        );

        $promoItems = [];
        foreach ($lines as $line) {
            $promoItems[] = [
                'game'           => $line['game'],
                'price_original' => (int) $line['product']->price_sell,
                'price_modal'    => (float) $line['product']->price_modal,
            ];
        }

        PromoHelper::ensureSchema();
        $discountInfo = PromoHelper::calculateCartDiscount(
            $user,
            $promoItems,
            $request->input('selected_promo')
        );
        $subtotal = (int) $discountInfo['original_amount'];
        $discountAmount = (int) $discountInfo['discount_amount'];
        $finalAmount = (int) $discountInfo['final_amount'];
        $promoTitle = $discountInfo['promo_title'];
        $discounts = $discountInfo['discounts'];

        $orderId = InvoiceHelper::generateCartInvoice();
        $first = $lines[0];
        $itemCount = count($lines);
        $productTitle = 'Keranjang Belanja ToTap Store (' . $itemCount . ' barang)';

        $baseData = [
            'id'                   => $orderId,
            'user_id'              => $user->id,
            'game_id'              => $first['game']->id,
            'game_product_id'      => $first['product']->id,
            'target_field_1'       => $first['target1'],
            'target_field_2'       => $first['target2'],
            'amount'               => $finalAmount,
            'discount_amount'      => $discountAmount,
            'original_amount'      => $subtotal,
            'promo_title'          => $promoTitle,
            'payment_method'       => $paymentMethod,
            'referral_referrer_id' => $referrerId,
        ];

        // PEMBAYARAN SALDO AKUN: potong saldo, buat induk dan rincian
        // barang, lalu kirim tiap barang langsung.
        if ($paymentMethod === 'balance') {
            if ((float) $user->balance < $finalAmount) {
                return redirect()->route('cart.index')
                    ->with('error', 'Saldo Akun Anda (Rp' . number_format($user->balance, 0, ',', '.') . ') tidak mencukupi untuk pembayaran ini (Total Tagihan: Rp' . number_format($finalAmount, 0, ',', '.') . ').');
            }

            $baseData['status'] = 'processing';
            $baseData['snap_token'] = json_encode([
                'type'        => 'balance',
                'gateway'     => 'wallet',
                'amount'      => (int) $finalAmount,
                'base_amount' => (int) $finalAmount,
                'cart'        => true,
                'item_count'  => $itemCount,
            ]);

            $transaction = DB::transaction(function () use ($user, $finalAmount, $baseData, $lines, $discounts) {
                $user->decrement('balance', $finalAmount);
                return $this->createCartTransaction($baseData, $lines, $discounts);
            });

            session()->forget(self::SESSION_KEY);

            $summary = CartFulfillmentService::fulfill($transaction->fresh());
            try {
                NotificationService::sendAdminPaymentReceivedNotification($transaction->fresh(), 'transaction');
            } catch (\Throwable $e) {}

            if (($summary['refunded'] ?? 0) > 0 && ($summary['success'] ?? 0) === 0) {
                return redirect()->route('topup.checkout.show', $transaction->id)
                    ->with('warning', 'Pembayaran via Saldo Akun diterima, tetapi barang di keranjang gagal diproses provider. Dana barang yang gagal sudah otomatis kembali ke Saldo Akun Anda.');
            }
            if (($summary['refunded'] ?? 0) > 0) {
                return redirect()->route('topup.checkout.show', $transaction->id)
                    ->with('warning', 'Pembayaran via Saldo Akun berhasil. Sebagian barang terkirim, dan dana barang yang gagal sudah otomatis kembali ke Saldo Akun Anda. Lihat rincian per barang di invoice ini.');
            }
            if (($summary['processing'] ?? 0) > 0 || ($summary['pending'] ?? 0) > 0) {
                return redirect()->route('topup.checkout.show', $transaction->id)
                    ->with('info', 'Pembayaran via Saldo Akun berhasil! Barang di keranjang sedang diproses, status tiap barang tampil di invoice ini.');
            }
            return redirect()->route('topup.checkout.show', $transaction->id)
                ->with('success', 'Pembayaran via Saldo Akun berhasil! Semua barang di keranjang sudah terkirim.');
        }

        // PEMBAYARAN TRANSFER BANK (VIRTUAL ACCOUNT) VIA FINTAR.
        // Transaksi Fintar dibuat dulu; bila gagal, induk tidak dibuat
        // dan keranjang pembeli tetap utuh.
        if ($paymentMethod === 'va') {
            $vaBankCode = (string) $request->input('va_bank', '');
            if (!isset(FintarService::VA_BANKS[$vaBankCode])) {
                return redirect()->route('cart.index')
                    ->with('error', 'Silakan pilih bank untuk pembayaran Virtual Account terlebih dahulu.');
            }

            $vaFeeCalc = VaFeeHelper::grossUp((int) $finalAmount);
            $vaFee = $vaFeeCalc['fee'];
            $vaTotalAmount = $vaFeeCalc['total'];

            if ($vaTotalAmount < 10000 || $vaTotalAmount > 10000000) {
                return redirect()->route('cart.index')
                    ->with('error', 'Pembayaran Virtual Account hanya tersedia untuk total Rp10.000 sampai Rp10.000.000. Silakan gunakan QRIS untuk nominal ini.');
            }

            $fintar = app(FintarService::class);
            $fintarRes = $fintar->createVaTransaction([
                'external_id'    => $orderId,
                'amount'         => $vaTotalAmount,
                'product_name'   => $productTitle,
                'customer_name'  => $user->name,
                'customer_email' => $user->email,
                'bank_code'      => $vaBankCode,
                'return_url'     => 'https://totapstore.com/topup/checkout/' . $orderId,
            ]);

            if (empty($fintarRes['success']) || empty($fintarRes['va_code'])) {
                Log::error('Fintar VA cart creation failed, transaction aborted: ' . ($fintarRes['message'] ?? ''));
                return redirect()->route('cart.index')
                    ->with('error', 'Pembayaran Virtual Account sedang bermasalah. Silakan coba lagi beberapa saat lagi atau gunakan QRIS. Jika masih gagal, hubungi Admin ToTap Store.');
            }

            $baseData['amount'] = $vaTotalAmount;
            $baseData['status'] = 'pending';
            $baseData['snap_token'] = json_encode([
                'type'            => 'virtual_account',
                'gateway'         => 'fintar',
                'fintar_id'       => $fintarRes['id'] ?? null,
                'method'          => 'va',
                'va_bank'         => $vaBankCode,
                'va_bank_name'    => $fintarRes['va_bank_name'] ?? FintarService::VA_BANKS[$vaBankCode],
                'va_code'         => $fintarRes['va_code'],
                'va_instructions' => $fintarRes['instructions'] ?? null,
                'base_amount'     => (int) $finalAmount,
                'va_fee'          => (int) $vaFee,
                'unique_code'     => 0,
                'amount'          => (int) $vaTotalAmount,
                'expires_at'      => $fintarRes['expires_at'] ?? ($fintarRes['raw']['expires_at'] ?? null),
                'checkout_url'    => $fintarRes['checkout_url'] ?? null,
                'cart'            => true,
                'item_count'      => $itemCount,
            ]);

            $transaction = $this->createCartTransaction($baseData, $lines, $discounts);
            session()->forget(self::SESSION_KEY);

            return redirect()->route('topup.checkout.show', $transaction->id);
        }

        // PEMBAYARAN QRIS VIA FINTAR. Sama seperti VA: transaksi gateway
        // dibuat dulu, induk hanya dibuat bila QR berhasil terbit.
        $qrisFeeCalc = QrisFeeHelper::grossUp((int) $finalAmount);
        $qrisFee = $qrisFeeCalc['fee'];
        $totalPayAmount = $qrisFeeCalc['total'];

        $fintar = app(FintarService::class);
        $fintarRes = $fintar->createTransaction([
            'external_id'    => $orderId,
            'amount'         => $totalPayAmount,
            'product_name'   => $productTitle,
            'customer_name'  => $user->name,
            'customer_email' => $user->email,
            'return_url'     => 'https://totapstore.com/topup/checkout/' . $orderId,
        ]);

        if (empty($fintarRes['success'])) {
            Log::error('Fintar QRIS cart creation failed, transaction aborted: ' . ($fintarRes['message'] ?? ''));
            return redirect()->route('cart.index')
                ->with('error', 'Pembayaran QRIS sedang bermasalah. Silakan coba lagi beberapa saat lagi. Jika masih gagal, hubungi Admin ToTap Store.');
        }

        // Fintar kadang mengembalikan sukses tanpa qr_string. Invoice
        // tanpa QR tidak bisa dibayar, jadi ambil ulang qr_string dari
        // detail transaksi Fintar; bila tetap kosong, batalkan checkout
        // dan keranjang pembeli tetap utuh.
        if (empty($fintarRes['qr_string'])) {
            Log::warning('Fintar QRIS cart success without qr_string, raw: ' . json_encode($fintarRes['raw'] ?? $fintarRes));
            $checkRes = $fintar->checkTransaction((string) ($fintarRes['id'] ?? $orderId));
            $qrFromCheck = $checkRes['data']['payment']['qr_string'] ?? null;
            if (!empty($qrFromCheck)) {
                $fintarRes['qr_string'] = $qrFromCheck;
                $fintarRes['qr_url'] = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($qrFromCheck);
            } elseif (empty($fintarRes['checkout_url'])) {
                Log::error('Fintar QRIS cart qr_string dan checkout_url sama sama kosong, checkout dibatalkan. Order: ' . $orderId);
                return redirect()->route('cart.index')
                    ->with('error', 'Pembayaran QRIS sedang bermasalah. Silakan coba lagi beberapa saat lagi. Jika masih gagal, hubungi Admin ToTap Store.');
            }
            // Bila qr_string kosong tetapi checkout_url ada, invoice
            // menampilkan tombol bayar ke halaman pembayaran Fintar dan
            // konfirmasi pembayaran tetap otomatis lewat webhook.
        }

        $baseData['amount'] = $totalPayAmount;
        $baseData['status'] = 'pending';
        $baseData['snap_token'] = json_encode([
            'type'         => 'dynamic_qris',
            'gateway'      => 'fintar',
            'fintar_id'    => $fintarRes['id'] ?? null,
            'method'       => 'qris',
            'base_amount'  => (int) $finalAmount,
            'qris_fee'     => (int) $qrisFee,
            'unique_code'  => 0,
            'amount'       => (int) $totalPayAmount,
            'expires_at'   => $fintarRes['expires_at'] ?? ($fintarRes['raw']['expires_at'] ?? null),
            'qr_string'    => $fintarRes['qr_string'] ?? null,
            'qr_url'       => $fintarRes['qr_url'] ?? null,
            'checkout_url' => $fintarRes['checkout_url'] ?? null,
            'cart'         => true,
            'item_count'   => $itemCount,
        ]);

        $transaction = $this->createCartTransaction($baseData, $lines, $discounts);
        session()->forget(self::SESSION_KEY);

        return redirect()->route('topup.checkout.show', $transaction->id);
    }

    protected function sessionItems(): array
    {
        $items = session(self::SESSION_KEY, []);
        return is_array($items) ? array_values($items) : [];
    }

    /**
     * Baris keranjang untuk ditampilkan, lengkap dengan label kolom
     * tujuan meniru halaman produk. Barang yang produknya sudah hilang
     * dibuang dari sesi.
     */
    protected function buildLines(bool $cleanSession = false): array
    {
        $items = $this->sessionItems();
        $lines = [];
        $kept = [];

        foreach ($items as $entry) {
            $product = GameProduct::with('game')->find($entry['product_id'] ?? 0);
            if (!$product || !$product->game) {
                continue;
            }
            $kept[] = $entry;

            $game = $product->game;
            $gameName = strtolower($game->name ?? '');
            $gameSlug = strtolower($game->slug ?? '');
            $catLower = strtolower($game->category ?? '');
            $isNetflix = str_contains($gameName, 'netflix') || str_contains($gameSlug, 'netflix');
            $isAppLabel = str_contains($catLower, 'app') || str_contains($catLower, 'aplikasi')
                || str_contains($catLower, 'streaming') || str_contains($catLower, 'entertainment');
            $requiresZone = $game->requires_zone_id
                || str_contains($gameName, 'magic chess')
                || str_contains($gameName, 'mobile legend')
                || $isNetflix;

            $lines[] = [
                'index'       => count($lines),
                'game'        => $game,
                'product'     => $product,
                'target1'     => (string) ($entry['target_field_1'] ?? ''),
                'target2'     => (string) ($entry['target_field_2'] ?? ''),
                'is_netflix'  => $isNetflix,
                'is_app'      => $isAppLabel,
                'requires_zone' => $requiresZone,
                'field1_label' => $game->target_field_1 ?: ($isNetflix ? 'Nama / Model Perangkat' : ($isAppLabel ? 'Alamat Email Aktif' : 'User ID')),
                'field2_label' => $game->target_field_2 ?: ($isNetflix ? 'Tipe Perangkat Login' : ($isAppLabel ? 'Request Profil / Server' : 'Zone ID')),
            ];
        }

        if ($cleanSession && count($kept) !== count($items)) {
            session([self::SESSION_KEY => $kept]);
        }

        return $lines;
    }

    /**
     * Validasi satu barang persis aturan checkout satu produk yang
     * sudah berjalan. Mengembalikan pesan error atau null bila lolos.
     */
    protected function validateLine($game, $product, string $playerId, string $zoneId): ?string
    {
        $gameSlug = strtolower($game->slug ?? '');

        if ($this->isTransferGame($game)) {
            return 'Produk Transfer Saldo tidak bisa dibeli lewat keranjang. Hapus barang itu lalu beli langsung lewat halaman produknya.';
        }

        if ($playerId === '') {
            return 'Data tujuan untuk ' . $game->name . ' belum diisi.';
        }

        $isZoneRequired = $game->requires_zone_id
            || str_contains($gameSlug, 'magic-chess')
            || str_contains($gameSlug, 'mobile-legend');
        if ($isZoneRequired && $zoneId === '') {
            return 'Zone ID ' . $game->name . ' wajib diisi.';
        }

        if ($gameSlug === 'valorant') {
            if (!str_contains($playerId, '#')) {
                return 'Format Riot ID salah! Wajib menyertakan tanda pagar (#), contoh: Jett#1234 atau Username#TAG';
            }
        } else {
            if (str_contains($playerId, '#') || str_contains($zoneId, '#')) {
                return 'Format ID salah! Karakter "#" hanya digunakan untuk Riot ID Valorant. Untuk game ' . $game->name . ', masukkan User ID angka yang benar.';
            }
        }

        if (str_contains($gameSlug, 'netflix')) {
            if (!in_array($zoneId, ['Android', 'iPhone', 'iPad'])) {
                return 'Tipe perangkat tidak valid! Hanya mendukung pilihan: Android, iPhone, atau iPad.';
            }
        }

        $isNumericZone = str_contains($gameSlug, 'magic-chess') || str_contains($gameSlug, 'mobile-legend');
        if ($isNumericZone) {
            if (!preg_match('/^[0-9]+$/', $playerId)) {
                return 'User ID ' . $game->name . ' harus berupa angka (contoh: 12345678), tanpa huruf atau simbol.';
            }
            if (!preg_match('/^[0-9]+$/', $zoneId)) {
                return 'Zone ID ' . $game->name . ' harus berupa angka (contoh: 1234), tanpa huruf atau simbol.';
            }
        }

        if ($product->status !== 'available') {
            return 'Mohon maaf, nominal ' . $product->name . ' sedang kosong atau tidak tersedia dari provider.';
        }

        // Cek stok VIP untuk produk aplikasi, sama seperti checkout biasa.
        if ($this->isAppGame($game) && !empty($product->product_code) && $product->provider === 'vip_reseller') {
            try {
                $vipApi = app(VipResellerService::class);
                if (!$vipApi->isProductInStock($product->product_code)) {
                    $product->update(['status' => 'empty']);
                    Cache::put('vip_stock_prod_' . $product->product_code, false, 180);
                    return 'Mohon maaf, stok akun/layanan ' . $product->name . ' dari provider pusat saat ini sedang habis.';
                }
            } catch (\Throwable $eStock) {}
        }

        return null;
    }

    protected function isTransferGame($game): bool
    {
        return str_contains(strtolower($game->category ?? ''), 'transfer');
    }

    protected function isAppGame($game): bool
    {
        $cat = strtolower($game->category ?? '');
        return in_array($game->category, ['Aplikasi Premium', 'App & Entertainment', 'streaming', 'Voucher'])
            || str_contains($cat, 'app')
            || str_contains($cat, 'aplikasi')
            || str_contains($cat, 'streaming')
            || str_contains($cat, 'voucher')
            || str_contains($cat, 'transfer');
    }

    /**
     * Buat transaksi induk dan rincian barangnya dalam satu transaksi
     * database, agar tidak pernah ada induk tanpa barang atau sebaliknya.
     */
    protected function createCartTransaction(array $baseData, array $lines, array $discounts): Transaction
    {
        TransactionItem::ensureSchema();
        PromoHelper::ensureSchema();

        return DB::transaction(function () use ($baseData, $lines, $discounts) {
            // Rincian yatim dari induk bernomor sama yang pernah terhapus
            // tidak boleh menempel ke invoice baru ini.
            TransactionItem::where('transaction_id', $baseData['id'])->delete();

            $transaction = Transaction::create($baseData);

            foreach ($lines as $i => $line) {
                $priceOriginal = (int) $line['product']->price_sell;
                $discount = (int) ($discounts[$i] ?? 0);
                TransactionItem::create([
                    'transaction_id'  => $transaction->id,
                    'game_id'         => $line['game']->id,
                    'game_product_id' => $line['product']->id,
                    'product_name'    => $line['game']->name . ' - ' . $line['product']->name,
                    'target_field_1'  => $line['target1'],
                    'target_field_2'  => $line['target2'],
                    'price_original'  => $priceOriginal,
                    'price_final'     => max(0, $priceOriginal - $discount),
                    'discount_amount' => $discount,
                    'price_modal'     => (int) round((float) $line['product']->price_modal),
                    'status'          => 'pending',
                ]);
            }

            return $transaction;
        });
    }
}
