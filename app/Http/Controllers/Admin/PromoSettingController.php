<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\PromoHelper;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class PromoSettingController extends Controller
{
    public function index()
    {
        PromoHelper::ensureSchema();
        $settings = PromoHelper::getSettings();
        $todayCheck = PromoHelper::isDayPromoActiveToday();
        $dateCheck = PromoHelper::isDatePromoActiveToday();
        $dayNames = PromoHelper::$dayNames;

        // Statistics
        $totalDiscountGiven = 0;
        $totalDiscountOrders = 0;
        if (\Illuminate\Support\Facades\Schema::hasColumn('transactions', 'discount_amount')) {
            $totalDiscountOrders = Transaction::where('discount_amount', '>', 0)->count();
            $totalDiscountGiven = (float) Transaction::where('discount_amount', '>', 0)->sum('discount_amount');
        }

        $availableCategories = PromoHelper::$availableCategories;

        return view('admin.promos.index', compact('settings', 'todayCheck', 'dateCheck', 'dayNames', 'availableCategories', 'totalDiscountOrders', 'totalDiscountGiven'));
    }

    public function update(Request $request)
    {
        PromoHelper::ensureSchema();

        $request->validate([
            'promo_first_user_title'        => 'nullable|string|max:100',
            'promo_first_user_type'         => 'required|in:percent,fixed',
            'promo_first_user_value'        => 'required|numeric|min:0',
            'promo_first_user_max_discount' => 'nullable|numeric|min:0',
            'promo_first_user_min_spend'    => 'nullable|numeric|min:0',
            'promo_first_user_min_profit'   => 'nullable|numeric|min:0|max:100',
            'promo_first_user_categories'   => 'nullable|array',
            'promo_first_user_banner'       => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',

            'promo_day_title'               => 'nullable|string|max:100',
            'promo_day_days'                => 'nullable|array',
            'promo_day_days.*'              => 'integer|between:0,6',
            'promo_day_type'                => 'required|in:percent,fixed',
            'promo_day_value'               => 'required|numeric|min:0',
            'promo_day_max_discount'        => 'nullable|numeric|min:0',
            'promo_day_min_spend'           => 'nullable|numeric|min:0',
            'promo_day_min_profit'          => 'nullable|numeric|min:0|max:100',
            'promo_day_categories'          => 'nullable|array',
            'promo_day_banner'              => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',

            'promo_first_user_category_values' => 'nullable|array',
            'promo_first_user_category_values.*' => 'nullable|numeric|min:0',
            'promo_day_category_values'     => 'nullable|array',
            'promo_day_category_values.*'   => 'nullable|numeric|min:0',

            'promo_date_title'              => 'nullable|string|max:100',
            'promo_date_start'              => 'nullable|date',
            'promo_date_end'                => 'nullable|date|after_or_equal:promo_date_start',
            'promo_date_type'               => 'required_with:promo_date_active|in:percent,fixed',
            'promo_date_value'              => 'nullable|numeric|min:0',
            'promo_date_category_values'    => 'nullable|array',
            'promo_date_category_values.*'  => 'nullable|numeric|min:0',
            'promo_date_max_discount'       => 'nullable|numeric|min:0',
            'promo_date_min_spend'          => 'nullable|numeric|min:0',
            'promo_date_min_profit'         => 'nullable|numeric|min:0|max:100',
            'promo_date_categories'         => 'nullable|array',
            'promo_date_banner'             => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',

            'promo_popup_slide_links'       => 'nullable|array',
            'promo_popup_slide_links.*'     => 'nullable|string|max:500',
            'promo_popup_slide_remove'      => 'nullable|array',
            'promo_popup_new_images'        => 'nullable|array',
            'promo_popup_new_images.*'      => 'image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'promo_popup_new_link'          => 'nullable|string|max:500',
        ]);

        // 1. First Time User Discount
        Setting::set('promo_first_user_active', $request->has('promo_first_user_active') ? '1' : '0');
        Setting::set('promo_first_user_title', trim($request->input('promo_first_user_title') ?: 'Diskon Spesial Pengguna Baru'));
        Setting::set('promo_first_user_type', $request->input('promo_first_user_type', 'percent'));
        Setting::set('promo_first_user_value', (string)(float)$request->input('promo_first_user_value', 10));
        Setting::set('promo_first_user_max_discount', (string)(float)$request->input('promo_first_user_max_discount', 0));
        Setting::set('promo_first_user_min_spend', (string)(float)$request->input('promo_first_user_min_spend', 0));
        Setting::set('promo_first_user_min_profit', (string)(float)$request->input('promo_first_user_min_profit', 2));

        if ($request->hasFile('promo_first_user_banner')) {
            $file = $request->file('promo_first_user_banner');
            $filename = 'banner-promo-pengguna-baru-' . time() . '.' . $file->getClientOriginalExtension();
            $filename = $this->storeUploadedImage($file, $filename);
            Setting::set('promo_first_user_banner', 'images/' . $filename);
        }

        $firstCats = $request->input('promo_first_user_categories', ['all']);
        if (empty($firstCats)) $firstCats = ['all'];
        Setting::set('promo_first_user_categories', json_encode(array_values((array)$firstCats)));

        // 2. Day-of-Week Recurring Promo
        Setting::set('promo_day_active', $request->has('promo_day_active') ? '1' : '0');
        Setting::set('promo_day_title', trim($request->input('promo_day_title') ?: 'Promo Hari Spesial'));
        
        $selectedDays = $request->input('promo_day_days', []);
        $cleanDays = array_values(array_map('intval', (array)$selectedDays));
        Setting::set('promo_day_days', json_encode($cleanDays));

        Setting::set('promo_day_type', $request->input('promo_day_type', 'percent'));
        Setting::set('promo_day_value', (string)(float)$request->input('promo_day_value', 5));
        Setting::set('promo_day_max_discount', (string)(float)$request->input('promo_day_max_discount', 0));
        Setting::set('promo_day_min_spend', (string)(float)$request->input('promo_day_min_spend', 0));
        Setting::set('promo_day_min_profit', (string)(float)$request->input('promo_day_min_profit', 2));

        if ($request->hasFile('promo_day_banner')) {
            $file = $request->file('promo_day_banner');
            $filename = 'banner-promo-hari-' . time() . '.' . $file->getClientOriginalExtension();
            $filename = $this->storeUploadedImage($file, $filename);
            Setting::set('promo_day_banner', 'images/' . $filename);
        }

        $dayCats = $request->input('promo_day_categories', ['all']);
        if (empty($dayCats)) $dayCats = ['all'];
        Setting::set('promo_day_categories', json_encode(array_values((array)$dayCats)));

        // 3. Nilai khusus per kategori (kosong = ikut nilai utama promo)
        $saveCatValues = function ($inputName, $settingKey) use ($request) {
            $raw = (array) $request->input($inputName, []);
            $clean = [];
            foreach (['games', 'apps', 'software', 'voucher'] as $code) {
                if (isset($raw[$code]) && $raw[$code] !== '' && is_numeric($raw[$code])) {
                    $clean[$code] = (float) $raw[$code];
                }
            }
            Setting::set($settingKey, json_encode($clean));
        };
        $saveCatValues('promo_first_user_category_values', 'promo_first_user_category_values');
        $saveCatValues('promo_day_category_values', 'promo_day_category_values');
        $saveCatValues('promo_date_category_values', 'promo_date_category_values');

        // 4. Promo Tanggal Khusus (rentang tanggal tertentu)
        Setting::set('promo_date_active', $request->has('promo_date_active') ? '1' : '0');
        Setting::set('promo_date_title', trim($request->input('promo_date_title') ?: 'Promo Tanggal Spesial'));
        Setting::set('promo_date_start', (string) $request->input('promo_date_start', ''));
        Setting::set('promo_date_end', (string) $request->input('promo_date_end', ''));
        Setting::set('promo_date_type', $request->input('promo_date_type', 'percent'));
        Setting::set('promo_date_value', (string)(float)$request->input('promo_date_value', 0));
        Setting::set('promo_date_max_discount', (string)(float)$request->input('promo_date_max_discount', 0));
        Setting::set('promo_date_min_spend', (string)(float)$request->input('promo_date_min_spend', 0));
        Setting::set('promo_date_min_profit', (string)(float)$request->input('promo_date_min_profit', 2));

        if ($request->hasFile('promo_date_banner')) {
            $file = $request->file('promo_date_banner');
            $filename = 'banner-promo-tanggal-' . time() . '.' . $file->getClientOriginalExtension();
            $filename = $this->storeUploadedImage($file, $filename);
            Setting::set('promo_date_banner', 'images/' . $filename);
        }

        $dateCats = $request->input('promo_date_categories', ['all']);
        if (empty($dateCats)) $dateCats = ['all'];
        Setting::set('promo_date_categories', json_encode(array_values((array)$dateCats)));

        // 5. Popup Promo untuk semua pengunjung: daftar poster (boleh lebih
        // dari satu, tampil sebagai slider di toko), diatur penuh dari
        // halaman admin ini tanpa perlu mengubah kode.
        Setting::set('promo_popup_active', $request->has('promo_popup_active') ? '1' : '0');

        $rawSlides = json_decode((string) Setting::get('promo_popup_slides', ''), true);
        $slides = [];
        if (is_array($rawSlides)) {
            foreach ($rawSlides as $oneSlide) {
                if (is_array($oneSlide) && !empty($oneSlide['image'])) {
                    $slides[] = ['image' => (string) $oneSlide['image'], 'link' => (string) ($oneSlide['link'] ?? '')];
                }
            }
        }
        if (empty($slides)) {
            $legacyPopupImage = (string) Setting::get('promo_popup_image', '');
            if (!empty($legacyPopupImage)) {
                $slides[] = ['image' => $legacyPopupImage, 'link' => (string) Setting::get('promo_popup_link', '')];
            }
        }

        $slideLinks = (array) $request->input('promo_popup_slide_links', []);
        $slideRemove = (array) $request->input('promo_popup_slide_remove', []);
        $keptSlides = [];
        foreach ($slides as $slideIdx => $oneSlide) {
            if (!empty($slideRemove[$slideIdx])) {
                continue;
            }
            if (isset($slideLinks[$slideIdx])) {
                $oneSlide['link'] = trim((string) $slideLinks[$slideIdx]);
            }
            $keptSlides[] = $oneSlide;
        }

        if ($request->hasFile('promo_popup_new_images')) {
            foreach ((array) $request->file('promo_popup_new_images') as $newFile) {
                if (!$newFile || !$newFile->isValid()) {
                    continue;
                }
                $filename = 'popup-promo-' . time() . '-' . uniqid() . '.' . $newFile->getClientOriginalExtension();
                $filename = $this->storeUploadedImage($newFile, $filename);
                $keptSlides[] = ['image' => 'images/' . $filename, 'link' => trim((string) $request->input('promo_popup_new_link', ''))];
            }
        }

        Setting::set('promo_popup_slides', json_encode($keptSlides));
        // Jaga kesesuaian dengan pengaturan gambar tunggal lama.
        Setting::set('promo_popup_image', $keptSlides[0]['image'] ?? '');
        Setting::set('promo_popup_link', $keptSlides[0]['link'] ?? '');

        return back()->with('success', 'Pengaturan Diskon Pengguna Baru, Promo Hari Spesial & Promo Tanggal Khusus berhasil diperbarui dan aktif otomatis!');
    }

    /**
     * Simpan berkas unggahan ke folder images yang benar-benar terbaca
     * situs. Di hosting ToTap, isi folder public diangkat ke root
     * (public_html), jadi alamat /images/... dibaca dari <root>/images,
     * sedangkan public_path() menunjuk <root>/public/images yang tidak
     * terbaca web. Akibatnya poster hasil unggahan admin selama ini
     * tersimpan rapi tetapi alamatnya 404. Berkas tetap disimpan ke
     * folder public seperti biasa, lalu disalin ke <root>/images bila
     * folder itu ada dan berbeda tempat.
     */
    private function storeUploadedImage($file, string $filename): string
    {
        $finalName = $this->convertUploadToWebp($file, $filename);
        if ($finalName !== null) {
            $filename = $finalName;
        } else {
            $file->move(public_path('images'), $filename);
        }

        try {
            $rootImages = base_path('images');
            if (is_dir($rootImages) && realpath($rootImages) !== realpath(public_path('images'))) {
                copy(public_path('images/' . $filename), $rootImages . '/' . $filename);
            }
        } catch (\Throwable $e) {
            // Salinan tambahan gagal tidak boleh menggagalkan penyimpanan
            // pengaturan; berkas utama sudah tersimpan di folder public.
        }

        return $filename;
    }

    /**
     * Kecilkan dan ubah unggahan gambar menjadi WebP (sisi terpanjang
     * maksimal 1000 piksel, kualitas 82) memakai GD, supaya poster dan
     * banner promo tidak lagi berukuran megabita seperti poster PNG
     * 1600x1600 2 MB yang menjadi LCP di laporan PageSpeed 9 Des 2026.
     * Mengembalikan nama berkas .webp yang tersimpan di folder public
     * images, atau null bila konversi tidak bisa dilakukan (GD atau
     * dukungan WebP tidak ada, berkas GIF yang mungkin beranimasi, atau
     * galat apa pun) supaya pemanggil menyimpan berkas aslinya.
     */
    private function convertUploadToWebp($file, string $filename): ?string
    {
        try {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if ($ext === 'webp' || $ext === 'gif') {
                return null;
            }
            if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) {
                return null;
            }
            $raw = file_get_contents($file->getRealPath());
            if ($raw === false) {
                return null;
            }
            $img = imagecreatefromstring($raw);
            if ($img === false) {
                return null;
            }
            $w = imagesx($img);
            $h = imagesy($img);
            $max = 1000;
            if ($w > $max || $h > $max) {
                $scale = $max / max($w, $h);
                $nw = max(1, (int) round($w * $scale));
                $nh = max(1, (int) round($h * $scale));
                $resized = imagecreatetruecolor($nw, $nh);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($img);
                $img = $resized;
            } else {
                imagealphablending($img, false);
                imagesavealpha($img, true);
            }
            $webpName = pathinfo($filename, PATHINFO_FILENAME) . '.webp';
            $dest = public_path('images/' . $webpName);
            $ok = imagewebp($img, $dest, 82);
            imagedestroy($img);
            if (!$ok || !file_exists($dest)) {
                return null;
            }
            return $webpName;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function simulate(Request $request)
    {
        $amount = (float) $request->input('amount', 50000);
        $modal = (float) $request->input('modal', 0);
        $email = trim($request->input('email', ''));
        $category = trim($request->input('category', 'all'));

        $user = null;
        if (!empty($email)) {
            $user = User::where('email', $email)->orWhere('phone_number', $email)->first();
        }

        $result = PromoHelper::calculateDiscount($user, $amount, $category, $modal);
        $isFirstTime = $user ? PromoHelper::isFirstTimeUser($user) : null;
        $dayCheck = PromoHelper::isDayPromoActiveToday();

        return response()->json([
            'success'       => true,
            'user_found'    => (bool) $user,
            'user_name'     => $user ? $user->name : null,
            'is_first_time' => $isFirstTime,
            'today_day'     => $dayCheck['day_name'],
            'day_active'    => $dayCheck['active'],
            'category'      => $category,
            'modal'         => $modal,
            'calculation'   => $result,
        ]);
    }
}
