<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\VipResellerService;
use App\Models\GameProduct;
use App\Models\Game;
use Illuminate\Support\Facades\Log;

class SyncVipStock extends Command
{
    protected $signature = 'vip:sync-stock';
    protected $description = 'Otomatis sinkronisasi stok dan status available/empty dari VIP Reseller';

    public function handle(VipResellerService $vipService)
    {
        $this->info('Memulai Sinkronisasi Stok Otomatis dari VIP Reseller...');

        // Map nama game di sistem kita ke kata kunci filter di VIP Reseller
        $filterMappings = [
            'mobile-legend' => 'Mobile Legends',
            'roblox' => 'Roblox',
            'valorant' => 'Valorant',
            'free-fire' => 'Free Fire',
            'pubg' => 'PUBG',
            'marvel-rivals' => 'Marvel Rivals',
        ];

        $totalChecked = 0;
        $totalUpdated = 0;

        foreach ($filterMappings as $gameSlug => $filterKeyword) {
            $game = Game::where('slug', $gameSlug)->first();
            if (!$game) continue;

            try {
                $response = $vipService->getGameProducts($filterKeyword);
                if (!isset($response['result']) || !$response['result'] || empty($response['data'])) {
                    continue;
                }

                $apiServices = collect($response['data'])->keyBy('code');

                // Ambil semua produk di game ini
                $localProducts = GameProduct::where('game_id', $game->id)->get();

                foreach ($localProducts as $product) {
                    $totalChecked++;
                    if ($apiServices->has($product->product_code)) {
                        $apiItem = $apiServices->get($product->product_code);
                        $apiStatus = strtolower($apiItem['status']) === 'available' ? 'available' : 'empty';
                        // Modal dibaca dengan cara yang sama seperti
                        // sinkronisasi lain (VipResellerService::getAccountPrice
                        // mengikuti level akun), bukan lagi rangkaian
                        // special/h2h yang bisa berbeda sendiri.
                        $latestModal = VipResellerService::getAccountPrice($apiItem['price'] ?? $product->price_modal);

                        // Khusus top up game: harga jual ikut disesuaikan
                        // dengan mempertahankan persen keuntungan yang
                        // sedang terpasang (lantai 5% bila sedang minus),
                        // agar kenaikan modal tidak lagi membuat produk
                        // dijual di bawah modal.
                        $newSell = VipResellerService::sellPriceForModal($product, (float) $latestModal, true);

                        if ($product->status !== $apiStatus || $product->price_modal != $latestModal || (int) $product->price_sell !== $newSell) {
                            $product->update([
                                'status' => $apiStatus,
                                'price_modal' => $latestModal,
                                'price_sell' => $newSell,
                            ]);
                            $totalUpdated++;
                        }
                    } else {
                        // Sudah dihapus dari katalog API: tandai discontinued
                        // agar disembunyikan. Berbeda dengan stok kosong
                        // (status empty) yang tetap tampil bertanda habis.
                        if ($product->status !== 'discontinued') {
                            $product->update(['status' => 'discontinued']);
                            $totalUpdated++;
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning("Auto-sync stok gagal untuk game {$gameSlug}: " . $e->getMessage());
            }
        }

        $this->info("Sinkronisasi Selesai! Dicek: {$totalChecked} item | Diperbarui: {$totalUpdated} item.");
        return Command::SUCCESS;
    }
}
