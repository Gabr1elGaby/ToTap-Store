<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameProduct;
use App\Services\VipResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GameProductController extends Controller
{
    public function index(Game $game)
    {
        $products = $game->products()
            ->where(function($q) {
                $q->where('price_modal', '>', 0)
                  ->orWhere('provider', '!=', 'vip_reseller');
            })
            ->where('name', 'not like', '%first top%')
            ->where('name', 'not like', '%first-top%')
            ->where('name', 'not like', '%first topup%')
            ->where('name', 'not like', '%skin%')
            ->where('product_code', 'not like', '%skin%')
            ->orderByRaw("CASE WHEN status = 'available' THEN 0 ELSE 1 END")
            ->orderBy('price_modal')
            ->get();
            
        $vipService = app(VipResellerService::class);

        // Ambil daftar layanan VIP game ini SEKALI saja (disimpan 5 menit),
        // mengikuti pola cronSyncAll, agar lencana stok tidak lagi dicek
        // satu per satu ke API untuk setiap produk. Kata kunci filter sama
        // dengan yang dipakai cronSyncAll.
        $vipFilterMap = [
            'mobile-legend' => 'Mobile Legends',
            'mobile-legends' => 'Mobile Legends',
            'valorant' => 'Valorant',
            'free-fire' => 'Free Fire',
            'freefire' => 'Free Fire',
            'roblox' => 'Roblox',
            'pubg' => 'PUBG',
            'pubg-mobile' => 'PUBG',
            'marvel-rivals' => 'Marvel Rivals',
        ];
        $vipKeyword = $vipFilterMap[$game->slug] ?? $game->name;
        $needsVipMap = $products->contains(function ($p) {
            return $p->provider !== 'manual' && !empty($p->product_code);
        });
        $vipServiceMap = !$needsVipMap ? null : \Illuminate\Support\Facades\Cache::remember('admin_vip_services_' . md5($vipKeyword), 300, function () use ($vipService, $vipKeyword) {
            try {
                $res = $vipService->getGameProducts($vipKeyword);
                if (isset($res['result']) && $res['result'] === true && !empty($res['data']) && is_array($res['data'])) {
                    $map = [];
                    foreach ($res['data'] as $item) {
                        if (!empty($item['code'])) {
                            $map[$item['code']] = $item;
                        }
                    }
                    return $map;
                }
            } catch (\Throwable $e) {
            }
            return null;
        });

        foreach ($products as $prod) {
            if ($prod->provider === 'manual') {
                $avail = $prod->availableStocks()->count();
                $totalStock = $prod->stocks()->count();
                $prod->stocks_count = $avail;
                $prod->total_stocks_count = $totalStock;
                $prod->stock_info = [
                    'status' => $avail > 0 ? 'available' : ($totalStock > 0 ? 'empty' : ($prod->status === 'available' ? 'available' : 'empty')),
                    'stock' => $avail,
                    'label' => $totalStock > 0 ? "{$avail}/{$totalStock} Pcs" : ($prod->status === 'available' ? 'Tersedia' : '0 Pcs (Habis)'),
                ];
                continue;
            }

            if (!empty($prod->product_code) && is_array($vipServiceMap) && array_key_exists($prod->product_code, $vipServiceMap)) {
                // Status dibaca dari daftar yang diambil sekali di atas:
                // available berarti tersedia, selain itu habis, sama
                // seperti pemetaan pada cronSyncAll. Untuk yang tersedia,
                // jumlah stok aslinya ditampilkan: diambil dari field stok
                // pada daftar bila VIP menyediakannya, bila tidak dicek
                // per produk dan hasilnya disimpan 5 menit agar halaman
                // tidak lambat setiap dibuka.
                $vipItem = $vipServiceMap[$prod->product_code];
                if (strtolower((string) ($vipItem['status'] ?? '')) !== 'available') {
                    $prod->stock_info = ['status' => 'empty', 'stock' => 0, 'label' => '0 Pcs (Habis)'];
                } else {
                    $vipQty = null;
                    foreach (['stock', 'stok', 'qty', 'sisa_stok', 'available_stock', 'ready_stock', 'total_stock'] as $qtyKey) {
                        if (isset($vipItem[$qtyKey]) && is_numeric($vipItem[$qtyKey])) {
                            $vipQty = (int) $vipItem[$qtyKey];
                            break;
                        }
                    }

                    if ($vipQty !== null) {
                        $prod->stock_info = $vipQty > 0
                            ? ['status' => 'available', 'stock' => $vipQty, 'label' => number_format($vipQty, 0, ',', '.') . ' Pcs']
                            : ['status' => 'empty', 'stock' => 0, 'label' => '0 Pcs (Habis)'];
                    } else {
                        $stockCacheKey = 'admin_vip_stock_' . $prod->product_code;
                        $prod->stock_info = \Illuminate\Support\Facades\Cache::remember($stockCacheKey, 300, function () use ($vipService, $prod) {
                            $res = $vipService->checkServiceStock($prod->product_code);
                            $parsed = \App\Services\VipResellerService::parseStockResponse($res);
                            if ($parsed !== null) {
                                return $parsed;
                            }

                            return ['status' => 'available', 'stock' => null, 'label' => 'Tersedia'];
                        });
                    }
                }
            } elseif (!empty($prod->product_code)) {
                $stockCacheKey = 'admin_vip_stock_' . $prod->product_code;
                $prod->stock_info = \Illuminate\Support\Facades\Cache::remember($stockCacheKey, 300, function () use ($vipService, $prod) {
                    $res = $vipService->checkServiceStock($prod->product_code);
                    $parsed = \App\Services\VipResellerService::parseStockResponse($res);
                    if ($parsed !== null) {
                        return $parsed;
                    }

                    if ($prod->status === 'available') {
                        return ['status' => 'available', 'stock' => null, 'label' => 'Tersedia'];
                    }

                    return ['status' => 'unknown', 'stock' => null, 'label' => '-'];
                });
            } else {
                $prod->stock_info = $prod->status === 'available' ? ['status' => 'available', 'stock' => null, 'label' => 'Tersedia'] : ['status' => 'unknown', 'stock' => null, 'label' => '-'];
            }
        }

        return view('admin.games.products.index', compact('game', 'products'));
    }

    public function store(Request $request, Game $game)
    {
        // Sanitize price inputs if formatted with dots/commas
        $input = $request->all();
        if (isset($input['price_modal'])) {
            $input['price_modal'] = str_replace(',', '.', str_replace('.', '', (string)$input['price_modal']));
        }
        if (isset($input['price_sell'])) {
            $input['price_sell'] = str_replace(',', '.', str_replace('.', '', (string)$input['price_sell']));
        }
        if (isset($input['price_normal']) && $input['price_normal'] !== '') {
            $input['price_normal'] = str_replace(',', '.', str_replace('.', '', (string)$input['price_normal']));
        }
        $request->merge($input);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'product_code' => 'nullable|string|max:100',
            'price_modal' => 'required|numeric|min:0',
            'price_sell' => 'required|numeric|min:0',
            'price_normal' => 'nullable|numeric|min:0',
            'is_promo' => 'nullable',
            'status' => 'required|string|in:available,empty',
        ]);

        $code = !empty($validated['product_code'])
            ? Str::upper(Str::slug($validated['product_code'], '_'))
            : Str::upper(Str::slug($game->slug . '-' . $validated['name'], '_'));

        $existing = GameProduct::where('product_code', $code)->first();
        if ($existing) {
            $code = $code . '_' . rand(100, 999);
        }

        $product = $game->products()->create([
            'product_code' => $code,
            'name' => $validated['name'],
            'price_modal' => (float)$validated['price_modal'],
            'price_sell' => (float)$validated['price_sell'],
            'price_normal' => !empty($validated['price_normal']) ? (float)$validated['price_normal'] : null,
            'is_promo' => $request->has('is_promo') && $request->is_promo == '1' ? 1 : 0,
            'status' => $validated['status'],
            'provider' => 'manual',
        ]);

        $stocksAdded = 0;
        if ($request->filled('stocks_input')) {
            $items = \App\Models\GameProductStock::parseStockItems($request->input('stocks_input'));
            foreach ($items as $item) {
                $product->stocks()->create([
                    'content' => $item,
                    'status' => 'available',
                ]);
                $stocksAdded++;
            }
        }

        $msg = "Produk nominal '{$product->name}' berhasil ditambahkan";
        if ($stocksAdded > 0) {
            $msg .= " beserta {$stocksAdded} stok siap pakai!";
        } else {
            $msg .= " secara manual!";
        }

        return redirect()->route('admin.games.products.index', $game)->with('success', $msg);
    }

    public function storeStock(Request $request, Game $game, GameProduct $product)
    {
        $request->validate([
            'stocks_input' => 'required|string',
        ]);

        $items = \App\Models\GameProductStock::parseStockItems($request->input('stocks_input'));
        $count = 0;
        foreach ($items as $item) {
            $product->stocks()->create([
                'content' => $item,
                'status' => 'available',
            ]);
            $count++;
        }

        if ($count > 0 && $product->status === 'empty') {
            $product->update(['status' => 'available']);
        }

        return back()->with('success', "Berhasil menambahkan {$count} stok baru untuk '{$product->name}'!");
    }

    public function destroyStock(Game $game, GameProduct $product, \App\Models\GameProductStock $stock)
    {
        $stock->delete();
        return back()->with('success', 'Data stok berhasil dihapus.');
    }

    public function getStocks(Game $game, GameProduct $product)
    {
        $stocks = $product->stocks()->latest()->get()->map(function($s) {
            return [
                'id' => $s->id,
                'content_preview' => \Illuminate\Support\Str::limit($s->content, 80),
                'status' => $s->status,
                'transaction_id' => $s->transaction_id,
                'created_at' => $s->created_at->format('d/m/Y H:i'),
                'used_at' => $s->used_at ? $s->used_at->format('d/m/Y H:i') : null,
            ];
        });

        return response()->json([
            'product_name' => $product->name,
            'stocks' => $stocks,
            'available_count' => $product->availableStocks()->count(),
            'total_count' => $product->stocks()->count(),
        ]);
    }

    public function edit(Game $game, GameProduct $product)
    {
        return view('admin.games.products.edit', compact('game', 'product'));
    }

    public function update(Request $request, Game $game, GameProduct $product)
    {
        // Sanitize price inputs if formatted with dots/commas
        $input = $request->all();
        if (isset($input['price_modal'])) {
            $input['price_modal'] = str_replace(',', '.', str_replace('.', '', (string)$input['price_modal']));
        }
        if (isset($input['price_sell'])) {
            $input['price_sell'] = str_replace(',', '.', str_replace('.', '', (string)$input['price_sell']));
        }
        if (isset($input['price_normal']) && $input['price_normal'] !== '') {
            $input['price_normal'] = str_replace(',', '.', str_replace('.', '', (string)$input['price_normal']));
        }
        $request->merge($input);

        $validated = $request->validate([
            'price_modal' => 'nullable|numeric|min:0',
            'price_sell' => 'required|numeric|min:0',
            'price_normal' => 'nullable|numeric|min:0',
            'is_promo' => 'nullable',
            'status' => 'required|string|in:available,empty,error',
            'name' => 'nullable|string'
        ]);

        $updateData = [
            'price_sell' => (float)$validated['price_sell'],
            'price_normal' => !empty($validated['price_normal']) ? (float)$validated['price_normal'] : null,
            'is_promo' => $request->has('is_promo') && $request->is_promo == '1' ? 1 : 0,
            'status' => $validated['status'],
        ];

        if (isset($validated['price_modal'])) {
            $updateData['price_modal'] = (float)$validated['price_modal'];
        }

        if (!empty($validated['name'])) {
            $updateData['name'] = $validated['name'];
        }

        $product->update($updateData);

        return redirect()->route('admin.games.products.index', $game)->with('success', "Status/Harga produk '{$product->name}' berhasil diperbarui.");
    }

    public function destroy(Game $game, GameProduct $product)
    {
        try {
            $product->delete();
            return back()->with('success', 'Produk berhasil dihapus.');
        } catch (\Throwable $e) {
            $product->update(['status' => 'empty']);
            return back()->with('success', 'Produk memiliki riwayat transaksi sehingga tidak dihapus permanen, namun statusnya telah diubah menjadi Kosong/Nonaktif.');
        }
    }

    public function cleanupNonIdr(Game $game)
    {
        $deleted = 0;
        $all = $game->products()->get();
        foreach ($all as $p) {
            $name = $p->name;
            $code = $p->product_code;
            if (preg_match('/\b(php|myr|inr|thb|sgd|usd|eur|brl|vnd|twd|sar|hkd|brazil|malaysia|philippines|thailand|singapore|vietnam|taiwan)\b/i', $name)
                || preg_match('/(?:^|[-_])(php|myr|inr|thb|sgd|usd|eur|brl|vnd|twd|sar|hkd)(?:$|[-_\d])/i', $code)) {
                $p->delete();
                $deleted++;
            }
        }

        return back()->with('success', "Berhasil membersihkan {$deleted} produk non-IDR (mata uang asing)!");
    }

    public function syncForm(Game $game)
    {
        return view('admin.games.products.sync', compact('game'));
    }

    public function syncProcess(Request $request, Game $game, VipResellerService $api)
    {
        // Cegah PHP membunuh proses sebelum selesai (Beri waktu 5 menit)
        set_time_limit(300);
        ini_set('max_execution_time', '300');
        $request->validate([
            'filter_value' => 'required|string', 
            'markup_flat' => 'required|numeric|min:0',
            'markup_percent' => 'required|numeric|min:0',
            'mass_promo_percent' => 'nullable|numeric|min:0'
        ]);

        try {
            $response = $api->getGameProducts($request->filter_value);

            if (!isset($response['result']) || !$response['result']) {
                return back()->with('error', 'Gagal menarik data dari VIP Reseller. ' . ($response['message'] ?? ''));
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Koneksi ke VIP Reseller terputus atau time out. Detail: ' . $e->getMessage());
        }

        $items = $response['data'];
        $cheapestItems = [];

        // Cek apakah ada exact match nama game di data VIP Reseller (contoh: "Valorant" vs "Voucher Valorant")
        $targetFilter = trim($request->filter_value);
        $hasExactGameMatch = false;
        foreach ($items as $chkItem) {
            if (strcasecmp(trim($chkItem['game'] ?? ''), $targetFilter) === 0) {
                $hasExactGameMatch = true;
                break;
            }
        }

        foreach ($items as $item) {
            $name = trim($item['name']);
            $nameUpper = strtoupper($name);
            $nameLower = strtolower($name);
            $codeUpper = strtoupper($item['code'] ?? '');
            $itemGame = trim($item['game'] ?? '');
            $modal = VipResellerService::getAccountPrice($item['price'] ?? 0);

            // 1. FILTER SAMPAH & HARGA MODAL NOL
            if ($modal <= 0) continue; 
            if (str_contains($nameUpper, 'OPEN') || str_contains($nameUpper, 'CLOSE') || str_contains($nameUpper, 'INFO') || str_contains($nameUpper, 'RATE') || str_contains($nameUpper, 'TESTING') || str_contains($nameUpper, 'DUMMY')) continue;
            
            // 2. FILTER STATUS EMPTY & GANGGUAN (HANYA AMBIL YANG STATUS AVAILABLE)
            if (strtolower($item['status']) !== 'available') {
                continue; 
            }

            // 3. FILTER FIRST TOP UP & JOKI / GACHA SKIN
            if (
                str_contains($nameLower, 'first top') ||
                str_contains($nameLower, 'first-top') ||
                str_contains($nameLower, 'first topup') ||
                str_contains($nameLower, 'first_top') ||
                str_contains($nameLower, 'first') ||
                str_contains($nameLower, 'skin') ||
                str_contains($nameLower, 'charisma') ||
                str_contains($nameLower, 'p.ace') ||
                str_contains($nameLower, 'champion') ||
                str_contains($nameLower, 'lightborn') ||
                str_contains($nameLower, 'epic')
            ) {
                if (preg_match('/\b(first|skin|charisma|p\.ace|champion|lightborn|epic)\b/i', $nameLower)) {
                    continue;
                }
            }

            // 4. FILTER MATA UANG ASING (HANYA AMBIL IDR / INDONESIA, DENGAN BATAS KATA AGAR TIDAK SALAH DETEKSI SEPERTI CANVAEDU)
            if (preg_match('/\b(php|myr|inr|thb|sgd|usd|eur|brl|vnd|twd|sar|hkd|brazil|malaysia|philippines|thailand|singapore|vietnam|taiwan)\b/i', $name) 
                || preg_match('/(?:^|[-_])(php|myr|inr|thb|sgd|usd|eur|brl|vnd|twd|sar|hkd)(?:$|[-_\d])/i', $codeUpper)) {
                continue;
            }

            // 5. FILTER NAMA GAME (JANGAN CAMPUR GAME LANGSUNG DENGAN VOUCHER)
            if ($hasExactGameMatch) {
                // Jika ada "Valorant", jangan ambil "Voucher Valorant"
                if (strcasecmp($itemGame, $targetFilter) !== 0) {
                    continue;
                }
            } else {
                if (stripos($itemGame, $targetFilter) === false) {
                    continue;
                }
                // Jika pencarian BUKAN mencari voucher, buang kategori yang berawalan "Voucher "
                if (!str_contains(strtolower($targetFilter), 'voucher') && str_contains(strtolower($itemGame), 'voucher')) {
                    continue;
                }
            }

            $isAppOrVoucher = in_array($game->category, ['Aplikasi Premium', 'Voucher', 'App & Entertainment']) 
                || str_contains(strtolower($game->category ?? ''), 'app') 
                || str_contains(strtolower($game->category ?? ''), 'aplikasi')
                || str_contains(strtolower($game->category ?? ''), 'streaming')
                || str_contains(strtolower($game->category ?? ''), 'voucher')
                || str_contains(strtolower($game->name), 'premium')
                || str_contains(strtolower($game->name), 'voucher');

            $isPass = (str_contains($nameLower, 'pass') || str_contains($nameLower, 'weekly') || str_contains($nameLower, 'starlight') || str_contains($nameLower, 'twilight') || str_contains($nameLower, 'member') || str_contains($nameLower, 'bundle') || str_contains($nameLower, 'gsuite') || str_contains($nameLower, 'invite') || str_contains($nameLower, 'individu') || str_contains($nameLower, 'family') || str_contains($nameLower, 'private') || str_contains($nameLower, 'shared') || str_contains($nameLower, 'garansi') || str_contains($nameLower, 'bulan') || str_contains($nameLower, 'hari') || str_contains($nameLower, 'tahun'));
            
            $nameForMath = str_replace('.', '', $nameLower);
            $qty = 0;

            if ($isAppOrVoucher || $isPass) {
                // Untuk Aplikasi Premium, Streaming, Voucher, atau Variasi Paket:
                // Setiap varian adalah produk unik
                $uniqueKey = preg_replace('/[^a-z0-9]/', '', $nameLower);
            } else {
                if (preg_match('/^(\d+)\s*\+\s*(\d+)\s*(?:diamond|points|point|vp|uc|cp|dm)/i', $nameForMath, $m)) {
                    $qty = (int)$m[1] + (int)$m[2]; 
                } elseif (preg_match('/^(\d+)\s*(?:diamond|points|point|vp|uc|cp|dm|gems|tokens|coin|coins)/i', $nameForMath, $m)) {
                    $qty = (int)$m[1]; 
                } elseif (preg_match('/(\d+)\s*(?:diamond|points|point|vp|uc|cp|dm|gems|tokens|coin|coins)/i', $nameForMath, $m)) {
                    $qty = (int)$m[1];
                } elseif (preg_match('/^(\d+)\s*\+\s*(\d+)/', $nameForMath, $m)) {
                    $qty = (int)$m[1] + (int)$m[2];
                } elseif (preg_match('/^(\d+)$/', trim($nameForMath), $m)) {
                    $qty = (int)$m[1];
                }

                if ($qty > 0) {
                    $uniqueKey = 'qty_' . $qty; 
                } else {
                    $uniqueKey = preg_replace('/[^a-z0-9]/', '', $nameLower);
                }
            }

            // SIMPAN YANG PALING MURAH SAJA!
            if (!isset($cheapestItems[$uniqueKey]) || $modal < $cheapestItems[$uniqueKey]['modal']) {
                $cleanName = $item['name'];
                $cleanName = preg_replace('/\s*\(\s*\d+\s*(?:\+\s*\d+)?\s*(?:Bonus|bonus)?\s*\)/i', '', $cleanName);
                if (preg_match('/(?:Mobile Legends|Free Fire)\s*-\s*(\d+)\s*Diamonds?\s*\+\s*(\d+)\s*Bonus/i', $cleanName, $m)) {
                    $cleanName = ((int)$m[1] + (int)$m[2]) . " Diamonds";
                } elseif (preg_match('/(?:Mobile Legends|Free Fire)\s*-\s*(\d+)\s*\+\s*(\d+)\s*Diamonds?/i', $cleanName, $m)) {
                    $cleanName = ((int)$m[1] + (int)$m[2]) . " Diamonds";
                } elseif (preg_match('/(?:Mobile Legends|Free Fire)\s*-\s*([^#]+?)(?:\s*\(#\d+\))?$/i', $cleanName, $m)) {
                    $cleanName = trim($m[1]);
                }
                $cleanName = preg_replace('/\s*\(#\d+\)/', '', $cleanName);
                $cleanName = preg_replace('/\s+Tested$/i', '', $cleanName);
                $cleanName = preg_replace('/\s+2x Bonus$/i', '', $cleanName);
                $cleanName = trim($cleanName);

                $cheapestItems[$uniqueKey] = [
                    'code' => $item['code'],
                    'name' => $cleanName,
                    'modal' => $modal,
                    'status' => 'available',
                    'unique_key' => $uniqueKey,
                ];
            }
        }

        try {
            $count = 0;
            $syncedCodes = [];

            foreach ($cheapestItems as $uniqueKey => $cItem) {
                $percentProfit = $cItem['modal'] * ($request->markup_percent / 100);
                $jual = $cItem['modal'] + $percentProfit + $request->markup_flat;
                $jual = ceil($jual);

                // Trik Diskon Masal
                $isPromo = $request->has('mass_promo_active');
                $priceNormal = null;
                if ($isPromo) {
                    $discountDec = $request->mass_promo_percent / 100;
                    if ($discountDec >= 1) $discountDec = 0.99;
                    $priceNormal = ceil($jual / (1 - $discountDec));
                    $priceNormal = round($priceNormal / 100) * 100;
                }

                GameProduct::updateOrCreate(
                    [
                        'game_id' => $game->id, 
                        'product_code' => $cItem['code'],
                    ],
                    [
                        'name' => $cItem['name'],
                        'price_modal' => $cItem['modal'],
                        'price_sell' => $jual,
                        'status' => 'available',
                        'is_promo' => $isPromo,
                        'price_normal' => $priceNormal
                    ]
                );
                $syncedCodes[] = $cItem['code'];
                $count++;
            }

            // Bersihkan produk lama yang tidak ada di daftar API atau
            // statusnya bukan available. Produk yang sudah punya riwayat
            // (transaksi atau stok) TIDAK dihapus permanen karena database
            // menolak menghapus produk yang dirujuk transaksi; produk
            // seperti itu ditandai discontinued saja agar tersembunyi
            // dari toko tetapi riwayatnya utuh. Hanya produk yang belum
            // pernah dipakai sama sekali yang dihapus.
            $staleProducts = GameProduct::where('game_id', $game->id)
                ->where(function ($q) use ($syncedCodes) {
                    $q->whereNotIn('product_code', $syncedCodes)
                        ->orWhere('status', '!=', 'available');
                })
                ->get();
            foreach ($staleProducts as $stale) {
                $hasHistory = \App\Models\Transaction::where('game_product_id', $stale->id)->exists()
                    || $stale->stocks()->exists();
                if ($hasHistory) {
                    if ($stale->status !== 'discontinued') {
                        $stale->update(['status' => 'discontinued']);
                    }
                    continue;
                }
                try {
                    $stale->delete();
                } catch (\Illuminate\Database\QueryException $e) {
                    // Jaring pengaman: rujukan lain yang belum dikenal
                    // membuat penghapusan ditolak, tandai discontinued.
                    $stale->update(['status' => 'discontinued']);
                }
            }

            return redirect()->route('admin.games.products.index', $game)->with('success', "Sinkronisasi Berhasil! {$count} item aktif dan valid berhasil diperbarui.");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses data: ' . $e->getMessage());
        }
    }

    public function cronSyncAll(VipResellerService $api)
    {
        $games = Game::where('is_active', true)->get();
        $totalUpdated = 0;

        $filterMap = [
            'mobile-legend' => 'Mobile Legends',
            'mobile-legends' => 'Mobile Legends',
            'valorant' => 'Valorant',
            'free-fire' => 'Free Fire',
            'freefire' => 'Free Fire',
            'roblox' => 'Roblox',
            'pubg' => 'PUBG',
            'pubg-mobile' => 'PUBG',
            'marvel-rivals' => 'Marvel Rivals',
        ];

        foreach ($games as $game) {
            try {
                $kw = $filterMap[$game->slug] ?? $game->name;
                $res = $api->getGameProducts($kw);
                if (isset($res['result']) && $res['result'] === true && !empty($res['data'])) {
                    $apiItems = collect($res['data'])->keyBy('code');
                    $localProds = $game->products()->get();
                    foreach ($localProds as $lp) {
                        if ($apiItems->has($lp->product_code)) {
                            $aItem = $apiItems->get($lp->product_code);
                            $aStatus = strtolower($aItem['status']) === 'available' ? 'available' : 'empty';
                            $latestModal = VipResellerService::getAccountPrice($aItem['price'] ?? $lp->price_modal);
                            
                            $newSell = \App\Services\VipResellerService::sellPriceForModal($lp, (float) $latestModal, $game->isGameCategory());
                            
                            if ($lp->price_modal != $latestModal || $lp->status !== $aStatus || (int) $lp->price_sell !== $newSell) {
                                $lp->update([
                                    'price_modal' => $latestModal,
                                    'price_sell' => $newSell,
                                    'status' => $aStatus,
                                ]);
                                $totalUpdated++;
                            }
                        }
                    }
                }
            } catch (\Exception $e) {}
        }

        // Ambil saldo modal terbaru
        try {
            $prof = $api->getProfile();
            if (isset($prof['data']['balance'])) {
                \App\Models\Setting::set('vip_balance_threshold', (string)$prof['data']['balance']);
                \App\Models\Setting::set('vip_reseller_balance', (string)$prof['data']['balance']);
            }
        } catch (\Exception $e) {}

        // AUTO-EXPIRE SOFTWARE SUBSCRIPTIONS (Otomatis Expire Langganan Software yang Lewat Batas)
        $expiredSubs = 0;
        try {
            if (class_exists(\App\Models\Subscription::class)) {
                $expiredSubs = \App\Models\Subscription::where('status', 'ACTIVE')
                    ->whereNotNull('end_date')
                    ->where('end_date', '<', now()->toDateString())
                    ->update(['status' => 'EXPIRED']);
            }
        } catch (\Exception $e) {}

        return response()->json([
            'success' => true,
            'message' => "Auto Sync Selesai! {$totalUpdated} game produk, saldo modal, dan {$expiredSubs} status software berhasil diperbarui otomatis.",
        ]);
    }
}
