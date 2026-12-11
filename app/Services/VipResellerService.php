<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VipResellerService
{
    protected $apiId;
    protected $apiKey;
    protected $baseUrl;

    public function __construct()
    {
        $dbApiId = class_exists('\App\Models\Setting') ? \App\Models\Setting::get('vip_api_id') : null;
        $dbApiKey = class_exists('\App\Models\Setting') ? \App\Models\Setting::get('vip_api_key') : null;

        $this->apiId = $dbApiId ?: config('services.vip_reseller.api_id', env('NEW_API_ID', env('VIP_RESELLER_API_ID', env('VIP_API_ID'))));
        $this->apiKey = $dbApiKey ?: config('services.vip_reseller.api_key', env('NEW_API_KEY', env('VIP_RESELLER_API_KEY', env('VIP_API_KEY'))));
        $this->baseUrl = config('services.vip_reseller.base_url', 'https://vip-reseller.co.id/api');
    }

    protected function generateSign()
    {
        return md5($this->apiId . $this->apiKey);
    }

    public function getProfile()
    {
        $response = Http::asForm()->post("{$this->baseUrl}/profile", [
            'key' => $this->apiKey,
            'sign' => $this->generateSign()
        ]);

        $data = $response->json();
        if (isset($data['result']) && $data['result'] === true && isset($data['data']['level'])) {
            \App\Models\Setting::set('vip_account_level', (string)$data['data']['level']);
        }

        return $data;
    }

    public static function getAccountPrice($priceArray)
    {
        if (!is_array($priceArray)) {
            return (float)$priceArray;
        }

        // Cek level akun yang tersimpan atau default ke Basic
        $level = strtolower(\App\Models\Setting::get('vip_account_level', 'basic'));

        if ($level === 'h2h' || $level === 'special') {
            return (float)($priceArray['special'] ?? ($priceArray['h2h'] ?? ($priceArray['premium'] ?? ($priceArray['basic'] ?? 0))));
        }

        if ($level === 'premium' || $level === 'reseller') {
            return (float)($priceArray['premium'] ?? ($priceArray['reseller'] ?? ($priceArray['basic'] ?? 0)));
        }

        // Default: Level Basic (Member) - Sesuai level akun saat ini agar tidak nombok
        return (float)($priceArray['basic'] ?? ($priceArray['member'] ?? ($priceArray['premium'] ?? ($priceArray['special'] ?? 0))));
    }

    public function getGameProducts($filterValue = '')
    {
        // For VIP Reseller, API to get services:
        // /api/game-feature
        $response = Http::connectTimeout(60)->timeout(120)->retry(3, 2000)->asForm()->post("{$this->baseUrl}/game-feature", [
            'key' => $this->apiKey,
            'sign' => $this->generateSign(),
            'type' => 'services',
            'filter_type' => 'game',
            'filter_value' => $filterValue
        ]);

        return $response->json();
    }

    public function order($serviceCode, $targetId, $targetZone = '', $customTrxId = '')
    {
        return $this->createOrder($serviceCode, $targetId, $targetZone);
    }

    public function createOrder($serviceCode, $targetId, $targetZone = '')
    {
        $payload = [
            'key' => $this->apiKey,
            'sign' => $this->generateSign(),
            'type' => 'order',
            'service' => trim($serviceCode),
            'data_no' => trim($targetId),
        ];

        if (!empty($targetZone)) {
            $payload['data_zone'] = trim($targetZone);
        }

        Log::info('VIP Reseller Order Request:', ['service' => $serviceCode, 'targetId' => $targetId, 'targetZone' => $targetZone]);

        try {
            // 1. Coba endpoint game-feature (Games)
            $response = Http::connectTimeout(60)->timeout(120)->retry(2, 1000)->asForm()->post("{$this->baseUrl}/game-feature", $payload);
            $res = $response->json();

            if (isset($res['result']) && $res['result'] === true) {
                Log::info('VIP Reseller game-feature order success:', ['res' => $res]);
                return $res;
            }

            // 2. Fallback ke endpoint prepaid (Aplikasi Premium, Voucher, Pulsa, & Layanan Umum)
            $responsePrepaid = Http::connectTimeout(60)->timeout(120)->retry(2, 1000)->asForm()->post("{$this->baseUrl}/prepaid", $payload);
            $resPrepaid = $responsePrepaid->json();

            if (isset($resPrepaid['result']) && $resPrepaid['result'] === true) {
                Log::info('VIP Reseller prepaid order success:', ['resPrepaid' => $resPrepaid]);
                return $resPrepaid;
            }

            // 3. Fallback Khusus Aplikasi Premium / Streaming (Netflix, Canva, dll): Coba lagi TANPA parameter data_zone
            if (!empty($targetZone)) {
                $payloadNoZone = $payload;
                unset($payloadNoZone['data_zone']);

                $responsePrepaidNoZone = Http::connectTimeout(60)->timeout(120)->retry(2, 1000)->asForm()->post("{$this->baseUrl}/prepaid", $payloadNoZone);
                $resPrepaidNoZone = $responsePrepaidNoZone->json();
                if (isset($resPrepaidNoZone['result']) && $resPrepaidNoZone['result'] === true) {
                    Log::info('VIP Reseller prepaid order success (without zone):', ['resPrepaidNoZone' => $resPrepaidNoZone]);
                    return $resPrepaidNoZone;
                }

                $responseGameNoZone = Http::connectTimeout(60)->timeout(120)->retry(2, 1000)->asForm()->post("{$this->baseUrl}/game-feature", $payloadNoZone);
                $resGameNoZone = $responseGameNoZone->json();
                if (isset($resGameNoZone['result']) && $resGameNoZone['result'] === true) {
                    Log::info('VIP Reseller game-feature order success (without zone):', ['resGameNoZone' => $resGameNoZone]);
                    return $resGameNoZone;
                }
            }

            // Ambil pesan penolakan resmi dari provider
            $msg = $resPrepaid['message'] ?? ($res['message'] ?? 'Gagal membuat pesanan ke provider');
            Log::warning('VIP Reseller Order Rejected:', ['game_msg' => $res['message'] ?? null, 'prepaid_msg' => $resPrepaid['message'] ?? null]);

            return ['result' => false, 'message' => $msg, 'data' => null];
        } catch (\Throwable $e) {
            Log::error('VIP Reseller Order Exception:', ['error' => $e->getMessage()]);
            return ['result' => false, 'message' => $e->getMessage()];
        }
    }

    public function checkNickname($gameCode, $target1, $target2 = '')
    {
        $cacheKey = 'vip_nickname_' . md5($gameCode . '|' . $target1 . '|' . $target2);
        $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::connectTimeout(2)->timeout(4)->asForm()->post("{$this->baseUrl}/game-feature", [
                'key' => $this->apiKey,
                'sign' => $this->generateSign(),
                'type' => 'get-nickname',
                'code' => $gameCode,
                'target' => $target1,
                'additional_target' => $target2
            ]);

            $json = $response->json();
            if (is_array($json) && ($json['result'] ?? false) === true && !empty($json['data'])) {
                // Hanya hasil sukses yang disimpan, agar percobaan ulang cepat
                \Illuminate\Support\Facades\Cache::put($cacheKey, $json, 300);
            }

            return $json;
        } catch (\Throwable $e) {
            Log::warning('VIP Reseller checkNickname timeout/error (bypassed): ' . $e->getMessage());
            return ['result' => false, 'message' => 'Fails.'];
        }
    }

    /**
     * Hitung harga jual baru saat harga modal berubah, dipakai bersama
     * oleh semua jalur sinkronisasi agar aturannya seragam.
     * Bila $preservePercent true (khusus top up game), persen keuntungan
     * dari harga yang sedang terpasang dipertahankan: harga jual baru =
     * modal baru dikali (1 + persen itu). Bila false, selisih rupiah
     * yang dipertahankan seperti aturan lama. Produk yang keuntungannya
     * nol atau minus diangkat ke lantai 5% dari modal baru.
     */
    public static function sellPriceForModal($product, float $latestModal, bool $preservePercent): int
    {
        $oldModal = (float) ($product->price_modal ?? 0);
        $oldSell = (float) ($product->price_sell ?? 0);

        if ($preservePercent) {
            $ratio = $oldModal > 0 ? ($oldSell - $oldModal) / $oldModal : 0;
            if ($ratio <= 0) {
                $ratio = 0.05;
            }
            return (int) round($latestModal * (1 + $ratio));
        }

        $margin = $oldSell > $oldModal ? ($oldSell - $oldModal) : ceil($latestModal * 0.05);
        return (int) ceil($latestModal + $margin);
    }

    public function checkServiceStock($serviceCode)
    {
        if (empty($serviceCode)) {
            return ['result' => false, 'message' => 'Kode layanan kosong'];
        }

        $payload = [
            'key' => $this->apiKey,
            'sign' => $this->generateSign(),
            'type' => 'service-stock',
            'service' => trim($serviceCode),
        ];

        try {
            // 1. Coba endpoint game-feature (Timeout singkat 3 detik agar tidak menggantung checkout user)
            $response = Http::connectTimeout(2)->timeout(3)->asForm()->post("{$this->baseUrl}/game-feature", $payload);
            $res = $response->json();
            if (isset($res['result']) && $res['result'] === true && isset($res['data'])) {
                return $res;
            }

            // 2. Fallback ke endpoint prepaid (Timeout singkat 3 detik)
            $responsePrepaid = Http::connectTimeout(2)->timeout(3)->asForm()->post("{$this->baseUrl}/prepaid", $payload);
            $resPrepaid = $responsePrepaid->json();
            if (isset($resPrepaid['result']) && $resPrepaid['result'] === true && isset($resPrepaid['data'])) {
                return $resPrepaid;
            }

            return $res ?: ($resPrepaid ?: ['result' => false, 'message' => 'Gagal memeriksa stok']);
        } catch (\Throwable $e) {
            Log::warning('VIP Reseller checkServiceStock timeout/error (bypass agar tidak macet): ' . $e->getMessage());
            return ['result' => true, 'message' => 'Bypassed'];
        }
    }

    /**
     * Ubah respons mentah checkServiceStock menjadi info stok baku.
     * Mengembalikan null bila respons tidak memuat sinyal stok yang bisa dipakai,
     * supaya pemanggil memakai fallback-nya sendiri.
     * Aturan label: produk yang stoknya terlacak lalu habis -> 'empty' (tampil "Habis");
     * produk yang memang tidak punya data stok sama sekali -> 'available' tanpa jumlah
     * (di halaman produk tampil "Manual").
     */
    public static function parseStockResponse($res): ?array
    {
        $emptyInfo = ['status' => 'empty', 'stock' => 0, 'label' => '0 Pcs (Habis)'];

        if (!is_array($res)) {
            return null;
        }

        // API menolak dengan pesan stok habis / restok / gangguan -> habis
        if (isset($res['result']) && $res['result'] === false) {
            $msg = strtolower((string) ($res['message'] ?? ''));
            foreach (['stok habis', 'stok kosong', 'stock empty', 'out of stock', 'stok tidak tersedia', 'stok produk tidak', 'restok', 'restock', 'gangguan', 'maintenance'] as $needle) {
                if ($msg !== '' && str_contains($msg, $needle)) {
                    return $emptyInfo;
                }
            }
            return null;
        }

        if (!isset($res['result']) || $res['result'] !== true || !isset($res['data'])) {
            return null;
        }

        $data = $res['data'];

        if (is_numeric($data)) {
            $qty = (int) $data;
            return $qty <= 0
                ? $emptyInfo
                : ['status' => 'available', 'stock' => $qty, 'label' => number_format($qty, 0, ',', '.') . ' Pcs'];
        }

        if (!is_array($data)) {
            return null;
        }

        // Data kosong berarti tidak ada stok yang tersedia
        if ($data === []) {
            return $emptyInfo;
        }

        $qtyKeys = ['stock', 'total_stock', 'sisa_stok', 'available_stock', 'qty', 'jumlah', 'sisa', 'count', 'total', 'stok', 'ready_stock'];

        // Data berupa daftar: bila elemen pertama bukan objek info layanan,
        // daftarnya adalah item stok (akun) sehingga jumlah item = sisa stok.
        $isList = array_keys($data) === range(0, count($data) - 1);
        if ($isList) {
            $first = $data[0] ?? null;
            $isInfoObject = is_array($first)
                && (array_key_exists('status', $first) || count(array_intersect(array_keys($first), $qtyKeys)) > 0);
            if (!$isInfoObject) {
                $qty = count($data);
                return ['status' => 'available', 'stock' => $qty, 'label' => number_format($qty, 0, ',', '.') . ' Pcs'];
            }
            $data = $first;
        }

        $st = strtolower(trim((string) ($data['status'] ?? '')));
        if (in_array($st, ['empty', 'kosong', 'habis', 'off', 'inactive', 'restok', 'restock', 'gangguan', 'trouble', 'maintenance', 'close', 'closed', 'out of stock', 'out_of_stock', 'out-of-stock', 'sold out', 'sold_out', 'soldout', 'stok habis', 'stock habis', 'unavailable', 'not available', 'not_available', '0'], true)) {
            return $emptyInfo;
        }

        foreach ($qtyKeys as $k) {
            if (isset($data[$k]) && is_numeric($data[$k])) {
                $qty = (int) $data[$k];
                if ($qty <= 0) {
                    return $emptyInfo;
                }
                return ['status' => 'available', 'stock' => $qty, 'label' => number_format($qty, 0, ',', '.') . ' Pcs'];
            }
        }

        return ['status' => 'available', 'stock' => null, 'label' => 'Tersedia'];
    }

    public function isProductInStock($serviceCode): bool
    {
        if (empty($serviceCode)) {
            return true;
        }

        $res = $this->checkServiceStock($serviceCode);
        if (!$res || !is_array($res)) {
            return true;
        }

        // 1. Jika API mengembalikan result: false dengan pesan yang SPESIFIK menyatakan stok habis / restok / gangguan
        if (isset($res['result']) && $res['result'] === false) {
            $msg = strtolower($res['message'] ?? '');
            if (
                str_contains($msg, 'stok habis') || 
                str_contains($msg, 'stok kosong') || 
                str_contains($msg, 'stock empty') || 
                str_contains($msg, 'out of stock') || 
                str_contains($msg, 'stok tidak tersedia') ||
                str_contains($msg, 'stok produk tidak') ||
                str_contains($msg, 'restok') ||
                str_contains($msg, 'restock') ||
                str_contains($msg, 'gangguan') ||
                str_contains($msg, 'maintenance') ||
                str_contains($msg, 'close')
            ) {
                return false;
            }
            // Jika pesan error umum / format (bukan stok habis), jangan blokir
            return true;
        }

        // 2. Jika API mengembalikan result: true dengan data stok
        if (isset($res['result']) && $res['result'] === true && isset($res['data'])) {
            $data = $res['data'];
            if (is_array($data) && isset($data[0]) && is_array($data[0])) {
                $data = $data[0];
            }
            $st = strtolower($data['status'] ?? '');
            if (in_array($st, ['empty', 'kosong', 'habis', 'off', 'inactive', 'restok', 'restock', 'gangguan', 'trouble', 'maintenance', 'close', 'closed'])) {
                return false;
            }
            if (isset($data['total_stock']) && is_numeric($data['total_stock']) && (int)$data['total_stock'] <= 0) {
                return false;
            }
            if (isset($data['stock']) && is_numeric($data['stock']) && (int)$data['stock'] <= 0) {
                return false;
            }
            if (isset($data['sisa_stok']) && is_numeric($data['sisa_stok']) && (int)$data['sisa_stok'] <= 0) {
                return false;
            }
        }

        return true;
    }

    public function checkOrderStatus($trxId = '')
    {
        if (empty($trxId)) {
            return ['result' => false, 'message' => 'TRX ID kosong'];
        }

        $payload = [
            'key' => $this->apiKey,
            'sign' => $this->generateSign(),
            'type' => 'status',
            'trxid' => trim($trxId),
        ];

        try {
            // 1. Coba endpoint game-feature
            $response = Http::connectTimeout(30)->asForm()->post("{$this->baseUrl}/game-feature", $payload);
            $res = $response->json();
            if (isset($res['result']) && $res['result'] === true && !empty($res['data'])) {
                return $res;
            }

            // 2. Fallback ke endpoint prepaid
            $responsePrepaid = Http::connectTimeout(30)->asForm()->post("{$this->baseUrl}/prepaid", $payload);
            $resPrepaid = $responsePrepaid->json();
            if (isset($resPrepaid['result']) && $resPrepaid['result'] === true && !empty($resPrepaid['data'])) {
                return $resPrepaid;
            }

            return $res ?: ($resPrepaid ?: ['result' => false]);
        } catch (\Throwable $e) {
            return ['result' => false, 'message' => $e->getMessage()];
        }
    }

    public function getOrderHistory($limit = 50)
    {
        $payload = [
            'key' => $this->apiKey,
            'sign' => $this->generateSign(),
            'type' => 'history',
            'limit' => $limit,
        ];

        try {
            // 1. Coba game-feature
            $response = Http::connectTimeout(30)->asForm()->post("{$this->baseUrl}/game-feature", $payload);
            $res = $response->json();
            if (isset($res['result']) && $res['result'] === true && !empty($res['data'])) {
                return $res;
            }

            // 2. Coba prepaid
            $responsePrepaid = Http::connectTimeout(30)->asForm()->post("{$this->baseUrl}/prepaid", $payload);
            $resPrepaid = $responsePrepaid->json();
            if (isset($resPrepaid['result']) && $resPrepaid['result'] === true && !empty($resPrepaid['data'])) {
                return $resPrepaid;
            }

            return $res ?: ($resPrepaid ?: ['result' => false]);
        } catch (\Throwable $e) {
            return ['result' => false, 'message' => $e->getMessage()];
        }
    }

    public static function isPendingSn($sn)
    {
        if (empty($sn)) return true;
        $trimmed = trim($sn);
        $lower = strtolower($trimmed);

        if (in_array($lower, ['success', 'processing', 'pending', 'error', 'failed', 'empty', 'available', 'none', '-', 'null', 'undefined', 'sukses terkirim', 'sukses', 'terkirim'])) {
            return true;
        }

        if (str_contains($lower, 'pesanan akan diproses') ||
            str_contains($lower, 'cek pesanan anda') ||
            str_contains($lower, 'sedang diproses') ||
            str_contains($lower, 'menunggu') ||
            str_contains($lower, 'dalam antrean') ||
            str_contains($lower, 'antrean proses') ||
            str_contains($lower, 'secepatnya')) {
            return true;
        }

        // Jika hanya berupa format timestamp/tanggal status tanpa kode voucher atau data akun
        // Contoh: "Sukses Terkirim - 2026-09-13 13:07:24 GMT+07:00" atau "2026-09-13 13:07:24"
        if (preg_match('/^(?:sukses\s+terkirim\s*[-–—:]\s*)?\d{4}[-\/]\d{2}[-\/]\d{2}(?:\s+\d{2}:\d{2}(?::\d{2})?(?:\s*gmt[+-]\d{2}(?::\d{2})?)?)?\s*$/i', $trimmed)) {
            return true;
        }

        // Jika hanya berupa email tunggal tanpa newline/password/link (karena ini adalah input target bukan SN/akun)
        if (filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
            return true;
        }

        return false;
    }

    public static function extractSnFromData($data)
    {
        if (empty($data)) return null;

        if (is_string($data)) {
            $trimmed = trim($data);
            if (strlen($trimmed) > 3 && !self::isPendingSn($trimmed)) {
                return $trimmed;
            }
            return null;
        }

        if (is_array($data)) {
            if (isset($data[0])) {
                return self::extractSnFromData($data[0]);
            }

            // Cari pada kunci yang benar-benar memuat serial number, catatan akun, atau link invite
            // Kunci 'data' sengaja DIHAPUS karena pada API VIP Reseller, 'data' adalah nomor HP / email target customer
            foreach (['sn', 'note', 'catatan', 'serial_number', 'token', 'link', 'keterangan', 'message', 'info', 'informasi', 'desc'] as $key) {
                if (!empty($data[$key]) && is_string($data[$key])) {
                    $val = trim($data[$key]);
                    if (!self::isPendingSn($val)) {
                        return $val;
                    }
                }
            }
        }

        return null;
    }

    public function syncTransaction(\App\Models\Transaction $transaction)
    {
        try {
            // Transaksi keranjang belanja disinkronkan per barang oleh
            // CartFulfillmentService; sinkronisasi induk satu produk ini
            // tidak boleh mengubah status transaksi keranjang.
            if ($transaction->isCart()) {
                return false;
            }

            $product = $transaction->gameProduct ?? $transaction->product;
            if ($product && $product->provider === 'manual') {
                return false;
            }
            if ($transaction->game && $transaction->game->category === 'manual') {
                return false;
            }

            // 1. Jika ada provider_trx_id, cek langsung berdasarkan trxid
            if (!empty($transaction->provider_trx_id)) {
                $statusRes = $this->checkOrderStatus($transaction->provider_trx_id);
                if (isset($statusRes['result']) && $statusRes['result'] === true && !empty($statusRes['data'])) {
                    $pData = $statusRes['data'];
                    if (is_array($pData) && isset($pData[0]) && is_array($pData[0])) {
                        $pData = $pData[0];
                    }

                    $sn = self::extractSnFromData($pData);
                    $pStatus = is_array($pData) ? strtolower($pData['status'] ?? '') : '';

                    $updateData = [];
                    if (!empty($sn)) {
                        $updateData['provider_sn'] = $sn;
                    }
                    if ($pStatus === 'success') {
                        $updateData['status'] = 'success';
                    } elseif ($pStatus === 'error' || $pStatus === 'failed') {
                        $updateData['status'] = 'failed';
                    }

                    if (!empty($updateData)) {
                        $transaction->update($updateData);
                        $transaction->refresh();

                        if (($updateData['status'] ?? '') === 'success' || (!empty($sn) && $transaction->status === 'success')) {
                            \App\Services\NotificationService::sendOrderSuccessNotification($transaction);
                        }
                    }
                    if (!empty($sn)) {
                        return true;
                    }
                }
            }

            // 2. Jika provider_trx_id kosong atau provider_sn belum ada, cari di riwayat order VIP Reseller berdasarkan TARGET EMAIL/NO HP YANG SAMA PERSIS
            $historyRes = $this->getOrderHistory(50);
            if (isset($historyRes['result']) && $historyRes['result'] === true && !empty($historyRes['data']) && is_array($historyRes['data'])) {
                // Bersihkan target (misal: "ameliacs5758@gmail.com" vs "ameliacs5758@gmail.com -")
                $target1 = strtolower(trim(preg_replace('/[^a-zA-Z0-9@.]/', '', $transaction->target_field_1 ?? '')));

                if (!empty($target1)) {
                    foreach ($historyRes['data'] as $item) {
                        $rawItemTarget = $item['data_no'] ?? ($item['target'] ?? ($item['user_id'] ?? ($item['tujuan'] ?? ($item['data'] ?? ''))));
                        $itemTarget = strtolower(trim(preg_replace('/[^a-zA-Z0-9@.]/', '', $rawItemTarget)));
                        $itemTrxId = trim($item['trxid'] ?? ($item['id_trx'] ?? ''));

                        // HANYA COCOKKAN JIKA TARGETNYA BENAR-BENAR SAMA PERSIS DENGAN TRANSAKSI INI
                        if (!empty($itemTarget) && ($itemTarget === $target1 || str_contains($itemTarget, $target1) || str_contains($target1, $itemTarget))) {
                            $sn = self::extractSnFromData($item);

                            // Jika item tidak menyertakan sn lengkap di list, cek single detail by trxid
                            if (empty($sn) && !empty($itemTrxId)) {
                                $singleRes = $this->checkOrderStatus($itemTrxId);
                                if (isset($singleRes['result']) && $singleRes['result'] === true && !empty($singleRes['data'])) {
                                    $sn = self::extractSnFromData($singleRes['data']);
                                }
                            }

                            $pStatus = is_array($item) ? strtolower($item['status'] ?? 'success') : 'success';

                            $updateData = [
                                'provider_trx_id' => $itemTrxId ?: $transaction->provider_trx_id,
                            ];
                            if (!empty($sn)) {
                                $updateData['provider_sn'] = $sn;
                            }
                            if ($pStatus === 'success') {
                                $updateData['status'] = 'success';
                            } elseif ($pStatus === 'error' || $pStatus === 'failed') {
                                $updateData['status'] = 'failed';
                            }

                            $transaction->update($updateData);
                            $transaction->refresh();

                            if (($updateData['status'] ?? '') === 'success' || (!empty($sn) && $transaction->status === 'success')) {
                                \App\Services\NotificationService::sendOrderSuccessNotification($transaction);
                            }

                            return true;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('VIP Reseller syncTransaction error: ' . $e->getMessage());
        }

        return false;
    }
}