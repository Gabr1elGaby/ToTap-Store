<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GameProduct;
use App\Services\VipResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TopUpController extends Controller
{
    public function index()
    {
        return view('topup.index');
    }

    protected function findGameBySlug(string $slug, bool $onlyActive = false): Game
    {
        $slugAliases = [
            'mobile-legends' => 'mobile-legend',
            'mobile-legend'  => 'mobile-legend',
            'freefire'       => 'free-fire',
            'free-fire'      => 'free-fire',
            'pubg'           => 'pubg-mobile',
            'pubg-mobile'    => 'pubg-mobile',
        ];
        $canonical = $slugAliases[strtolower($slug)] ?? $slug;

        $query = Game::where(function ($q) use ($slug, $canonical) {
            $q->where('slug', $slug)->orWhere('slug', $canonical);
        });

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->firstOrFail();
    }

    public function show($slug)
    {
        $game = $this->findGameBySlug($slug, true);

        $threshold = \App\Models\Setting::get('vip_balance_threshold');
        $vipBalance = ($threshold !== null && $threshold !== '') ? (float)$threshold : 0.0;
        
        try {
            $vipBalance = (float) Cache::remember('vip_profile_balance', 120, function () {
                try {
                    $profile = app(VipResellerService::class)->getProfile();
                    if (isset($profile['result']) && $profile['result'] === true && isset($profile['data']['balance'])) {
                        return (float) $profile['data']['balance'];
                    }
                } catch (\Throwable $e) {}
                $threshold = \App\Models\Setting::get('vip_balance_threshold');
                return ($threshold !== null && $threshold !== '') ? (float)$threshold : 0.0;
            });

            // AUTO-UPDATE STOK & HARGA MODAL OTOMATIS DARI VIP RESELLER (Cache 15 Menit)
            $cacheKey = 'vip_auto_sync_' . $game->slug;
            if (!Cache::has($cacheKey)) {
                $vipApi = app(VipResellerService::class);
                $filterMap = [
                    'mobile-legend' => 'Mobile Legends',
                    'mobile-legends' => 'Mobile Legends',
                    'valorant' => 'Valorant',
                    'free-fire' => 'Free Fire',
                    'freefire' => 'Free Fire',
                    'roblox' => 'Roblox',
                    'pubg' => 'PUBG',
                    'pubg-mobile' => 'PUBG',
                    'netflix' => 'Netflix',
                    'netflix-premium' => 'Netflix',
                    'marvel-rivals' => 'Marvel Rivals',
                ];
                $keyword = $filterMap[$game->slug] ?? $game->name;
                $apiRes = $vipApi->getGameProducts($keyword);
                if (isset($apiRes['result']) && $apiRes['result'] === true && !empty($apiRes['data'])) {
                    $apiItems = collect($apiRes['data'])->keyBy('code');
                    $localProds = $game->products()->get();
                    foreach ($localProds as $lp) {
                        if ($apiItems->has($lp->product_code)) {
                            $aItem = $apiItems->get($lp->product_code);
                            $aStatus = strtolower($aItem['status']) === 'available' ? 'available' : 'empty';
                            $latestModal = \App\Services\VipResellerService::getAccountPrice($aItem['price'] ?? $lp->price_modal);
                            
                            $margin = $lp->price_sell > $lp->price_modal ? ($lp->price_sell - $lp->price_modal) : ceil($latestModal * 0.05);
                            $newSell = $latestModal + $margin;
                            
                            if ($lp->price_modal != $latestModal || $lp->status !== $aStatus) {
                                $lp->update([
                                    'price_modal' => $latestModal,
                                    'price_sell' => ceil($newSell),
                                    'status' => $aStatus,
                                ]);
                            }
                        }
                    }
                }
                Cache::put($cacheKey, true, 900); // 15 minutes cache
            }
        } catch (\Throwable $e) {
            // Fallback ke $vipBalance
        }

        $isAppOrVoucher = in_array($game->category, ['Aplikasi Premium', 'Voucher', 'App & Entertainment']) 
            || str_contains(strtolower($game->category ?? ''), 'app') 
            || str_contains(strtolower($game->category ?? ''), 'aplikasi')
            || str_contains(strtolower($game->category ?? ''), 'streaming')
            || str_contains(strtolower($game->category ?? ''), 'voucher')
            || str_contains(strtolower($game->category ?? ''), 'transfer')
            || str_contains(strtolower($game->name), 'premium')
            || str_contains(strtolower($game->name), 'netflix')
            || str_contains(strtolower($game->name), 'voucher');

        $threshold = (float) \App\Models\Setting::get('vip_balance_threshold', 0);
        $hasBalanceThreshold = ($threshold > 0 && $vipBalance > 0);

        $allProducts = $game->products()
            ->where(function($q) {
                $q->where('status', 'available')
                  ->orWhere(function($sub) {
                      // Produk asal VIP Reseller yang stoknya kosong tetap
                      // ditampilkan dengan tanda habis, tidak dihilangkan.
                      // Yang disembunyikan hanya yang sudah tidak ada di
                      // katalog VIP (status discontinued). Produk manual
                      // tidak ikut aturan ini.
                      $sub->where('status', 'empty')
                          ->where(function($p) {
                              $p->where('provider', 'vip_reseller')
                                ->orWhere(function($pp) {
                                    $pp->whereNull('provider')
                                       ->whereNotNull('product_code')
                                       ->where('product_code', '!=', '');
                                });
                          });
                  });
            })
            ->where(function($sq) {
                $sq->where('price_modal', '>', 0)
                   ->orWhere('provider', '!=', 'vip_reseller')
                   ->orWhere('price_sell', '>', 0);
            })
            ->orderBy('price_sell')
            ->get();

        $uniqueProducts = collect();
        $seenKeys = [];

        foreach ($allProducts as $product) {
            $modal = (float)$product->price_modal;
            $isManualProduct = ($product->provider === 'manual') 
                || ($game->category === 'manual') 
                || empty($product->product_code) 
                || str_contains(strtolower($game->slug ?? ''), 'chatgpt') || str_contains(strtolower($game->name ?? ''), 'chatgpt')
                || str_contains(strtolower($game->slug ?? ''), 'youku') || str_contains(strtolower($game->name ?? ''), 'youku')
                || str_contains(strtolower($game->slug ?? ''), 'claude') || str_contains(strtolower($game->name ?? ''), 'claude');
            $isOutOfStock = ($product->status !== 'available');
            if ($product->status === 'empty' && $isManualProduct) {
                // Jaring pengaman: produk manual berstatus empty tetap
                // disembunyikan seperti sebelumnya; aturan tampil bertanda
                // habis hanya untuk produk asal VIP Reseller.
                continue;
            }
            $name = strtolower(trim($product->name));
            
            // 1. FILTERING STRICT: Hapus produk Skin, First Top Up, Charisma, dan NON-IDN (Global/Luar Negeri)
            if (
                str_contains($name, 'first top') ||
                str_contains($name, 'first-top') ||
                str_contains($name, 'first topup') ||
                str_contains($name, 'first_top') ||
                str_contains($name, 'first') ||
                str_contains($name, 'skin') || 
                str_contains($name, 'charisma') || 
                str_contains($name, 'p.ace') || 
                str_contains($name, 'champion') || 
                str_contains($name, 'lightborn') || 
                str_contains($name, 'epic') ||
                str_contains($name, 'global') ||
                str_contains($name, 'brazil') ||
                str_contains($name, 'br') ||
                str_contains($name, 'my') ||
                str_contains($name, 'malaysia') ||
                str_contains($name, 'ph') ||
                str_contains($name, 'philippines')
            ) {
                if (preg_match('/\b(first|skin|global|brazil|br|my|malaysia|ph|philippines|charisma|p\.ace|champion|lightborn|epic)\b/i', $name)) {
                    continue;
                }
            }
            
            // Hilangkan titik (.) yang digunakan sebagai pemisah ribuan agar 1.446 terbaca 1446
            $nameForMath = str_replace('.', '', $name);

            $isPass = (str_contains($name, 'pass') || str_contains($name, 'weekly') || str_contains($name, 'starlight') || str_contains($name, 'twilight') || str_contains($name, 'member') || str_contains($name, 'bundle') || str_contains($name, 'gsuite') || str_contains($name, 'invite') || str_contains($name, 'individu') || str_contains($name, 'family') || str_contains($name, 'private') || str_contains($name, 'shared') || str_contains($name, 'garansi') || str_contains($name, 'bulan') || str_contains($name, 'hari') || str_contains($name, 'tahun'));
            
            $uniqueKey = $name;
            $qty = 0;

            if ($isAppOrVoucher || $isPass) {
                // Untuk Aplikasi Premium, Streaming, Voucher, atau Variasi Paket:
                // Setiap varian adalah produk unik
                $uniqueKey = preg_replace('/[^a-z0-9]/', '', $name);
            } else {
                if (preg_match('/^(\d+)\s*\+\s*(\d+)\s*(?:diamond|points|point|vp|uc|cp|dm)/i', $nameForMath, $m)) {
                    $qty = (int)$m[1] + (int)$m[2]; 
                } 
                elseif (preg_match('/^(\d+)\s*(?:diamond|points|point|vp|uc|cp|dm|gems|tokens|coin|coins)/i', $nameForMath, $m)) {
                    $qty = (int)$m[1]; 
                }
                elseif (preg_match('/(\d+)\s*(?:diamond|points|point|vp|uc|cp|dm|gems|tokens|coin|coins)/i', $nameForMath, $m)) {
                    $qty = (int)$m[1];
                }
                elseif (preg_match('/^(\d+)\s*\+\s*(\d+)/', $nameForMath, $m)) {
                    $qty = (int)$m[1] + (int)$m[2];
                }
                elseif (preg_match('/^(\d+)$/', trim($nameForMath), $m)) {
                    $qty = (int)$m[1];
                }

                if ($qty > 0) {
                    $uniqueKey = 'qty_' . $qty; 
                } else {
                    $uniqueKey = preg_replace('/[^a-z0-9]/', '', $name);
                }
            }
            
            $product->_qty = $qty;
            
            // Buat nama pendek yang rapi
            $shortName = $product->name;
            if (!$isAppOrVoucher) {
                $shortName = preg_replace('/\(.*?\)/', '', $shortName);
                $shortName = str_ireplace('Diamonds', 'DM', $shortName);
                $shortName = str_ireplace('Diamond', 'DM', $shortName);
                $shortName = str_ireplace('Bonus', '', $shortName);
                $shortName = str_ireplace('First Top Up', '', $shortName);
                $shortName = preg_replace('/\s+\+\s+/', ' ', $shortName);
                if (trim($shortName) == '' || trim($shortName) == 'DM' || trim($shortName) == '+') {
                    $shortName = $qty . ' DM';
                }
            }
            $product->_short_name = trim($shortName);

            // 3. DEDUPLIKASI: Simpan hanya versi termurah
            if (!isset($seenKeys[$uniqueKey])) {
                $seenKeys[$uniqueKey] = true;
                $uniqueProducts->push($product);
            }
        }

        // 4. PENGELOMPOKAN KE KATEGORI
        if ($isAppOrVoucher) {
            $categories = [
                'Pilihan Paket Langganan' => collect(),
            ];
            foreach ($uniqueProducts as $product) {
                $categories['Pilihan Paket Langganan']->push($product);
            }
        } else {
            $categories = [
                'Pass & Member' => collect(),
                'Mata Uang Game' => collect(),
                'Item & Lainnya' => collect(),
            ];

            foreach ($uniqueProducts as $product) {
                $name = strtolower($product->name);
                
                if (
                    str_contains($name, 'weekly') || 
                    str_contains($name, 'monthly') || 
                    str_contains($name, 'bundle') || 
                    str_contains($name, 'pass') || 
                    str_contains($name, 'twilight') || 
                    str_contains($name, 'starlight') || 
                    str_contains($name, 'member') || 
                    str_contains($name, 'battle') || 
                    str_contains($name, 'subscription')
                ) {
                    $categories['Pass & Member']->push($product);
                } elseif (str_contains($name, 'name') || str_contains($name, 'nama') || str_contains($name, 'squad') || str_contains($name, 'crystal') || str_contains($name, 'ticket') || str_contains($name, 'token') || str_contains($name, 'gift card')) {
                    $categories['Item & Lainnya']->push($product);
                } else {
                    $categories['Mata Uang Game']->push($product);
                }
            }
        }

        // Urutkan produk di dalam kategori berdasarkan harga jual terendah ke tertinggi
        $finalCategories = [];
        foreach ($categories as $catName => $items) {
            if ($items->isNotEmpty()) {
                $finalCategories[$catName] = $items->sort(function ($a, $b) {
                    if ($a->_qty == $b->_qty) {
                        return $a->price_sell <=> $b->price_sell;
                    }
                    return ($a->_qty > 0 && $b->_qty > 0) ? ($a->_qty <=> $b->_qty) : ($a->price_sell <=> $b->price_sell);
                })->values();
            }
        }

        $stockMap = [];
        $queueMap = [];
        $stockCountMap = [];
        foreach ($uniqueProducts as $p) {
            $modal = (float) $p->price_modal;
            $isManual = ($p->provider === 'manual') 
                || ($game->category === 'manual') 
                || empty($p->product_code)
                || str_contains(strtolower($game->slug ?? ''), 'chatgpt') || str_contains(strtolower($game->name ?? ''), 'chatgpt')
                || str_contains(strtolower($game->slug ?? ''), 'youku') || str_contains(strtolower($game->name ?? ''), 'youku')
                || str_contains(strtolower($game->slug ?? ''), 'claude') || str_contains(strtolower($game->name ?? ''), 'claude');
            $isQueue = false;
            $stockCount = null;

            if ($isManual) {
                // Untuk produk manual (ChatGPT, Youku, dll): jika statusnya 'available', pembeli langsung bisa order!
                // Jika produk memiliki stok database yang diisi (misal Claude), cek ketersediaan stoknya.
                $hasStockPool = $p->stocks()->exists();
                if ($hasStockPool) {
                    $stockCount = $p->availableStocks()->count();
                    $isOutOfStock = ($p->status !== 'available' || $stockCount <= 0);
                } else {
                    $isOutOfStock = ($p->status !== 'available');
                }
                if (str_contains(strtolower($game->slug ?? ''), 'chatgpt') || str_contains(strtolower($game->name ?? ''), 'chatgpt')) {
                    $isQueue = true;
                }
            } else {
                // Status stok menggunakan data tersinkronisasi dari database (Super Cepat & Bebas Lag)
                $isOutOfStock = ($p->status !== 'available');
                if ($hasBalanceThreshold && $modal > $vipBalance) {
                    $isQueue = true;
                }
                // Cek juga apakah ada stok pool di database (untuk produk VIP Reseller dengan stok fisik)
                $hasStockPool = $p->stocks()->exists();
                if ($hasStockPool) {
                    $stockCount = $p->availableStocks()->count();
                }

                // Khusus Aplikasi Premium: jika tidak ada stok pool lokal, ambil jumlah stok
                // dari VIP Reseller persis seperti badge Stok VIP di admin (cache yang sama),
                // supaya modal konfirmasi bisa menampilkan jumlah Pcs, bukan Manual.
                if ($stockCount === null && $isAppOrVoucher && !empty($p->product_code)) {
                    try {
                        $vipStockInfo = \Illuminate\Support\Facades\Cache::remember('admin_vip_stock_' . $p->product_code, 10, function () use ($p) {
                            $res = app(\App\Services\VipResellerService::class)->checkServiceStock($p->product_code);
                            $parsed = \App\Services\VipResellerService::parseStockResponse($res);
                            if ($parsed !== null) {
                                return $parsed;
                            }
                            if ($p->status === 'available') {
                                return ['status' => 'available', 'stock' => null, 'label' => 'Tersedia'];
                            }
                            return ['status' => 'unknown', 'stock' => null, 'label' => '-'];
                        });
                        if (isset($vipStockInfo['stock']) && $vipStockInfo['stock'] !== null) {
                            $stockCount = (int) $vipStockInfo['stock'];
                        }
                        if (($vipStockInfo['status'] ?? null) === 'empty') {
                            // VIP menyatakan stok habis: tampilkan "Stok Habis" dan blokir pilihan,
                            // jangan jatuh ke label "Manual".
                            $isOutOfStock = true;
                        }
                    } catch (\Throwable $e) {
                        // Gagal cek stok VIP: biarkan null (label jatuh ke Manual), halaman tetap jalan.
                    }
                }
            }
            $stockMap[(string)$p->id] = $isOutOfStock;
            $queueMap[(string)$p->id] = $isQueue;
            $stockCountMap[(string)$p->id] = $stockCount;
        }

        $user = auth()->user();
        $promoSettings = \App\Helpers\PromoHelper::getSettings();
        $dayCheck = \App\Helpers\PromoHelper::isDayPromoActiveToday();
        $dateCheck = \App\Helpers\PromoHelper::isDatePromoActiveToday();
        $isFirstTime = \App\Helpers\PromoHelper::isFirstTimeUser($user);

        $response = response()->view('topup.show', [
            'game' => $game,
            'categories' => $finalCategories,
            'vipBalance' => $vipBalance,
            'stockMap' => $stockMap,
            'queueMap' => $queueMap,
            'stockCountMap' => $stockCountMap,
            'promoSettings' => $promoSettings,
            'dayCheck' => $dayCheck,
            'dateCheck' => $dateCheck,
            'isFirstTime' => $isFirstTime,
        ]);

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        $response->headers->set('X-LiteSpeed-Cache-Control', 'no-cache');

        return $response;
    }

    public function stockStatus($slug)
    {
        $game = $this->findGameBySlug($slug);
        $threshold = \App\Models\Setting::get('vip_balance_threshold');
        $vipBalance = ($threshold !== null && $threshold !== '') ? (float)$threshold : 0.0;
        
        try {
            $vipBalance = (float) Cache::remember('vip_profile_balance', 120, function () {
                try {
                    $profile = app(VipResellerService::class)->getProfile();
                    if (isset($profile['result']) && $profile['result'] === true && isset($profile['data']['balance'])) {
                        return (float) $profile['data']['balance'];
                    }
                } catch (\Throwable $e) {}
                $threshold = \App\Models\Setting::get('vip_balance_threshold');
                return ($threshold !== null && $threshold !== '') ? (float)$threshold : 0.0;
            });

            // AUTO-UPDATE STOK & HARGA MODAL OTOMATIS DARI VIP RESELLER (Cache 15 Menit)
            $cacheKey = 'vip_auto_sync_' . $game->slug;
            if (!Cache::has($cacheKey)) {
                $vipApi = app(VipResellerService::class);
                $filterMap = [
                    'mobile-legend' => 'Mobile Legends',
                    'mobile-legends' => 'Mobile Legends',
                    'valorant' => 'Valorant',
                    'free-fire' => 'Free Fire',
                    'freefire' => 'Free Fire',
                    'roblox' => 'Roblox',
                    'pubg' => 'PUBG',
                    'pubg-mobile' => 'PUBG',
                    'netflix' => 'Netflix',
                    'netflix-premium' => 'Netflix',
                    'marvel-rivals' => 'Marvel Rivals',
                ];
                $keyword = $filterMap[$game->slug] ?? $game->name;
                $apiRes = $vipApi->getGameProducts($keyword);
                if (isset($apiRes['result']) && $apiRes['result'] === true && !empty($apiRes['data'])) {
                    $apiItems = collect($apiRes['data'])->keyBy('code');
                    $localProds = $game->products()->get();
                    foreach ($localProds as $lp) {
                        if ($apiItems->has($lp->product_code)) {
                            $aItem = $apiItems->get($lp->product_code);
                            $aStatus = strtolower($aItem['status']) === 'available' ? 'available' : 'empty';
                            $latestModal = \App\Services\VipResellerService::getAccountPrice($aItem['price'] ?? $lp->price_modal);
                            
                            $margin = $lp->price_sell > $lp->price_modal ? ($lp->price_sell - $lp->price_modal) : ceil($latestModal * 0.05);
                            $newSell = $latestModal + $margin;
                            
                            if ($lp->price_modal != $latestModal || $lp->status !== $aStatus) {
                                $lp->update([
                                    'price_modal' => $latestModal,
                                    'price_sell' => ceil($newSell),
                                    'status' => $aStatus,
                                ]);
                            }
                        }
                    }
                }
                Cache::put($cacheKey, true, 900); // 15 minutes cache
            }
        } catch (\Throwable $e) {
            // Fallback ke $vipBalance
        }

        $isAppOrVoucher = in_array($game->category, ['Aplikasi Premium', 'Voucher', 'App & Entertainment']) 
            || str_contains(strtolower($game->category ?? ''), 'app') 
            || str_contains(strtolower($game->category ?? ''), 'aplikasi')
            || str_contains(strtolower($game->category ?? ''), 'streaming')
            || str_contains(strtolower($game->category ?? ''), 'voucher')
            || str_contains(strtolower($game->category ?? ''), 'transfer');

        $threshold = (float) \App\Models\Setting::get('vip_balance_threshold', 0);
        $hasBalanceThreshold = ($threshold > 0 && $vipBalance > 0);

        $products = $game->products()->select('id', 'price_modal', 'status', 'product_code', 'provider')->get();
        $stockMap = [];
        $queueMap = [];
        foreach ($products as $p) {
            $modal = (float) $p->price_modal;
            $isManual = ($p->provider === 'manual') 
                || ($game->category === 'manual') 
                || empty($p->product_code)
                || str_contains(strtolower($game->slug ?? ''), 'chatgpt') || str_contains(strtolower($game->name ?? ''), 'chatgpt')
                || str_contains(strtolower($game->slug ?? ''), 'youku') || str_contains(strtolower($game->name ?? ''), 'youku')
                || str_contains(strtolower($game->slug ?? ''), 'claude') || str_contains(strtolower($game->name ?? ''), 'claude');
            $isQueue = false;
            $stockCount = null;

            if ($isManual) {
                // Untuk produk manual (ChatGPT, Youku, dll): jika statusnya 'available', pembeli langsung bisa order!
                // Jika produk memiliki stok database yang diisi (misal Claude), cek ketersediaan stoknya.
                $hasStockPool = $p->stocks()->exists();
                if ($hasStockPool) {
                    $isOutOfStock = ($p->status !== 'available' || $p->availableStocks()->count() <= 0);
                } else {
                    $isOutOfStock = ($p->status !== 'available');
                }
                if (str_contains(strtolower($game->slug ?? ''), 'chatgpt') || str_contains(strtolower($game->name ?? ''), 'chatgpt')) {
                    $isQueue = true;
                }
            } else {
                // Status stok menggunakan data tersinkronisasi dari database (Super Cepat & Bebas Lag)
                $isOutOfStock = ($p->status !== 'available');
                if ($hasBalanceThreshold && $modal > $vipBalance) {
                    $isQueue = true;
                }
                // Cek juga apakah ada stok pool di database (untuk produk VIP Reseller dengan stok fisik)
                $hasStockPool = $p->stocks()->exists();
                if ($hasStockPool) {
                    $stockCount = $p->availableStocks()->count();
                }

                // Samakan dengan show(): Aplikasi Premium/Voucher tanpa stok pool lokal
                // dicek ke stok VIP (cache yang sama), supaya refresh berkala ini tidak
                // membatalkan tanda "Stok Habis" dari muatan awal halaman.
                if ($stockCount === null && $isAppOrVoucher && !empty($p->product_code)) {
                    try {
                        $vipStockInfo = \Illuminate\Support\Facades\Cache::remember('admin_vip_stock_' . $p->product_code, 10, function () use ($p) {
                            $res = app(\App\Services\VipResellerService::class)->checkServiceStock($p->product_code);
                            $parsed = \App\Services\VipResellerService::parseStockResponse($res);
                            if ($parsed !== null) {
                                return $parsed;
                            }
                            if ($p->status === 'available') {
                                return ['status' => 'available', 'stock' => null, 'label' => 'Tersedia'];
                            }
                            return ['status' => 'unknown', 'stock' => null, 'label' => '-'];
                        });
                        if (isset($vipStockInfo['stock']) && $vipStockInfo['stock'] !== null) {
                            $stockCount = (int) $vipStockInfo['stock'];
                        }
                        if (($vipStockInfo['status'] ?? null) === 'empty') {
                            $isOutOfStock = true;
                        }
                    } catch (\Throwable $e) {
                        // Refresh stok tidak boleh menggagalkan halaman.
                    }
                }
            }
            $stockMap[(string)$p->id] = $isOutOfStock;
            $stockCountMap[(string)$p->id] = $stockCount;
            $queueMap[(string)$p->id] = $isQueue;
        }

        return response()->json([
            'success' => true,
            'vip_balance' => $vipBalance,
            'stock_map' => $stockMap,
            'queue_map' => $queueMap,
            'stock_count_map' => $stockCountMap ?? [],
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function process(Request $request, $slug)
    {
        // Wajib Login untuk seluruh transaksi (QRIS maupun Saldo Akun)
        if (!auth()->check()) {
            return back()->with('error', 'Silakan masuk (login) ke akun ToTap Store Anda terlebih dahulu untuk melanjutkan pembayaran.');
        }

        $game = $this->findGameBySlug($slug);
        $gameSlug = strtolower($game->slug);
        $playerId = trim($request->player_id);
        $zoneId = trim($request->zone_id ?? '');

        $rules = [
            'product_id' => 'required|exists:game_products,id',
            'player_id' => 'required|string|max:255',
        ];

        $isZoneRequired = $game->requires_zone_id || str_contains($gameSlug, 'magic-chess') || str_contains($gameSlug, 'mobile-legend');
        if ($isZoneRequired) {
            $rules['zone_id'] = 'required|string|max:255';
        }

        $request->validate($rules);

        // 1. Validasi Valorant: HANYA Valorant yang boleh dan wajib menyertakan '#'
        if ($gameSlug === 'valorant') {
            if (!str_contains($playerId, '#')) {
                return back()->with('error', 'Format Riot ID salah! Wajib menyertakan tanda pagar (#), contoh: Jett#1234 atau Username#TAG');
            }
        } else {
            // Semua game selain Valorant dilarang memakai '#'
            if (str_contains($playerId, '#') || str_contains($zoneId, '#')) {
                return back()->with('error', 'Format ID salah! Karakter "#" hanya digunakan untuk Riot ID Valorant. Untuk game ' . $game->name . ', masukkan User ID angka yang benar.');
            }
        }

        // 2. Validasi Khusus Netflix (Hanya Android, iPhone, iPad)
        if (str_contains($gameSlug, 'netflix')) {
            if (!in_array($zoneId, ['Android', 'iPhone', 'iPad'])) {
                return back()->with('error', 'Tipe perangkat tidak valid! Hanya mendukung pilihan: Android, iPhone, atau iPad.');
            }
        }

        // 3. Validasi Angka untuk game dengan Zone ID (MLBB, Magic Chess, dll)
        $isNumericZone = str_contains($gameSlug, 'magic-chess') || str_contains($gameSlug, 'mobile-legend');
        if ($isNumericZone) {
            if (!preg_match('/^[0-9]+$/', $playerId)) {
                return back()->with('error', 'User ID ' . $game->name . ' harus berupa angka (contoh: 12345678), tanpa huruf atau simbol.');
            }
            if (!preg_match('/^[0-9]+$/', $zoneId)) {
                return back()->with('error', 'Zone ID ' . $game->name . ' harus berupa angka (contoh: 1234), tanpa huruf atau simbol.');
            }
        }
        
        $product = GameProduct::findOrFail($request->product_id);
        
        if ($product->status !== 'available') {
            return back()->with('error', 'Mohon maaf, nominal ' . $product->name . ' sedang kosong atau tidak tersedia dari provider.');
        }

        $threshold = (float) \App\Models\Setting::get('vip_balance_threshold', 0);
        $vipBalance = Cache::get('vip_reseller_balance') ?? (float)\App\Models\Setting::get('vip_reseller_balance', 0);
        
        // Cek apakah produk yang dibeli adalah Aplikasi Premium / Streaming / Voucher
        $isApp = in_array($game->category, ['Aplikasi Premium', 'App & Entertainment', 'streaming', 'Voucher']) 
            || str_contains(strtolower($game->category ?? ''), 'app') 
            || str_contains(strtolower($game->category ?? ''), 'aplikasi')
            || str_contains(strtolower($game->category ?? ''), 'streaming')
            || str_contains(strtolower($game->category ?? ''), 'voucher')
            || str_contains(strtolower($game->category ?? ''), 'transfer');

        $isManualProduct = ($product->provider === 'manual') 
            || ($game->category === 'manual') 
            || empty($product->product_code)
            || str_contains(strtolower($game->slug ?? ''), 'chatgpt') || str_contains(strtolower($game->name ?? ''), 'chatgpt')
            || str_contains(strtolower($game->slug ?? ''), 'youku') || str_contains(strtolower($game->name ?? ''), 'youku')
            || str_contains(strtolower($game->slug ?? ''), 'claude') || str_contains(strtolower($game->name ?? ''), 'claude');

        if ($isApp && !empty($product->product_code) && $product->provider === 'vip_reseller') {
            try {
                $vipApi = app(\App\Services\VipResellerService::class);
                $inStock = $vipApi->isProductInStock($product->product_code);
                if (!$inStock) {
                    $product->update(['status' => 'empty']);
                    Cache::put('vip_stock_prod_' . $product->product_code, false, 180);
                    return back()->with('error', 'Mohon maaf, stok akun/layanan ' . $product->name . ' dari provider pusat saat ini sedang habis.');
                }
            } catch (\Throwable $eStock) {}
        }

        // Buat ID Transaksi & Nomor Invoice Unik (Format Aplikasi Premium: INV/APKPRE/TTS/001/VIII/2026 | Game: INV/TOPUP/TTS/001/VIII/2026)
        $isTransferOrder = str_contains(strtolower($game->category ?? ''), 'transfer');
        $orderId = $isTransferOrder
            ? \App\Helpers\InvoiceHelper::generateTransferSaldoInvoice()
            : ($isApp 
                ? \App\Helpers\InvoiceHelper::generateAppPremiumInvoice() 
                : \App\Helpers\InvoiceHelper::generateTopUpInvoice());
            
        $paymentMethod = $request->payment_method === 'balance' ? 'balance' : ($request->payment_method === 'va' ? 'va' : 'qris');
        $user = auth()->user();

        // Program Reseller: tentukan reseller pemilik kode referral pesanan ini
        // (dari kolom kode di halaman produk, cookie, atau sesi link referral).
        $referrerId = \App\Helpers\ResellerHelper::resolveReferrerId(
            $user,
            $request->input('referral_code'),
            $request->cookie('ref_code'),
            $request->session()->get('ref_code')
        );
        $originalPrice = (float) $product->price_sell;

        // KATEGORI TRANSFER SALDO: nominal bebas dari pembeli + jasa per layanan
        // yang diatur admin (tetap per transaksi atau persen dari nominal).
        // Promo tidak berlaku untuk kategori ini.
        $isTransferSaldo = str_contains(strtolower($game->category ?? ''), 'transfer');
        $transferNominal = null;
        $transferFeeAmount = null;

        try {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('transactions', 'transfer_nominal')) {
                \Illuminate\Support\Facades\Schema::table('transactions', function ($table) {
                    $table->unsignedBigInteger('transfer_nominal')->nullable();
                    $table->unsignedBigInteger('transfer_fee')->nullable();
                });
            }
        } catch (\Throwable $e) {}

        if ($isTransferSaldo) {
            $transferMaxAmount = (int) ($game->transfer_max_amount ?? 0);
            if ($transferMaxAmount <= 0) {
                $transferMaxAmount = 1000000;
            }
            $transferMinAmount = (int) ($game->transfer_min_amount ?? 0);
            if ($transferMinAmount <= 0) {
                $transferMinAmount = 10000;
            }
            $transferNominal = (int) $request->input('custom_amount', 0);
            if ($transferNominal < $transferMinAmount || $transferNominal > $transferMaxAmount) {
                return back()->with('error', 'Nominal transfer minimal Rp' . number_format($transferMinAmount, 0, ',', '.') . ' dan maksimal Rp' . number_format($transferMaxAmount, 0, ',', '.') . ' per transaksi.');
            }
            $feeType = $game->transfer_fee_type ?? 'flat';
            $feeValue = (float) ($game->transfer_fee_value ?? 0);
            $transferFeeAmount = $feeType === 'percent'
                ? (int) ceil($transferNominal * $feeValue / 100)
                : (int) $feeValue;

            $originalPrice = (float) ($transferNominal + $transferFeeAmount);
            $discountInfo = ['final_amount' => $originalPrice, 'discount_amount' => 0, 'promo_title' => null];
            $finalAmount = (float) $discountInfo['final_amount'];
            $discountAmount = 0.0;
            $promoTitle = null;
        } else {
            // HITUNG DISKON PROMO (PENGGUNA BARU / HARI SPESIAL SESUAI PILIHAN PELANGGAN, KATEGORI & PROTEKSI MIN. PROFIT)
            \App\Helpers\PromoHelper::ensureSchema();
            $selectedPromoType = $request->input('selected_promo');
            $discountInfo = \App\Helpers\PromoHelper::calculateDiscount($user, $originalPrice, $game, (float)$product->price_modal, $selectedPromoType);
            $finalAmount = (float) $discountInfo['final_amount'];
            $discountAmount = (float) $discountInfo['discount_amount'];
            $promoTitle = $discountInfo['promo_title'];
        }
        
        // JIKA MEMILIH PEMBAYARAN MENGGUNAKAN SALDO AKUN
        if ($paymentMethod === 'balance') {
            if (!auth()->check()) {
                return back()->with('error', 'Silakan login terlebih dahulu untuk menggunakan pembayaran Saldo Akun.');
            }
            if ((float)$user->balance < $finalAmount) {
                return back()->with('error', 'Saldo Akun Anda (Rp' . number_format($user->balance, 0, ',', '.') . ') tidak mencukupi untuk pembayaran ini (Total Tagihan: Rp' . number_format($finalAmount, 0, ',', '.') . ').');
            }

            // 1. Potong Saldo User sebesar tagihan setelah diskon
            $user->decrement('balance', $finalAmount);

            // 2. Simpan Transaksi Berstatus Processing
            $transaction = \App\Models\Transaction::create([
                'id' => $orderId,
                'user_id' => $user->id,
                'game_id' => $game->id,
                'game_product_id' => $product->id,
                'target_field_1' => $playerId,
                'target_field_2' => $isZoneRequired ? $zoneId : null,
                'transfer_nominal' => $transferNominal,
                'transfer_fee' => $transferFeeAmount,
                'amount' => $finalAmount,
                'discount_amount' => $discountAmount,
                'original_amount' => $originalPrice,
                'promo_title' => $promoTitle,
                'payment_method' => 'balance',
                'referral_referrer_id' => $referrerId,
                'status' => 'processing',
                'snap_token' => json_encode(['type' => 'balance', 'gateway' => 'wallet', 'amount' => (int) $finalAmount]),
            ]);

            // 3. Coba kirim otomatis ke Provider (VIP Reseller) jika provider adalah vip_reseller
            if ($product->provider === 'vip_reseller') {
                try {
                    $vipService = app(\App\Services\VipResellerService::class);
                if (method_exists($vipService, 'order')) {
                    $orderRes = $vipService->order(
                        $product->product_code,
                        $playerId,
                        $isZoneRequired ? $zoneId : '',
                        $transaction->id
                    );
                } else {
                    $orderRes = $vipService->createOrder(
                        $product->product_code,
                        $playerId,
                        $isZoneRequired ? $zoneId : ''
                    );
                }

                if (isset($orderRes['result']) && $orderRes['result'] === true) {
                    $provStatus = strtolower($orderRes['data']['status'] ?? 'processing');
                    $finalStatus = ($provStatus === 'success') ? 'success' : 'processing';
                    $trxId = $orderRes['data']['trxid'] ?? ($orderRes['data']['id'] ?? null);
                    $sn = \App\Services\VipResellerService::extractSnFromData($orderRes['data'] ?? []);

                    $transaction->update([
                        'status' => $finalStatus,
                        'provider_trx_id' => $trxId,
                        'provider_sn' => $sn,
                    ]);

                    \App\Services\NotificationService::sendAdminPaymentReceivedNotification($transaction->fresh(), 'transaction');

                    if ($finalStatus === 'success') {
                        return redirect()->route('topup.checkout.show', $transaction->id)->with('success', 'Pembayaran via Saldo Akun berhasil! Diamond/Item langsung masuk ke akun Anda.');
                    } else {
                        return redirect()->route('topup.checkout.show', $transaction->id)->with('info', 'Pembayaran via Saldo Akun berhasil! Pesanan sedang dalam antrean proses server provider.');
                    }
                } else {
                    $errMsg = $orderRes['message'] ?? 'Provider gagal memproses pesanan.';
                    $isSaldoIssue = str_contains(strtolower($errMsg), 'saldo') || str_contains(strtolower($errMsg), 'balance');
                    
                    if ($isSaldoIssue) {
                        // Masukkan ke antrean otomatis 1x24 jam (baik Game maupun Aplikasi Premium)
                        $transaction->update([
                            'status' => 'processing',
                            'provider_sn' => 'MENUNGGU SALDO ADMIN',
                        ]);
                        \App\Services\NotificationService::sendAdminPaymentReceivedNotification($transaction->fresh(), 'transaction');
                        return redirect()->route('topup.checkout.show', $transaction->id)->with('info', 'Pembayaran via Saldo Akun berhasil diterima! Pesanan Anda telah masuk antrean otomatis dan akan diproses segera.');
                    }

                    // JIKA PROVIDER GAGAL/MENOLAK KARENA ALASAN LAIN: OTOMATIS REFUND DANA KE SALDO AKUN USER!
                    $user->increment('balance', $finalAmount);
                    $transaction->update([
                        'status' => 'refunded',
                    ]);
                    return redirect()->route('topup.checkout.show', $transaction->id)->with('warning', 'Pesanan gagal diproses: ' . $errMsg . '. Dana sebesar Rp' . number_format($finalAmount, 0, ',', '.') . ' telah OTOMATIS dikembalikan ke Saldo Akun Anda.');
                }
            } catch (\Exception $e) {
                return redirect()->route('topup.checkout.show', $transaction->id)->with('info', 'Pembayaran via Saldo Akun berhasil diterima! Pesanan Anda sedang diproses.');
            }
        } else {
            $fulfilled = \App\Models\GameProductStock::fulfillManualStock($transaction);
            \App\Services\NotificationService::sendAdminPaymentReceivedNotification($transaction->fresh(), 'transaction');
            if ($fulfilled) {
                return redirect()->route('topup.checkout.show', $transaction->id)->with('success', 'Pembayaran via Saldo Akun berhasil! Akses Claude Code / item Anda langsung aktif.');
            }
            return redirect()->route('topup.checkout.show', $transaction->id)->with('success', 'Pembayaran via Saldo Akun berhasil! Pesanan Anda sedang dipersiapkan oleh Admin.');
        }
        }

        // JIKA PEMBAYARAN TRANSFER BANK (VIRTUAL ACCOUNT) VIA FINTAR
        if ($paymentMethod === 'va') {
            // Biaya VA Fintar dibebankan ke pembeli (gross up), sehingga dana
            // bersih yang diterima tetap persis $finalAmount.
            $vaBankCode = (string) $request->input('va_bank', '');
            if (!isset(\App\Services\FintarService::VA_BANKS[$vaBankCode])) {
                return back()->with('error', 'Silakan pilih bank untuk pembayaran Virtual Account terlebih dahulu.');
            }

            $vaFeeCalc = \App\Helpers\VaFeeHelper::grossUp((int) $finalAmount);
            $vaFee = $vaFeeCalc['fee'];
            $vaTotalAmount = $vaFeeCalc['total'];

            // Batas resmi VA Fintar: total Rp10.000 sampai Rp10.000.000.
            if ($vaTotalAmount < 10000 || $vaTotalAmount > 10000000) {
                return back()->with('error', 'Pembayaran Virtual Account hanya tersedia untuk total Rp10.000 sampai Rp10.000.000. Silakan gunakan QRIS untuk nominal ini.');
            }

            $custName = auth()->check() ? auth()->user()->name : ($playerId ?: 'Pelanggan ToTap');
            $custEmail = auth()->check() ? auth()->user()->email : (filter_var($playerId, FILTER_VALIDATE_EMAIL) ? $playerId : 'customer@totapstore.com');
            $productTitle = ($game->name ?? 'Game') . ' - ' . ($product->name ?? 'Top Up');

            $fintar = app(\App\Services\FintarService::class);
            $fintarRes = $fintar->createVaTransaction([
                'external_id'    => $orderId,
                'amount'         => $vaTotalAmount,
                'product_name'   => $productTitle,
                'customer_name'  => $custName,
                'customer_email' => $custEmail,
                'bank_code'      => $vaBankCode,
                'return_url'     => 'https://totapstore.com/topup/checkout/' . $orderId,
            ]);

            if (empty($fintarRes['success']) || empty($fintarRes['va_code'])) {
                \Illuminate\Support\Facades\Log::error('Fintar VA creation failed, transaction aborted: ' . ($fintarRes['message'] ?? ''));
                return back()->with('error', 'Pembayaran Virtual Account sedang bermasalah. Silakan coba lagi beberapa saat lagi atau gunakan QRIS. Jika masih gagal, hubungi Admin ToTap Store.');
            }

            $transaction = \App\Models\Transaction::create([
                'id' => $orderId,
                'user_id' => auth()->id(),
                'game_id' => $game->id,
                'game_product_id' => $product->id,
                'target_field_1' => $playerId,
                'target_field_2' => $isZoneRequired ? $zoneId : null,
                'transfer_nominal' => $transferNominal,
                'transfer_fee' => $transferFeeAmount,
                'amount' => $vaTotalAmount,
                'discount_amount' => $discountAmount,
                'original_amount' => $originalPrice,
                'promo_title' => $promoTitle,
                'payment_method' => 'va',
                'referral_referrer_id' => $referrerId,
                'status' => 'pending',
                'snap_token' => json_encode([
                    'type'           => 'virtual_account',
                    'gateway'        => 'fintar',
                    'fintar_id'      => $fintarRes['id'] ?? null,
                    'method'         => 'va',
                    'va_bank'        => $vaBankCode,
                    'va_bank_name'   => $fintarRes['va_bank_name'] ?? \App\Services\FintarService::VA_BANKS[$vaBankCode],
                    'va_code'        => $fintarRes['va_code'],
                    'va_instructions' => $fintarRes['instructions'] ?? null,
                    'base_amount'    => (int) $finalAmount,
                    'va_fee'         => (int) $vaFee,
                    'unique_code'    => 0,
                    'amount'         => (int) $vaTotalAmount,
                    'expires_at'     => $fintarRes['expires_at'] ?? ($fintarRes['raw']['expires_at'] ?? null),
                    'checkout_url'   => $fintarRes['checkout_url'] ?? null,
                ]),
            ]);

            return redirect()->route('topup.checkout.show', $transaction->id);
        }

        // JIKA PEMBAYARAN QRIS VIA FINTAR PAYMENT GATEWAY
        // Biaya QRIS Fintar dibebankan ke pembeli (gross up), sehingga dana
        // bersih yang diterima tetap persis $finalAmount.
        $qrisFeeCalc = \App\Helpers\QrisFeeHelper::grossUp((int) $finalAmount);
        $qrisFee = $qrisFeeCalc['fee'];
        $totalPayAmount = $qrisFeeCalc['total'];

        $custName = auth()->check() ? auth()->user()->name : ($playerId ?: 'Pelanggan ToTap');
        $custEmail = auth()->check() ? auth()->user()->email : (filter_var($playerId, FILTER_VALIDATE_EMAIL) ? $playerId : 'customer@totapstore.com');
        $productTitle = ($game->name ?? 'Game') . ' - ' . ($product->name ?? 'Top Up');

        $fintar = app(\App\Services\FintarService::class);
        $fintarRes = $fintar->createTransaction([
            'external_id'    => $orderId,
            'amount'         => $totalPayAmount,
            'product_name'   => $productTitle,
            'customer_name'  => $custName,
            'customer_email' => $custEmail,
            'return_url'     => 'https://totapstore.com/topup/checkout/' . $orderId,
        ]);

        if (!empty($fintarRes['success'])) {
            $snapData = json_encode([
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
            ]);
        } else {
            // Fintar adalah satu-satunya gateway QRIS. Jika Fintar gagal,
            // jangan fallback ke QRIS statis lain: batalkan pembuatan
            // transaksi dan minta pelanggan mencoba lagi.
            \Illuminate\Support\Facades\Log::error('Fintar transaction creation failed, transaction aborted: ' . ($fintarRes['message'] ?? ''));
            return back()->with('error', 'Pembayaran QRIS sedang bermasalah. Silakan coba lagi beberapa saat lagi. Jika masih gagal, hubungi Admin ToTap Store.');
        }

        $transaction = \App\Models\Transaction::create([
            'id' => $orderId,
            'user_id' => auth()->id(),
            'game_id' => $game->id,
            'game_product_id' => $product->id,
            'target_field_1' => $playerId,
            'target_field_2' => $isZoneRequired ? $zoneId : null,
            'transfer_nominal' => $transferNominal,
            'transfer_fee' => $transferFeeAmount,
            'amount' => $totalPayAmount,
            'discount_amount' => $discountAmount,
            'original_amount' => $originalPrice,
            'promo_title' => $promoTitle,
            'payment_method' => 'qris',
            'referral_referrer_id' => $referrerId,
            'status' => 'pending',
            'snap_token' => $snapData,
        ]);

        return redirect()->route('topup.checkout.show', $transaction->id);
    }

    public function checkNickname(Request $request, $slug)
    {
        try {
            $game = $this->findGameBySlug($slug);
            $api = app(\App\Services\VipResellerService::class);
            
            $target1 = trim($request->player_id);
            $target2 = trim($request->zone_id ?? '');
            $gameSlug = strtolower($game->slug);

            $isAppOrVoucher = in_array($game->category, ['Aplikasi Premium', 'Voucher', 'App & Entertainment']) 
                || str_contains(strtolower($game->category ?? ''), 'app') 
                || str_contains(strtolower($game->category ?? ''), 'aplikasi')
                || str_contains(strtolower($game->category ?? ''), 'streaming')
                || str_contains(strtolower($game->category ?? ''), 'voucher')
                || str_contains(strtolower($game->category ?? ''), 'transfer')
                || str_contains($gameSlug, 'capcut')
                || str_contains($gameSlug, 'canva')
                || str_contains($gameSlug, 'canvaa')
                || str_contains($gameSlug, 'netflix')
                || str_contains($gameSlug, 'chatgpt')
                || str_contains($gameSlug, 'claude')
                || str_contains($gameSlug, 'spotify')
                || str_contains($gameSlug, 'youtube');

            $product = GameProduct::find($request->product_id);
            $originalPrice = $product ? (float)$product->price_sell : 0;
            $selectedPromoType = $request->input('selected_promo');
            $discountInfo = \App\Helpers\PromoHelper::calculateDiscount(auth()->user(), $originalPrice, $game, (float)($product ? $product->price_modal : 0), $selectedPromoType);

            // 0. KHUSUS APLIKASI PREMIUM & STREAMING:
            // Tidak perlu cek nickname / API provider sama sekali! Langsung tampilkan modal konfirmasi
            if ($isAppOrVoucher) {
                $qrisFeeCalc = \App\Helpers\QrisFeeHelper::grossUp((int) $discountInfo['final_amount']);
                $discountInfo['service_fee'] = $qrisFeeCalc['fee'];
                $discountInfo['total_with_fee'] = $qrisFeeCalc['total'];

                return response()->json([
                    'result' => true,
                    'is_checked' => false,
                    'nickname' => $target1 . ($target2 ? ' (' . $target2 . ')' : ''),
                    'discount_info' => $discountInfo,
                ]);
            }

            $qrisFeeCalc = \App\Helpers\QrisFeeHelper::grossUp((int) $discountInfo['final_amount']);
            $discountInfo['service_fee'] = $qrisFeeCalc['fee'];
            $discountInfo['total_with_fee'] = $qrisFeeCalc['total'];

            // 1. VALIDASI KHUSUS VALORANT: HANYA Valorant yang boleh dan wajib memakai tanda '#' (Riot ID: Username#TAG)
            if ($gameSlug === 'valorant') {
                if (!str_contains($target1, '#')) {
                    return response()->json([
                        'result' => false,
                        'message' => 'Format Riot ID salah! Wajib menyertakan tanda pagar (#), contoh: Jett#1234 atau Username#TAG',
                    ]);
                }
                $parts = explode('#', $target1, 2);
                $uName = trim($parts[0]);
                $tag = trim($parts[1]);
                if (strlen($uName) < 2 || strlen($tag) < 2) {
                    return response()->json([
                        'result' => false,
                        'message' => 'Riot ID dan Tagline tidak boleh kosong! Contoh: Jett#1234',
                    ]);
                }

                return response()->json([
                    'result' => true,
                    'is_checked' => true,
                    'nickname' => $uName . '#' . $tag,
                    'discount_info' => $discountInfo,
                ]);
            }

            // 2. UNTUK SEMUA GAME SELAIN VALORANT: DILARANG MENGGUNAKAN SIMBOL '#'!
            if (str_contains($target1, '#') || str_contains($target2, '#')) {
                return response()->json([
                    'result' => false,
                    'message' => 'Format ID salah! Karakter "#" hanya untuk Riot ID Valorant. Untuk game ' . $game->name . ', masukkan User ID angka yang benar.',
                ]);
            }

            // 3. VALIDASI KHUSUS NETFLIX (Hanya Android, iPhone, iPad)
            if (str_contains($gameSlug, 'netflix')) {
                if (!in_array($target2, ['Android', 'iPhone', 'iPad'])) {
                    return response()->json([
                        'result' => false,
                        'message' => 'Tipe perangkat tidak valid! Hanya mendukung pilihan: Android, iPhone, atau iPad.',
                    ]);
                }
                return response()->json([
                    'result' => true,
                    'is_checked' => false,
                    'nickname' => $target1 . ' (' . $target2 . ')',
                    'discount_info' => $discountInfo,
                ]);
            }

            // 4. VALIDASI NUMERIK UNTUK GAME BERBASIS ANGKA & ZONE ID (MLBB, Magic Chess, dll)
            $isNumericGame = str_contains($gameSlug, 'magic-chess') || str_contains($gameSlug, 'mobile-legend');
            if ($isNumericGame) {
                if (!preg_match('/^[0-9]+$/', $target1)) {
                    return response()->json([
                        'result' => false,
                        'message' => 'User ID ' . $game->name . ' harus berupa angka (contoh: 12345678), tanpa simbol atau huruf.',
                    ]);
                }
                if (!preg_match('/^[0-9]+$/', $target2)) {
                    return response()->json([
                        'result' => false,
                        'message' => 'Zone ID ' . $game->name . ' harus berupa angka (contoh: 1234).',
                    ]);
                }
            }

            // 4. VALIDASI KHUSUS ROBLOX: Cek ke API Resmi Roblox
            if ($gameSlug === 'roblox') {
                try {
                    $robloxRes = \Illuminate\Support\Facades\Http::timeout(6)->post('https://users.roblox.com/v1/usernames/users', [
                        'usernames' => [$target1],
                        'excludeBannedUsers' => false
                    ]);
                    $rJson = $robloxRes->json();
                    if (!empty($rJson['data']) && isset($rJson['data'][0]['name'])) {
                        $robloxUser = $rJson['data'][0];
                        $rNick = $robloxUser['name'] . ' (ID: ' . $robloxUser['id'] . ')';
                        if (isset($robloxUser['displayName']) && $robloxUser['displayName'] !== $robloxUser['name']) {
                            $rNick .= ' - ' . $robloxUser['displayName'];
                        }
                        return response()->json([
                            'result' => true,
                            'is_checked' => true,
                            'nickname' => $rNick,
                            'discount_info' => $discountInfo,
                        ]);
                    } else {
                        return response()->json([
                            'result' => false,
                            'message' => 'Username Roblox "' . $target1 . '" tidak ditemukan di server Roblox. Pastikan penulisan username benar!',
                        ]);
                    }
                } catch (\Exception $exRoblox) {
                    return response()->json([
                        'result' => false,
                        'message' => 'Gagal memverifikasi Username Roblox. Pastikan username sudah terdaftar.',
                    ]);
                }
            }

            // 5. CEK NICKNAME KE VIP RESELLER API (Khusus Game yang didukung server VIP Reseller: MLBB & Free Fire)
            $gameCode = match($gameSlug) {
                'mobile-legend', 'mobile-legends' => 'mobile-legends',
                'free-fire', 'freefire' => 'free-fire',
                default => null,
            };

            if (!$gameCode) {
                // Game non-API nickname (Magic Chess: Go Go, Roblox, PUBG, Genshin, dll):
                // Format sudah tervalidasi dengan ketat, izinkan pembeli lanjut konfirmasi data
                return response()->json([
                    'result' => true,
                    'is_checked' => false,
                    'nickname' => $target1 . ($target2 ? ' (' . $target2 . ')' : ''),
                    'discount_info' => $discountInfo,
                ]);
            }

            $res = $api->checkNickname($gameCode, $target1, $target2);

            if (isset($res['result']) && $res['result'] === true && !empty($res['data'])) {
                return response()->json([
                    'result' => true,
                    'is_checked' => true,
                    'nickname' => $res['data'],
                    'discount_info' => $discountInfo,
                ]);
            }

            $errMsg = $res['message'] ?? '';
            $lowMsg = strtolower($errMsg);

            // Blokir HANYA bila provider secara jelas menyatakan ID tidak ditemukan.
            // Semua kegagalan lain (provider sibuk, timeout, pesan tidak dikenal, pesan
            // kosong) TIDAK boleh memblokir pembeli: checkout tetap lanjut dengan ID
            // yang diinputkan, tanpa nickname terverifikasi.
            $looksNotFound = str_contains($lowMsg, 'not found')
                || str_contains($lowMsg, 'tidak ditemukan')
                || str_contains($lowMsg, 'not registered')
                || str_contains($lowMsg, 'belum terdaftar')
                || str_contains($lowMsg, 'invalid user')
                || str_contains($lowMsg, 'user id salah');

            if ($looksNotFound) {
                return response()->json([
                    'result' => false,
                    'message' => $errMsg ?: ('User ID ' . $target1 . ($target2 ? ' (' . $target2 . ')' : '') . ' tidak ditemukan di game ' . $game->name . '. Silakan periksa kembali.'),
                ]);
            }

            \Illuminate\Support\Facades\Log::info('checkNickname bypass (provider tidak memberi kepastian): ' . ($errMsg ?: '(pesan kosong)'));
            return response()->json([
                'result' => true,
                'is_checked' => false,
                'nickname' => $target1 . ($target2 ? ' (' . $target2 . ')' : ''),
                'discount_info' => $discountInfo,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'result' => false,
                'message' => 'Terjadi kesalahan saat memeriksa User ID. Silakan periksa kembali format ID Anda.',
            ]);
        }
    }
}