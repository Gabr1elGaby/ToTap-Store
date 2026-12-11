<?php

namespace App\Helpers;

use App\Models\Setting;
use App\Models\Transaction;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class PromoHelper
{
    public static $dayNames = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public static $availableCategories = [
        'all'      => '✨ Semua Kategori Produk',
        'games'    => '🎮 Top Up Game (MLBB, FF, Valorant, Roblox, dll.)',
        'apps'     => '🎬 Aplikasi Premium (Bstation, Netflix, Spotify, Canva, dll.)',
        'software' => '💻 Software & Source Code',
        'voucher'  => '🎟️ Voucher Game & Digital',
    ];

    protected static $cachedSettings = null;

    /**
     * Get all promo settings with clean defaults
     */
    public static function getSettings(): array
    {
        if (static::$cachedSettings !== null) {
            return static::$cachedSettings;
        }

        // Daftar poster popup promo. Bila daftar baru masih kosong tetapi
        // dulu pernah ada satu gambar tunggal, gambar itu dipakai sebagai
        // poster pertama agar tidak hilang.
        $popupSlidesRaw = Setting::get('promo_popup_slides', '');
        $popupSlides = is_string($popupSlidesRaw) ? json_decode($popupSlidesRaw, true) : null;
        if (!is_array($popupSlides)) {
            $popupSlides = [];
        }
        $popupSlides = array_values(array_filter($popupSlides, function ($slide) {
            return is_array($slide) && !empty($slide['image']);
        }));
        if (empty($popupSlides)) {
            $legacyPopupImage = (string) Setting::get('promo_popup_image', '');
            if (!empty($legacyPopupImage)) {
                $popupSlides = [['image' => $legacyPopupImage, 'link' => (string) Setting::get('promo_popup_link', '')]];
            }
        }

        $dayPromoDaysRaw = Setting::get('promo_day_days', json_encode([5])); // default Jumat
        $dayPromoDays = is_string($dayPromoDaysRaw) ? json_decode($dayPromoDaysRaw, true) : $dayPromoDaysRaw;
        if (!is_array($dayPromoDays)) {
            $dayPromoDays = [5];
        }

        $firstUserCatsRaw = Setting::get('promo_first_user_categories', json_encode(['all']));
        $firstUserCats = is_string($firstUserCatsRaw) ? json_decode($firstUserCatsRaw, true) : $firstUserCatsRaw;
        if (!is_array($firstUserCats) || empty($firstUserCats)) {
            $firstUserCats = ['all'];
        }

        $dayPromoCatsRaw = Setting::get('promo_day_categories', json_encode(['all']));
        $dayPromoCats = is_string($dayPromoCatsRaw) ? json_decode($dayPromoCatsRaw, true) : $dayPromoCatsRaw;
        if (!is_array($dayPromoCats) || empty($dayPromoCats)) {
            $dayPromoCats = ['all'];
        }

        $parseCatValues = function ($raw) {
            $map = is_string($raw) ? json_decode($raw, true) : $raw;
            if (!is_array($map)) {
                return [];
            }
            $clean = [];
            foreach (['games', 'apps', 'software', 'voucher'] as $code) {
                if (isset($map[$code]) && $map[$code] !== '' && is_numeric($map[$code])) {
                    $clean[$code] = (float) $map[$code];
                }
            }
            return $clean;
        };
        $firstUserCatValues = $parseCatValues(Setting::get('promo_first_user_category_values', ''));
        $dayPromoCatValues = $parseCatValues(Setting::get('promo_day_category_values', ''));

        $datePromoCatsRaw = Setting::get('promo_date_categories', json_encode(['all']));
        $datePromoCats = is_string($datePromoCatsRaw) ? json_decode($datePromoCatsRaw, true) : $datePromoCatsRaw;
        if (!is_array($datePromoCats) || empty($datePromoCats)) {
            $datePromoCats = ['all'];
        }
        $datePromoCatValues = $parseCatValues(Setting::get('promo_date_category_values', ''));

        static::$cachedSettings = [
            // 1. Pengguna Pertama (First Time User)
            'first_user_active'       => (bool) Setting::get('promo_first_user_active', false),
            'first_user_title'        => Setting::get('promo_first_user_title', 'Diskon Spesial Pengguna Baru'),
            'first_user_type'         => Setting::get('promo_first_user_type', 'percent'), // 'percent' or 'fixed'
            'first_user_value'        => (float) Setting::get('promo_first_user_value', 10), // e.g. 10% or Rp5.000
            'first_user_max_discount' => (float) Setting::get('promo_first_user_max_discount', 10000), // Max cap Rp
            'first_user_min_spend'    => (float) Setting::get('promo_first_user_min_spend', 10000), // Min belanja Rp
            'first_user_min_profit'   => (float) Setting::get('promo_first_user_min_profit', 2), // Target profit minimal toko %
            'first_user_categories'   => array_values($firstUserCats), // e.g. ['all'] or ['games', 'apps']
            'first_user_category_values' => $firstUserCatValues, // nilai khusus per kategori, kosong = ikut nilai utama
            'first_user_banner'       => Setting::get('promo_first_user_banner', 'images/banner-promo-pengguna-baru.jpg'),

            // 2. Diskon Hari Tertentu (Recurring Day Promo)
            'day_promo_active'        => (bool) Setting::get('promo_day_active', false),
            'promo_day_title'         => Setting::get('promo_day_title', 'Promo Hari Spesial'),
            'day_promo_days'          => array_map('intval', $dayPromoDays), // e.g. [5] for Friday, [0,6] for Weekend
            'day_promo_type'          => Setting::get('promo_day_type', 'percent'), // 'percent' or 'fixed'
            'day_promo_value'         => (float) Setting::get('promo_day_value', 5), // e.g. 5% or Rp2.000
            'day_promo_max_discount'  => (float) Setting::get('promo_day_max_discount', 5000), // Max cap Rp
            'day_promo_min_spend'     => (float) Setting::get('promo_day_min_spend', 15000), // Min belanja Rp
            'day_promo_min_profit'    => (float) Setting::get('promo_day_min_profit', 2), // Target profit minimal toko %
            'day_promo_categories'    => array_values($dayPromoCats), // e.g. ['all'] or ['games', 'apps']
            'day_promo_category_values' => $dayPromoCatValues, // nilai khusus per kategori, kosong = ikut nilai utama
            'day_promo_banner'        => Setting::get('promo_day_banner', 'images/banner-promo-hari-minggu.png'),

            // 3. Promo Tanggal Khusus (rentang tanggal tertentu, mis. 12.12 atau akhir bulan)
            'date_promo_active'       => (bool) Setting::get('promo_date_active', false),
            'promo_date_title'        => Setting::get('promo_date_title', 'Promo Tanggal Spesial'),
            'date_promo_start'        => Setting::get('promo_date_start', ''), // Y-m-d
            'date_promo_end'          => Setting::get('promo_date_end', ''), // Y-m-d
            'date_promo_type'         => Setting::get('promo_date_type', 'percent'),
            'date_promo_value'        => (float) Setting::get('promo_date_value', 5),
            'date_promo_category_values' => $datePromoCatValues,
            'date_promo_max_discount' => (float) Setting::get('promo_date_max_discount', 0),
            'date_promo_min_spend'    => (float) Setting::get('promo_date_min_spend', 0),
            'date_promo_min_profit'   => (float) Setting::get('promo_date_min_profit', 2),
            'date_promo_categories'   => array_values($datePromoCats),
            'date_promo_banner'       => Setting::get('promo_date_banner', ''),

            // 4. Popup Promo: poster popup untuk semua pengunjung (tamu maupun
            // yang sudah login), gambarnya diatur dari halaman admin ini.
            'popup_active'            => (bool) Setting::get('promo_popup_active', false),
            'popup_image'             => Setting::get('promo_popup_image', ''),
            'popup_link'              => Setting::get('promo_popup_link', ''),
            'popup_slides'            => $popupSlides,
        ];

        return static::$cachedSettings;
    }

    /**
     * Resolve category code ('games', 'apps', 'software', 'voucher') from any input model or string
     */
    public static function resolveCategoryCode($context): string
    {
        if (!$context) {
            return 'games';
        }

        if (is_string($context)) {
            $c = strtolower(trim($context));
            if (str_contains($c, 'soft') || str_contains($c, 'source') || str_contains($c, 'template') || str_contains($c, 'cv') || str_contains($c, 'pos')) {
                return 'software';
            }
            if (str_contains($c, 'app') || str_contains($c, 'aplikasi') || str_contains($c, 'stream') || str_contains($c, 'premium') || str_contains($c, 'bstation') || str_contains($c, 'netflix') || str_contains($c, 'spotify') || str_contains($c, 'canva') || str_contains($c, 'youtube')) {
                return 'apps';
            }
            if (str_contains($c, 'voucher') || str_contains($c, 'google play') || str_contains($c, 'steam')) {
                return 'voucher';
            }
            return 'games';
        }

        if ($context instanceof \App\Models\Game) {
            $cat = strtolower($context->category ?? '');
            $name = strtolower($context->name ?? '');
            $slug = strtolower($context->slug ?? '');

            if (
                str_contains($cat, 'app') || str_contains($cat, 'aplikasi') || str_contains($cat, 'stream') ||
                str_contains($name, 'premium') || str_contains($name, 'app') || str_contains($slug, 'bstation') ||
                str_contains($slug, 'netflix') || str_contains($slug, 'spotify') || str_contains($slug, 'canva') ||
                str_contains($slug, 'youtube') || str_contains($slug, 'vidio') || str_contains($slug, 'iqiyi') ||
                str_contains($slug, 'vision') || str_contains($slug, 'viu') || str_contains($slug, 'wetv') ||
                str_contains($slug, 'capcut') || str_contains($slug, 'alight')
            ) {
                return 'apps';
            }

            if (str_contains($cat, 'voucher') || str_contains($name, 'voucher') || str_contains($slug, 'voucher') || str_contains($slug, 'gplay') || str_contains($slug, 'steam')) {
                return 'voucher';
            }

            return 'games';
        }

        if ($context instanceof \App\Models\Product || $context instanceof \App\Models\Plan) {
            return 'software';
        }

        return 'games';
    }

    /**
     * Nilai diskon yang berlaku untuk kategori konteks ini:
     * nilai khusus per kategori bila diisi, selain itu nilai utama promo.
     * $prefix salah satu dari: first_user, day_promo, date_promo
     */
    public static function valueForCategory(array $settings, string $prefix, $context): float
    {
        $global = (float) ($settings[$prefix . '_value'] ?? 0);
        $map = $settings[$prefix . '_category_values'] ?? [];
        if (is_array($map) && !empty($map)) {
            $code = self::resolveCategoryCode($context);
            if (isset($map[$code])) {
                return (float) $map[$code];
            }
        }
        return $global;
    }

    /**
     * Check if today (WIB) is inside the Date Promo range (inclusive, date only)
     */
    public static function isDatePromoActiveToday(): array
    {
        $settings = self::getSettings();
        $today = Carbon::now('Asia/Jakarta')->format('Y-m-d');
        $start = $settings['date_promo_start'] ?? '';
        $end = $settings['date_promo_end'] ?? '';
        $active = false;
        if (!empty($settings['date_promo_active']) && $start !== '' && $end !== '' && $start <= $end) {
            $active = ($today >= $start && $today <= $end);
        }
        return ['active' => $active, 'start' => $start, 'end' => $end, 'today' => $today];
    }

    /**
     * Persen diskon promo situs (otomatis) terbesar yang sedang aktif untuk
     * satu kategori: gabungan Diskon Pengguna Baru, Promo Hari Spesial yang
     * aktif hari ini, dan Promo Tanggal Khusus yang aktif hari ini, memakai
     * nilai per kategori bila diisi. Dipakai untuk lencana/ribbon diskon di
     * homepage dan halaman daftar. 0 bila tidak ada promo persen aktif.
     */
    public static function maxPromoPercentForCategory(string $code): float
    {
        $settings = self::getSettings();
        $best = 0.0;

        if (!empty($settings['first_user_active']) && $settings['first_user_type'] === 'percent'
            && self::isCategoryEligible($code, $settings['first_user_categories'])) {
            $best = max($best, self::valueForCategory($settings, 'first_user', $code));
        }

        $dayCheck = self::isDayPromoActiveToday();
        if (!empty($dayCheck['active']) && $settings['day_promo_type'] === 'percent'
            && self::isCategoryEligible($code, $settings['day_promo_categories'])) {
            $best = max($best, self::valueForCategory($settings, 'day_promo', $code));
        }

        $dateCheck = self::isDatePromoActiveToday();
        if (!empty($dateCheck['active']) && $settings['date_promo_type'] === 'percent'
            && self::isCategoryEligible($code, $settings['date_promo_categories'])) {
            $best = max($best, self::valueForCategory($settings, 'date_promo', $code));
        }

        return $best;
    }

    /**
     * Check if a product category is eligible under promo allowed categories
     */
    public static function isCategoryEligible($context, array $allowedCategories): bool
    {
        if (empty($allowedCategories) || in_array('all', $allowedCategories, true)) {
            return true;
        }

        $code = self::resolveCategoryCode($context);
        return in_array($code, $allowedCategories, true);
    }

    /**
     * Check if a given user is making their first-ever purchase
     */
    public static function isFirstTimeUser($user): bool
    {
        if ($user === 'simulate_first_time' || $user === true) {
            return true;
        }

        if (!$user) {
            // Pengunjung guest / belum login diperlakukan sebagai calon pengguna baru (preview promo)
            return true;
        }

        $userId = is_object($user) ? $user->id : $user;

        // Check paid/success top-up transactions
        $topupCount = Transaction::where('user_id', $userId)
            ->whereIn('status', ['success', 'paid', 'processing'])
            ->count();

        if ($topupCount > 0) {
            return false;
        }

        // Check paid software orders
        $orderCount = Order::where('user_id', $userId)
            ->whereIn('payment_status', ['PAID', 'SUCCESS', 'paid', 'success'])
            ->count();

        return $orderCount === 0;
    }

    /**
     * Check if today matches the active Day Promo days in WIB (Asia/Jakarta)
     */
    public static function isDayPromoActiveToday(): array
    {
        $settings = self::getSettings();
        if (!$settings['day_promo_active']) {
            return ['active' => false, 'day_name' => '', 'day_num' => -1];
        }

        $today = Carbon::now('Asia/Jakarta');
        $dayOfWeek = $today->dayOfWeek; // 0 = Sunday, 1 = Monday, ..., 6 = Saturday
        $dayName = self::$dayNames[$dayOfWeek] ?? '';

        $isMatchingDay = in_array($dayOfWeek, $settings['day_promo_days'], true);

        return [
            'active'   => $isMatchingDay,
            'day_name' => $dayName,
            'day_num'  => $dayOfWeek,
        ];
    }

    /**
     * Calculate discount for a user & transaction amount with category check, minimum profit protection, and customer promo selection
     */
    public static function calculateDiscount($user, float $originalAmount, $context = null, float $priceModal = 0, ?string $selectedPromoType = null): array
    {
        $settings = self::getSettings();
        $originalAmount = max(0, $originalAmount);

        // Auto-detect modal price if context is a GameProduct
        if ($priceModal <= 0 && $context instanceof \App\Models\GameProduct) {
            $priceModal = (float) $context->price_modal;
        }

        $eligiblePromos = [];

        // 1. Check First-Time User Discount
        if ($settings['first_user_active'] && self::isFirstTimeUser($user)) {
            // Check Category Eligibility
            if (self::isCategoryEligible($context, $settings['first_user_categories'])) {
                if ($originalAmount >= $settings['first_user_min_spend']) {
                    $fuValue = self::valueForCategory($settings, 'first_user', $context);
                    $discount = 0;
                    if ($settings['first_user_type'] === 'percent') {
                        $discount = ($originalAmount * $fuValue) / 100;
                        if ($settings['first_user_max_discount'] > 0 && $discount > $settings['first_user_max_discount']) {
                            $discount = $settings['first_user_max_discount'];
                        }
                    } else {
                        $discount = min($fuValue, $originalAmount);
                    }

                    // Proteksi Keuntungan Minimal Toko (Anti-Rugi)
                    if ($priceModal > 0) {
                        $minProfitPercent = max(0, $settings['first_user_min_profit']);
                        $floorPrice = ceil($priceModal * (1 + ($minProfitPercent / 100)));
                        $maxAllowedDiscount = max(0, (int)$originalAmount - (int)$floorPrice);
                        $discount = min($discount, $maxAllowedDiscount);
                    }

                    $discount = ceil($discount);
                    if ($discount > 0) {
                        $eligiblePromos[] = [
                            'type'            => 'first_user',
                            'title'           => $settings['first_user_title'] . ($settings['first_user_type'] === 'percent' ? " ({$fuValue}%)" : ""),
                            'discount_amount' => (int) $discount,
                            'final_amount'    => max(0, (int) $originalAmount - (int) $discount),
                            'badge'           => 'Diskon Pengguna Baru',
                            'savings_text'    => 'Hemat Rp' . number_format($discount, 0, ',', '.'),
                        ];
                    }
                }
            }
        }

        // 2. Check Recurring Day Promo
        $dayCheck = self::isDayPromoActiveToday();
        if ($dayCheck['active']) {
            // Check Category Eligibility
            if (self::isCategoryEligible($context, $settings['day_promo_categories'])) {
                if ($originalAmount >= $settings['day_promo_min_spend']) {
                    $dayValue = self::valueForCategory($settings, 'day_promo', $context);
                    $discount = 0;
                    if ($settings['day_promo_type'] === 'percent') {
                        $discount = ($originalAmount * $dayValue) / 100;
                        if ($settings['day_promo_max_discount'] > 0 && $discount > $settings['day_promo_max_discount']) {
                            $discount = $settings['day_promo_max_discount'];
                        }
                    } else {
                        $discount = min($dayValue, $originalAmount);
                    }

                    // Proteksi Keuntungan Minimal Toko (Anti-Rugi)
                    if ($priceModal > 0) {
                        $minProfitPercent = max(0, $settings['day_promo_min_profit']);
                        $floorPrice = ceil($priceModal * (1 + ($minProfitPercent / 100)));
                        $maxAllowedDiscount = max(0, (int)$originalAmount - (int)$floorPrice);
                        $discount = min($discount, $maxAllowedDiscount);
                    }

                    $discount = ceil($discount);
                    if ($discount > 0) {
                        $promoName = $settings['promo_day_title'];
                        $eligiblePromos[] = [
                            'type'            => 'day_promo',
                            'title'           => $promoName . ($settings['day_promo_type'] === 'percent' ? " ({$dayValue}%)" : ""),
                            'discount_amount' => (int) $discount,
                            'final_amount'    => max(0, (int) $originalAmount - (int) $discount),
                            'badge'           => "Promo Hari {$dayCheck['day_name']}",
                            'savings_text'    => 'Hemat Rp' . number_format($discount, 0, ',', '.'),
                        ];
                    }
                }
            }
        }

        // 3. Check Date Range Promo (tanggal tertentu)
        $dateCheck = self::isDatePromoActiveToday();
        if ($dateCheck['active']) {
            if (self::isCategoryEligible($context, $settings['date_promo_categories'])) {
                if ($originalAmount >= $settings['date_promo_min_spend']) {
                    $dateValue = self::valueForCategory($settings, 'date_promo', $context);
                    $discount = 0;
                    if ($settings['date_promo_type'] === 'percent') {
                        $discount = ($originalAmount * $dateValue) / 100;
                        if ($settings['date_promo_max_discount'] > 0 && $discount > $settings['date_promo_max_discount']) {
                            $discount = $settings['date_promo_max_discount'];
                        }
                    } else {
                        $discount = min($dateValue, $originalAmount);
                    }

                    // Proteksi Keuntungan Minimal Toko (Anti-Rugi)
                    if ($priceModal > 0) {
                        $minProfitPercent = max(0, $settings['date_promo_min_profit']);
                        $floorPrice = ceil($priceModal * (1 + ($minProfitPercent / 100)));
                        $maxAllowedDiscount = max(0, (int)$originalAmount - (int)$floorPrice);
                        $discount = min($discount, $maxAllowedDiscount);
                    }

                    $discount = ceil($discount);
                    if ($discount > 0) {
                        $eligiblePromos[] = [
                            'type'            => 'date_promo',
                            'title'           => $settings['promo_date_title'] . ($settings['date_promo_type'] === 'percent' ? " ({$dateValue}%)" : ""),
                            'discount_amount' => (int) $discount,
                            'final_amount'    => max(0, (int) $originalAmount - (int) $discount),
                            'badge'           => $settings['promo_date_title'],
                            'savings_text'    => 'Hemat Rp' . number_format($discount, 0, ',', '.'),
                        ];
                    }
                }
            }
        }

        // 4. Selection Logic (Customer Chosen Promo or Best Automatic Default)
        if (empty($eligiblePromos) || $selectedPromoType === 'none') {
            return [
                'has_discount'    => false,
                'original_amount' => (int) $originalAmount,
                'discount_amount' => 0,
                'final_amount'    => (int) $originalAmount,
                'promo_type'      => 'none',
                'promo_title'     => null,
                'promo_badge'     => null,
                'savings_text'    => null,
                'eligible_promos' => $eligiblePromos,
            ];
        }

        // Sort descending by discount_amount for best default
        usort($eligiblePromos, function ($a, $b) {
            return $b['discount_amount'] <=> $a['discount_amount'];
        });

        // Find customer's chosen promo if specified
        $chosen = null;
        if (!empty($selectedPromoType)) {
            foreach ($eligiblePromos as $ep) {
                if ($ep['type'] === $selectedPromoType) {
                    $chosen = $ep;
                    break;
                }
            }
        }

        // Fallback to highest discount if not chosen or invalid
        if (!$chosen) {
            $chosen = $eligiblePromos[0];
        }

        $discountAmount = min($chosen['discount_amount'], (int) $originalAmount);
        $finalAmount = max(0, (int) $originalAmount - $discountAmount);

        return [
            'has_discount'    => true,
            'original_amount' => (int) $originalAmount,
            'discount_amount' => (int) $discountAmount,
            'final_amount'    => (int) $finalAmount,
            'promo_type'      => $chosen['type'],
            'promo_title'     => $chosen['title'],
            'promo_badge'     => $chosen['badge'],
            'savings_text'    => 'Hemat Rp' . number_format($discountAmount, 0, ',', '.'),
            'eligible_promos' => $eligiblePromos,
        ];
    }

    /**
     * Hitung diskon promo untuk keranjang belanja (beberapa produk
     * berbeda dalam satu pembayaran).
     *
     * Aturannya mencerminkan calculateDiscount untuk tiga promo yang
     * sama, dengan penyesuaian keranjang:
     * - Diskon dihitung per barang sesuai kategorinya (nilai khusus per
     *   kategori bila diisi). Promo flat dibagi proporsional menurut
     *   harga barang yang memenuhi kategori.
     * - Syarat minimal belanja dihitung dari subtotal barang yang
     *   memenuhi kategori promo, bukan dari satu barang saja.
     * - Lantai untung minimum berlaku per barang: harga akhir tiap
     *   barang tidak boleh di bawah modal x (1 + minProfit%).
     * - Batas maksimal potongan diterapkan SEKALI untuk satu
     *   pembayaran; bila total diskon melewatinya, diskon tiap barang
     *   dipangkas proporsional dengan total bilangan bulat rupiah.
     *
     * $items: daftar array berisi game (model Game), price_original,
     * dan price_modal. Kembalikan diskon per indeks item, total diskon,
     * dan judul promo terpilih (pilihan pelanggan bila valid, selain
     * itu yang terbesar). Perilaku calculateDiscount lama tidak berubah.
     */
    public static function calculateCartDiscount($user, array $items, ?string $selectedPromoType = null): array
    {
        $settings = self::getSettings();
        $items = array_values($items);

        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += max(0, (int) ($item['price_original'] ?? 0));
        }

        $emptyResult = [
            'has_discount'    => false,
            'original_amount' => (int) $subtotal,
            'discount_amount' => 0,
            'final_amount'    => (int) $subtotal,
            'promo_type'      => 'none',
            'promo_title'     => null,
            'discounts'       => array_fill(0, count($items), 0),
            'eligible_promos' => [],
        ];

        if (empty($items) || $subtotal <= 0) {
            return $emptyResult;
        }

        $dayCheck = self::isDayPromoActiveToday();
        $dateCheck = self::isDatePromoActiveToday();

        $promoDefs = [
            [
                'type'   => 'first_user',
                'prefix' => 'first_user',
                'title'  => $settings['first_user_title'],
                'active' => !empty($settings['first_user_active']) && self::isFirstTimeUser($user),
            ],
            [
                'type'   => 'day_promo',
                'prefix' => 'day_promo',
                'title'  => $settings['promo_day_title'],
                'active' => !empty($dayCheck['active']),
            ],
            [
                'type'   => 'date_promo',
                'prefix' => 'date_promo',
                'title'  => $settings['promo_date_title'],
                'active' => !empty($dateCheck['active']),
            ],
        ];

        $eligiblePromos = [];

        foreach ($promoDefs as $def) {
            if (!$def['active']) {
                continue;
            }

            $prefix = $def['prefix'];
            $allowedCategories = $settings[$prefix . '_categories'] ?? ['all'];
            $promoType = $settings[$prefix . '_type'] ?? 'percent';
            $maxDiscount = (float) ($settings[$prefix . '_max_discount'] ?? 0);
            $minSpend = (float) ($settings[$prefix . '_min_spend'] ?? 0);
            $minProfitPercent = max(0, (float) ($settings[$prefix . '_min_profit'] ?? 0));

            // Barang yang memenuhi kategori promo ini.
            $eligibleIndexes = [];
            $eligibleSubtotal = 0;
            foreach ($items as $idx => $item) {
                if (self::isCategoryEligible($item['game'] ?? null, $allowedCategories)) {
                    $eligibleIndexes[] = $idx;
                    $eligibleSubtotal += max(0, (int) ($item['price_original'] ?? 0));
                }
            }

            if (empty($eligibleIndexes) || $eligibleSubtotal < $minSpend) {
                continue;
            }

            // Diskon mentah per barang.
            $rawDiscounts = array_fill(0, count($items), 0.0);
            $valuesUsed = [];
            foreach ($eligibleIndexes as $idx) {
                $item = $items[$idx];
                $price = max(0, (int) ($item['price_original'] ?? 0));
                $value = self::valueForCategory($settings, $prefix, $item['game'] ?? null);
                $valuesUsed[] = $value;

                if ($promoType === 'percent') {
                    $discount = ($price * $value) / 100;
                } else {
                    // Promo flat dibagi proporsional menurut harga barang.
                    $discount = $eligibleSubtotal > 0
                        ? ($value * $price) / $eligibleSubtotal
                        : 0;
                }

                // Diskon tidak boleh melebihi harga barang itu sendiri.
                $discount = min($discount, (float) $price);

                // Proteksi keuntungan minimal toko per barang (anti rugi).
                $priceModal = (float) ($item['price_modal'] ?? 0);
                if ($priceModal > 0) {
                    $floorPrice = ceil($priceModal * (1 + ($minProfitPercent / 100)));
                    $maxAllowedDiscount = max(0, $price - (int) $floorPrice);
                    $discount = min($discount, (float) $maxAllowedDiscount);
                }

                $rawDiscounts[$idx] = max(0.0, $discount);
            }

            // Bulatkan ke atas per barang, sama seperti calculateDiscount.
            $discounts = [];
            foreach ($rawDiscounts as $idx => $raw) {
                $discounts[$idx] = (int) ceil($raw);
            }

            // Batas maksimal potongan sekali per pembayaran: pangkas
            // proporsional, jaga total tetap bilangan bulat rupiah.
            $totalDiscount = array_sum($discounts);
            if ($maxDiscount > 0 && $totalDiscount > $maxDiscount) {
                $cap = (int) floor($maxDiscount);
                $scale = $cap / $totalDiscount;
                $trimmed = [];
                $fractions = [];
                foreach ($discounts as $idx => $disc) {
                    $scaled = $disc * $scale;
                    $trimmed[$idx] = (int) floor($scaled);
                    $fractions[$idx] = $scaled - $trimmed[$idx];
                }
                $remainder = $cap - array_sum($trimmed);
                if ($remainder > 0) {
                    $order = array_keys($fractions);
                    usort($order, function ($a, $b) use ($fractions) {
                        return $fractions[$b] <=> $fractions[$a];
                    });
                    foreach ($order as $idx) {
                        if ($remainder <= 0) {
                            break;
                        }
                        // Jangan naikkan diskon barang melewati hitungan awalnya.
                        if ($trimmed[$idx] < $discounts[$idx]) {
                            $trimmed[$idx]++;
                            $remainder--;
                        }
                    }
                }
                $discounts = $trimmed;
                $totalDiscount = array_sum($discounts);
            }

            if ($totalDiscount <= 0) {
                continue;
            }

            $title = $def['title'];
            if ($promoType === 'percent' && !empty($valuesUsed)
                && count(array_unique($valuesUsed)) === 1) {
                $title .= ' (' . $valuesUsed[0] . '%)';
            }

            $eligiblePromos[] = [
                'type'            => $def['type'],
                'title'           => $title,
                'discount_amount' => (int) $totalDiscount,
                'discounts'       => $discounts,
            ];
        }

        if (empty($eligiblePromos) || $selectedPromoType === 'none') {
            $emptyResult['eligible_promos'] = array_map(function ($ep) {
                return [
                    'type'            => $ep['type'],
                    'title'           => $ep['title'],
                    'discount_amount' => $ep['discount_amount'],
                ];
            }, $eligiblePromos);
            return $emptyResult;
        }

        usort($eligiblePromos, function ($a, $b) {
            return $b['discount_amount'] <=> $a['discount_amount'];
        });

        $chosen = null;
        if (!empty($selectedPromoType)) {
            foreach ($eligiblePromos as $ep) {
                if ($ep['type'] === $selectedPromoType) {
                    $chosen = $ep;
                    break;
                }
            }
        }
        if (!$chosen) {
            $chosen = $eligiblePromos[0];
        }

        $discountAmount = min((int) $chosen['discount_amount'], (int) $subtotal);

        return [
            'has_discount'    => true,
            'original_amount' => (int) $subtotal,
            'discount_amount' => (int) $discountAmount,
            'final_amount'    => max(0, (int) $subtotal - $discountAmount),
            'promo_type'      => $chosen['type'],
            'promo_title'     => $chosen['title'],
            'discounts'       => $chosen['discounts'],
            'eligible_promos' => array_map(function ($ep) {
                return [
                    'type'            => $ep['type'],
                    'title'           => $ep['title'],
                    'discount_amount' => $ep['discount_amount'],
                ];
            }, $eligiblePromos),
        ];
    }

    /**
     * Ensure database columns exist for discount breakdown
     */
    public static function ensureSchema(): void
    {
        try {
            if (Schema::hasTable('transactions')) {
                if (!Schema::hasColumn('transactions', 'discount_amount')) {
                    Schema::table('transactions', function (Blueprint $table) {
                        $table->integer('discount_amount')->default(0)->after('amount');
                    });
                }
                if (!Schema::hasColumn('transactions', 'original_amount')) {
                    Schema::table('transactions', function (Blueprint $table) {
                        $table->integer('original_amount')->nullable()->after('discount_amount');
                    });
                }
                if (!Schema::hasColumn('transactions', 'promo_title')) {
                    Schema::table('transactions', function (Blueprint $table) {
                        $table->string('promo_title')->nullable()->after('original_amount');
                    });
                }
            }
        } catch (\Throwable $e) {
            // Ignore if columns already exist
        }
    }
}
