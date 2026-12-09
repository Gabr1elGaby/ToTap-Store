<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameProduct;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GameController extends Controller
{
    public function index(Request $request)
    {
        $categoryFilter = $request->query('category', 'all');
        $query = Game::withCount(['products' => function($q) {
            $q->where('status', 'available')
              ->where(function($sq) {
                  $sq->where('price_modal', '>', 0)
                     ->orWhere('provider', '!=', 'vip_reseller')
                     ->orWhere('price_sell', '>', 0);
              })
              ->where('name', 'not like', '%first top%')
              ->where('name', 'not like', '%first-top%')
              ->where('name', 'not like', '%first topup%')
              ->where('name', 'not like', '%skin%')
              ->where('product_code', 'not like', '%skin%');
        }])->orderBy('name');

        if ($categoryFilter === 'app-premium') {
            $query->where(function($q) {
                $q->where('category', 'Aplikasi Premium')
                  ->orWhere('category', 'App & Entertainment')
                  ->orWhere('category', 'LIKE', '%aplikasi%')
                  ->orWhere('category', 'LIKE', '%streaming%');
            });
        } elseif ($categoryFilter === 'game') {
            $query->where(function($q) {
                $q->whereNull('category')
                  ->orWhere('category', '')
                  ->orWhere('category', 'Mobile Game')
                  ->orWhere('category', 'PC Game')
                  ->orWhere('category', 'Voucher')
                  ->orWhere(function($sq) {
                      $sq->where('category', 'NOT LIKE', '%aplikasi%')
                         ->where('category', 'NOT LIKE', '%streaming%')
                         ->where('category', 'NOT LIKE', '%entertainment%');
                  });
            });
        }

        $games = $query->paginate(25)->appends($request->query());

        // Rentang keuntungan per game untuk kolom Keuntungan: persentase
        // dihitung seperti definisi keuntungan toko di PromoHelper, yaitu
        // (harga jual - harga modal) / harga modal. Produk yang dihitung
        // mengikuti saringan yang sama dengan hitungan Jumlah Nominal,
        // ditambah syarat kedua harganya terisi agar persentasenya bisa
        // dihitung.
        $marginProducts = GameProduct::whereIn('game_id', $games->pluck('id'))
            ->where('status', 'available')
            ->where('price_modal', '>', 0)
            ->where('price_sell', '>', 0)
            ->where('name', 'not like', '%first top%')
            ->where('name', 'not like', '%first-top%')
            ->where('name', 'not like', '%first topup%')
            ->where('name', 'not like', '%skin%')
            ->where('product_code', 'not like', '%skin%')
            ->get(['game_id', 'price_modal', 'price_sell']);
        $marginMap = [];
        foreach ($marginProducts->groupBy('game_id') as $marginGameId => $items) {
            $percents = $items->map(function ($product) {
                return ((float) $product->price_sell - (float) $product->price_modal) / (float) $product->price_modal * 100;
            });
            $marginMap[$marginGameId] = [
                'min' => (int) round($percents->min()),
                'max' => (int) round($percents->max()),
            ];
        }

        // Count totals for tab badges
        $totalAll = Game::count();
        $totalApp = Game::where(function($q) {
            $q->where('category', 'Aplikasi Premium')
              ->orWhere('category', 'App & Entertainment')
              ->orWhere('category', 'LIKE', '%aplikasi%')
              ->orWhere('category', 'LIKE', '%streaming%');
        })->count();
        $totalGame = Game::where(function($q) {
            $q->whereNull('category')
              ->orWhere('category', '')
              ->orWhere('category', 'Mobile Game')
              ->orWhere('category', 'PC Game')
              ->orWhere('category', 'Voucher')
              ->orWhere(function($sq) {
                  $sq->where('category', 'NOT LIKE', '%aplikasi%')
                     ->where('category', 'NOT LIKE', '%streaming%')
                     ->where('category', 'NOT LIKE', '%entertainment%');
              });
        })->count();

        $vipBalance = (float) Setting::get('vip_balance_threshold', 0);
        $vipProfileData = null;

        // Auto-fetch real-time VIP Reseller Balance from API
        $vipApiError = null;
        try {
            $vip = new \App\Services\VipResellerService();
            $profile = $vip->getProfile();
            if (isset($profile['result']) && $profile['result'] === true && isset($profile['data']['balance'])) {
                $liveBal = (float) $profile['data']['balance'];
                Setting::set('vip_balance_threshold', (string) $liveBal);
                Setting::set('vip_reseller_balance', (string) $liveBal);
                $vipBalance = $liveBal;
                $vipProfileData = $profile['data'];
            } elseif (isset($profile['message'])) {
                $vipApiError = $profile['message'];
            }
        } catch (\Throwable $e) {
            $vipApiError = $e->getMessage();
        }

        return view('admin.games.index', compact('games', 'vipBalance', 'vipProfileData', 'categoryFilter', 'totalAll', 'totalGame', 'totalApp', 'vipApiError', 'marginMap'));
    }

    /**
     * Refresh live VIP Reseller account balance directly from API.
     */
    public function syncBalance()
    {
        try {
            $vip = new \App\Services\VipResellerService();
            $profile = $vip->getProfile();
            if (isset($profile['result']) && $profile['result'] === true && isset($profile['data']['balance'])) {
                $liveBal = (float) $profile['data']['balance'];
                Setting::set('vip_balance_threshold', (string) $liveBal);
                Setting::set('vip_reseller_balance', (string) $liveBal);
                return back()->with('success', 'Saldo VIP Reseller berhasil disinkronkan langsung dari API: Rp ' . number_format($liveBal, 0, ',', '.'));
            }
            return back()->with('error', 'Gagal memuat saldo dari VIP Reseller: ' . ($profile['message'] ?? 'API tidak merespons'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function syncProductStatus(Request $request)
    {
        set_time_limit(300);
        ini_set('max_execution_time', '300');

        try {
            $vip = new \App\Services\VipResellerService();
            $response = $vip->getGameProducts('');

            if (!isset($response['result']) || !$response['result'] || empty($response['data'])) {
                return back()->with('error', 'Gagal mengecek status ke VIP Reseller: ' . ($response['message'] ?? 'Tidak ada data respon'));
            }

            // Map code to status
            $statusMap = [];
            foreach ($response['data'] as $item) {
                if (isset($item['code']) && isset($item['status'])) {
                    $statusMap[$item['code']] = strtolower(trim($item['status']));
                }
            }

            // ONLY check status of existing products in database that belong to VIP Reseller.
            // NEVER check or touch manual products (e.g. ChatGPT, Youku, Claude, etc).
            // NEVER add new items, NEVER overwrite custom sell prices, NEVER change custom names!
            $allProducts = \App\Models\GameProduct::with('game')
                ->where(function($q) {
                    $q->where('provider', 'vip_reseller')
                      ->orWhere(function($sub) {
                          $sub->whereNull('provider')
                              ->whereNotNull('product_code')
                              ->where('product_code', '!=', '');
                      });
                })
                ->where('provider', '!=', 'manual')
                ->get()
                ->filter(function($prod) {
                    $game = $prod->game;
                    if (!$game) return false;
                    $slug = strtolower($game->slug ?? '');
                    $name = strtolower($game->name ?? '');
                    $cat = strtolower($game->category ?? '');
                    if ($cat === 'manual' || $prod->provider === 'manual') return false;
                    if (str_contains($slug, 'chatgpt') || str_contains($name, 'chatgpt')) return false;
                    if (str_contains($slug, 'youku') || str_contains($name, 'youku')) return false;
                    if (str_contains($slug, 'claude') || str_contains($name, 'claude')) return false;
                    return true;
                });

            $availCount = 0;
            $emptyCount = 0;
            $removedCount = 0;
            $updatedCount = 0;

            foreach ($allProducts as $product) {
                $code = $product->product_code;
                if (isset($statusMap[$code])) {
                    // Masih ada di katalog VIP: available, atau kosong/gangguan
                    // (tetap tampil di toko dengan tanda habis).
                    $remoteStatus = ($statusMap[$code] === 'available') ? 'available' : 'empty';
                } else {
                    // Sudah tidak ada sama sekali di katalog VIP: disembunyikan.
                    $remoteStatus = 'discontinued';
                }

                if ($product->status !== $remoteStatus) {
                    $product->update(['status' => $remoteStatus]);
                    $updatedCount++;
                }
                if ($remoteStatus === 'available') {
                    $availCount++;
                } elseif ($remoteStatus === 'empty') {
                    $emptyCount++;
                } else {
                    $removedCount++;
                }
            }

            $msg = "Pengecekan Status VIP Selesai! {$availCount} produk Tersedia, {$emptyCount} produk Kosong/Gangguan di VIP Reseller (tetap tampil bertanda habis), {$removedCount} produk sudah tidak ada di katalog VIP (disembunyikan).";
            if ($updatedCount > 0) {
                $msg .= " (Terdapat {$updatedCount} produk yang statusnya otomatis diselaraskan).";
            } else {
                $msg .= " (Seluruh status produk sudah sesuai).";
            }
            $msg .= " Semua harga jual dan nama produk editan Anda tetap aman 100%.";

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', 'Terjadi kesalahan saat mengecek status: ' . $e->getMessage());
        }
    }

    public function syncProductStatusForGame(Request $request, Game $game)
    {
        set_time_limit(180);
        ini_set('max_execution_time', '180');

        $slug = strtolower($game->slug ?? '');
        $name = strtolower($game->name ?? '');
        $cat = strtolower($game->category ?? '');
        $isManualGame = ($cat === 'manual') 
            || str_contains($slug, 'chatgpt') || str_contains($name, 'chatgpt')
            || str_contains($slug, 'youku') || str_contains($name, 'youku')
            || str_contains($slug, 'claude') || str_contains($name, 'claude');

        if ($isManualGame) {
            return back()->with('info', "Layanan {$game->name} adalah produk manual / di luar VIP Reseller, sehingga status stoknya tidak diubah.");
        }

        try {
            $vip = new \App\Services\VipResellerService();
            $response = $vip->getGameProducts('');

            if (!isset($response['result']) || !$response['result'] || empty($response['data'])) {
                return back()->with('error', 'Gagal memuat status dari VIP Reseller: ' . ($response['message'] ?? ''));
            }

            $statusMap = [];
            foreach ($response['data'] as $item) {
                if (isset($item['code']) && isset($item['status'])) {
                    $statusMap[$item['code']] = strtolower(trim($item['status']));
                }
            }

            $gameProducts = $game->products()
                ->where(function($q) {
                    $q->where('provider', 'vip_reseller')
                      ->orWhere(function($sub) {
                          $sub->whereNull('provider')
                              ->whereNotNull('product_code')
                              ->where('product_code', '!=', '');
                      });
                })
                ->where('provider', '!=', 'manual')
                ->get();
            $availCount = 0;
            $emptyCount = 0;
            $removedCount = 0;

            foreach ($gameProducts as $product) {
                $code = $product->product_code;
                if (!empty($code)) {
                    \Illuminate\Support\Facades\Cache::forget('admin_vip_stock_' . $code);
                    \Illuminate\Support\Facades\Cache::forget('vip_stock_prod_' . $code);
                }
                if (isset($statusMap[$code])) {
                    $remoteStatus = ($statusMap[$code] === 'available') ? 'available' : 'empty';
                } else {
                    $remoteStatus = 'discontinued';
                }

                if ($product->status !== $remoteStatus) {
                    $product->update(['status' => $remoteStatus]);
                }
                if ($remoteStatus === 'available') {
                    $availCount++;
                } elseif ($remoteStatus === 'empty') {
                    $emptyCount++;
                } else {
                    $removedCount++;
                }
            }

            return back()->with('success', "Status stok untuk {$game->name} berhasil dicek! {$availCount} Tersedia, {$emptyCount} Kosong di VIP (tetap tampil bertanda habis), {$removedCount} sudah tidak ada di katalog VIP (disembunyikan). (Harga & nama Anda tetap aman).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function updateBalance(Request $request)
    {
        $request->validate([
            'balance' => 'required|numeric|min:0'
        ]);

        $val = (string) $request->balance;
        Setting::set('vip_balance_threshold', $val);
        Setting::set('vip_reseller_balance', $val);

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        return back()->with('success', 'Batas saldo modal VIP Reseller berhasil diperbarui.');
    }

    public function create()
    {
        return view('admin.games.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'developer' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:255',
            'thumbnail' => 'nullable|mimes:jpeg,png,jpg,gif,webp,svg,avif|max:5120',
            'cover_image' => 'nullable|mimes:jpeg,png,jpg,gif,webp,svg,avif|max:5120',
            'guide_text' => 'nullable|string',
            'target_field_1' => 'nullable|string',
            'target_field_2' => 'nullable|string',
            'target_field_1_help' => 'nullable|string',
            'transfer_min_amount' => ['nullable', 'integer', 'min:1000', function ($attribute, $value, $fail) {
                $max = request('transfer_max_amount');
                if ($max && $value && (int) $value > (int) $max) {
                    $fail('Batas minimal tidak boleh lebih besar dari batas maksimal.');
                }
            }],
            'transfer_max_amount' => 'nullable|integer|min:10000',
            'target_field_1_placeholder' => 'nullable|string|max:255',
            'target_field_2_placeholder' => 'nullable|string|max:255',
            'transfer_fee_type' => 'nullable|in:flat,percent',
            'transfer_fee_value' => 'nullable|numeric|min:0',
        ]);

        $validated['is_active'] = $request->input('is_active') == '1' || $request->input('is_active') === true || $request->has('is_active');
        $validated['requires_zone_id'] = $request->has('requires_zone_id') ? 1 : 0;
        $validated['slug'] = Str::slug($validated['name']);

        $uploadDir = public_path('images/games');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $fileName = time() . '_thumb_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $fileName);
            $validated['thumbnail'] = '/images/games/' . $fileName;
        }

        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $fileName = time() . '_cover_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $fileName);
            $validated['cover_image'] = '/images/games/' . $fileName;
        }

        // Ensure columns exist in database if migration hasn't run yet
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'target_field_1_help')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->text('target_field_1_help')->nullable();
                });
            } catch (\Throwable $e) {}
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'description')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->text('description')->nullable();
                });
            } catch (\Throwable $e) {}
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'transfer_min_amount')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->unsignedBigInteger('transfer_min_amount')->nullable();
                });
            } catch (\Throwable $e) {}
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'transfer_max_amount')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->unsignedBigInteger('transfer_max_amount')->nullable();
                });
            } catch (\Throwable $e) {}
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'target_field_1_placeholder')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->string('target_field_1_placeholder')->nullable();
                    $table->string('target_field_2_placeholder')->nullable();
                });
            } catch (\Throwable $e) {}
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'transfer_fee_type')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->string('transfer_fee_type')->default('flat');
                    $table->decimal('transfer_fee_value', 12, 2)->default(0);
                });
            } catch (\Throwable $e) {}
        }

        Game::create($validated);

        return redirect()->route('admin.games.index')->with('success', 'Game berhasil ditambahkan.');
    }

    public function edit(Game $game)
    {
        return view('admin.games.edit', compact('game'));
    }

    public function update(Request $request, Game $game)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'developer' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:255',
            'thumbnail' => 'nullable|file|max:20480',
            'cover_image' => 'nullable|file|max:20480',
            'guide_text' => 'nullable|string',
            'target_field_1' => 'nullable|string',
            'target_field_2' => 'nullable|string',
            'target_field_1_help' => 'nullable|string',
            'transfer_min_amount' => ['nullable', 'integer', 'min:1000', function ($attribute, $value, $fail) {
                $max = request('transfer_max_amount');
                if ($max && $value && (int) $value > (int) $max) {
                    $fail('Batas minimal tidak boleh lebih besar dari batas maksimal.');
                }
            }],
            'transfer_max_amount' => 'nullable|integer|min:10000',
            'target_field_1_placeholder' => 'nullable|string|max:255',
            'target_field_2_placeholder' => 'nullable|string|max:255',
            'transfer_fee_type' => 'nullable|in:flat,percent',
            'transfer_fee_value' => 'nullable|numeric|min:0',
            'is_active' => 'nullable',
            'requires_zone_id' => 'nullable',
        ]);

        $validated['is_active'] = $request->input('is_active') == '1' || $request->input('is_active') === true;
        $validated['requires_zone_id'] = $request->has('requires_zone_id') ? 1 : 0;

        if ($request->name !== $game->name) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $destDirs = [
            base_path('images/games'),
            public_path('images/games'),
            base_path('public/images/games'),
        ];
        foreach ($destDirs as $d) {
            @mkdir($d, 0777, true);
        }

        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $fileName = time() . '_thumb_' . Str::random(6) . '.' . $ext;
            
            $saved = false;
            foreach ($destDirs as $d) {
                @copy($file->getRealPath(), $d . '/' . $fileName);
            }
            $file->move(base_path('images/games'), $fileName);
            $validated['thumbnail'] = '/images/games/' . $fileName;
        }

        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $fileName = time() . '_cover_' . Str::random(6) . '.' . $ext;
            
            foreach ($destDirs as $d) {
                @copy($file->getRealPath(), $d . '/' . $fileName);
            }
            $file->move(base_path('images/games'), $fileName);
            $validated['cover_image'] = '/images/games/' . $fileName;
        }

        // Ensure columns exist in database if migration hasn't run yet
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'target_field_1_help')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->text('target_field_1_help')->nullable();
                });
            } catch (\Throwable $e) {}
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'description')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->text('description')->nullable();
                });
            } catch (\Throwable $e) {}
        }

        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'transfer_min_amount')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->unsignedBigInteger('transfer_min_amount')->nullable();
                });
            } catch (\Throwable $e) {}
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'transfer_max_amount')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->unsignedBigInteger('transfer_max_amount')->nullable();
                });
            } catch (\Throwable $e) {}
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'target_field_1_placeholder')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->string('target_field_1_placeholder')->nullable();
                    $table->string('target_field_2_placeholder')->nullable();
                });
            } catch (\Throwable $e) {}
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('games', 'transfer_fee_type')) {
            try {
                \Illuminate\Support\Facades\Schema::table('games', function ($table) {
                    $table->string('transfer_fee_type')->default('flat');
                    $table->decimal('transfer_fee_value', 12, 2)->default(0);
                });
            } catch (\Throwable $e) {}
        }

        $game->update($validated);

        return redirect()->route('admin.games.edit', $game)->with('success', 'Game dan gambar berhasil disimpan!');
    }

    public function destroy(Game $game)
    {
        try {
            $gameName = $game->name;
            \Illuminate\Support\Facades\DB::transaction(function () use ($game) {
                $productIds = $game->products()->pluck('id')->toArray();
                if (!empty($productIds)) {
                    try {
                        \App\Models\Transaction::whereIn('game_product_id', $productIds)->update(['game_product_id' => null]);
                    } catch (\Throwable $e) {}
                    try {
                        \Illuminate\Support\Facades\DB::table('topup_transactions')->whereIn('game_product_id', $productIds)->update(['game_product_id' => null]);
                    } catch (\Throwable $e) {}
                }

                try {
                    \App\Models\Transaction::where('game_id', $game->id)->update(['game_id' => null]);
                } catch (\Throwable $e) {}
                try {
                    \Illuminate\Support\Facades\DB::table('topup_transactions')->where('game_id', $game->id)->update(['game_id' => null]);
                } catch (\Throwable $e) {}

                $game->products()->delete();
                $game->delete();
            });

            return redirect()->route('admin.games.index')->with('success', "Game '{$gameName}' beserta seluruh produknya berhasil dihapus.");
        } catch (\Throwable $e) {
            return redirect()->route('admin.games.index')->with('error', 'Gagal menghapus game: ' . $e->getMessage());
        }
    }
}
