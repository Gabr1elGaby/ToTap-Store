<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FintarService
{
    protected string $apiKey;
    protected string $webhookSecret;
    protected string $baseUrl;

    public function __construct()
    {
        // Kunci wajib dari .env. Bila belum terisi, gunakan string kosong agar
        // tidak meledak menjadi TypeError 500; pemakaian kunci kosong ditolak
        // secara terkendali di createTransaction dan verifyWebhookSignature.
        $this->apiKey = (string) (config('services.fintar.api_key', env('FINTAR_API_KEY')) ?? '');
        $this->webhookSecret = (string) (config('services.fintar.webhook_secret', env('FINTAR_WEBHOOK_SECRET')) ?? '');
        $this->baseUrl = (string) (config('services.fintar.base_url', env('FINTAR_BASE_URL', 'https://api.fintar.id/v1')) ?? 'https://api.fintar.id/v1');
    }

    /**
     * Buat transaksi QRIS Dinamis di Fintar.
     */
    public function createTransaction(array $params): array
    {
        if ($this->apiKey === '') {
            Log::error('Fintar createTransaction dibatalkan: FINTAR_API_KEY belum diatur di .env hosting.');
            return [
                'success' => false,
                'message' => 'Konfigurasi pembayaran belum lengkap. Silakan hubungi Admin ToTap Store.',
            ];
        }

        $orderId = (string) ($params['external_id'] ?? ('TRX-' . time()));
        $amount = (int) ($params['amount'] ?? 0);
        $productName = substr((string) ($params['product_name'] ?? 'Top Up Produk Digital'), 0, 100);
        $customerName = substr((string) ($params['customer_name'] ?? 'Pelanggan ToTap'), 0, 50);
        $customerEmail = filter_var($params['customer_email'] ?? '', FILTER_VALIDATE_EMAIL) ? $params['customer_email'] : 'customer@totapstore.com';
        $returnUrl = $params['return_url'] ?? ('https://totapstore.com/topup/checkout/' . $orderId);
        if (!str_starts_with($returnUrl, 'https://')) {
            $returnUrl = preg_replace('/^http:\/\//i', 'https://', $returnUrl);
            if (!str_starts_with($returnUrl, 'https://')) {
                $returnUrl = 'https://totapstore.com/topup/checkout/' . $orderId;
            }
        }

        $payload = [
            'order_items' => [
                [
                    'name'     => $productName,
                    'price'    => $amount,
                    'quantity' => 1,
                ]
            ],
            'external_id' => $orderId,
            'expires_in_minutes' => 1440,
            'return_url'  => $returnUrl,
            'customer'    => [
                'name'  => $customerName,
                'email' => $customerEmail,
            ],
        ];

        // Minta metode QRIS secara eksplisit, meniru pola Virtual Account
        // yang mengirim payment_methods dan menerima data pembayaran
        // tertanam. Tanpa ini Fintar kini hanya memberi checkout_url
        // halaman pembayaran tanpa qr_string, sehingga QR tidak bisa
        // ditampilkan di invoice toko.
        $payloadQris = $payload;
        $payloadQris['payment_methods'] = ['qris'];

        $sendRequest = function (array $body, string $idempotencyKey) {
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'Authorization'   => 'Bearer ' . $this->apiKey,
                    'Content-Type'    => 'application/json',
                    'Idempotency-Key' => $idempotencyKey,
                ])
                ->post("{$this->baseUrl}/transactions", $body);

            return [$response->json(), $response->status()];
        };

        try {
            [$result, $statusCode] = $sendRequest($payloadQris, 'fintar_' . md5($orderId . '_' . $amount . '_qris'));

            // Bila permintaan eksplisit ditolak Fintar, ulangi sekali
            // dengan payload lama agar checkout tidak ikut tumbang.
            if (!($statusCode >= 200 && $statusCode < 300 && isset($result['id']))) {
                Log::warning('Fintar createTransaction payment_methods qris ditolak, mengulang payload lama: ' . json_encode($result));
                [$result, $statusCode] = $sendRequest($payload, 'fintar_' . md5($orderId . '_' . $amount));
            }

            if ($statusCode >= 200 && $statusCode < 300 && isset($result['id'])) {
                $qrString = $result['payment']['qr_string'] ?? null;
                $checkoutUrl = $result['checkout_url'] ?? null;
                $qrUrl = $qrString ? 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($qrString) : null;

                return [
                    'success'      => true,
                    'id'           => $result['id'],
                    'status'       => $result['status'] ?? 'pending',
                    'amount'       => $result['amount'] ?? $amount,
                    'expires_at'   => $result['expires_at'] ?? null,
                    'qr_string'    => $qrString,
                    'qr_url'       => $qrUrl,
                    'checkout_url' => $checkoutUrl,
                    'raw'          => $result,
                ];
            }

            Log::error('Fintar createTransaction failed: ' . json_encode($result));
            return [
                'success' => false,
                'message' => $result['message'] ?? 'Gagal membuat transaksi di Fintar',
                'raw'     => $result,
            ];
        } catch (\Throwable $e) {
            Log::error('Fintar createTransaction Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Kode bank Virtual Account Fintar beserta nama tampilannya.
     */
    public const VA_BANKS = [
        'va_bri' => 'BRI',
        'va_bni' => 'BNI',
        'va_mandiri' => 'Mandiri',
        'va_permata' => 'Permata',
        'va_cimb' => 'CIMB Niaga',
        'va_danamon' => 'Danamon',
        'va_maybank' => 'Maybank',
    ];

    /**
     * Buat transaksi Virtual Account di Fintar untuk satu bank pilihan pembeli.
     * Respons sukses membawa nomor VA pada payment.payment_code.
     */
    public function createVaTransaction(array $params): array
    {
        if ($this->apiKey === '') {
            Log::error('Fintar createVaTransaction dibatalkan: FINTAR_API_KEY belum diatur di .env hosting.');
            return [
                'success' => false,
                'message' => 'Konfigurasi pembayaran belum lengkap. Silakan hubungi Admin ToTap Store.',
            ];
        }

        $bankCode = (string) ($params['bank_code'] ?? '');
        if (!isset(self::VA_BANKS[$bankCode])) {
            return ['success' => false, 'message' => 'Bank Virtual Account tidak dikenal.'];
        }

        $orderId = (string) ($params['external_id'] ?? ('TRX-' . time()));
        $amount = (int) ($params['amount'] ?? 0);
        $productName = substr((string) ($params['product_name'] ?? 'Top Up Produk Digital'), 0, 100);

        // Bank hanya menerima nama huruf Latin: buang karakter lain dan
        // rapikan spasi, karena nama ini tampil di layar transfer pembeli.
        $customerName = preg_replace('/[^A-Za-z0-9 ]+/', ' ', (string) ($params['customer_name'] ?? ''));
        $customerName = trim(preg_replace('/\s+/', ' ', $customerName));
        if ($customerName === '') {
            $customerName = 'Pelanggan ToTap';
        }
        $customerName = substr($customerName, 0, 50);

        $customerEmail = filter_var($params['customer_email'] ?? '', FILTER_VALIDATE_EMAIL) ? $params['customer_email'] : 'customer@totapstore.com';
        $returnUrl = $params['return_url'] ?? ('https://totapstore.com/topup/checkout/' . $orderId);
        if (!str_starts_with($returnUrl, 'https://')) {
            $returnUrl = preg_replace('/^http:\/\//i', 'https://', $returnUrl);
            if (!str_starts_with($returnUrl, 'https://')) {
                $returnUrl = 'https://totapstore.com/topup/checkout/' . $orderId;
            }
        }

        $payload = [
            'order_items' => [
                [
                    'name'     => $productName,
                    'price'    => $amount,
                    'quantity' => 1,
                ]
            ],
            'external_id' => $orderId,
            'expires_in_minutes' => 1440,
            'return_url'  => $returnUrl,
            'customer'    => [
                'name'  => $customerName,
                'email' => $customerEmail,
            ],
            'payment_methods' => [$bankCode],
        ];

        // Di atas Rp1.000.000 Fintar mewajibkan lima kolom tambahan untuk VA.
        if ($amount > 1000000) {
            $description = $productName;
            if (strlen($description) < 10) {
                $description .= ' - ToTap Store';
            }
            $payload['delivery_date'] = now('Asia/Jakarta')->format('Y-m-d');
            $payload['description'] = $description;
            $payload['delivery_terms_shown'] = true;
        }

        try {
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'Authorization'   => 'Bearer ' . $this->apiKey,
                    'Content-Type'    => 'application/json',
                    'Idempotency-Key' => 'fintar_va_' . md5($orderId . '_' . $amount . '_' . $bankCode),
                ])
                ->post("{$this->baseUrl}/transactions", $payload);

            $result = $response->json();
            $statusCode = $response->status();

            if ($statusCode >= 200 && $statusCode < 300 && isset($result['id'])) {
                $payment = $result['payment'] ?? [];

                return [
                    'success'       => true,
                    'id'            => $result['id'],
                    'status'        => $result['status'] ?? 'pending',
                    'amount'        => $result['amount'] ?? $amount,
                    'expires_at'    => $result['expires_at'] ?? null,
                    'va_code'       => $payment['payment_code'] ?? null,
                    // display_name Fintar berbentuk "BRI Virtual Account": buang
                    // akhiran itu agar tidak dobel dengan label di halaman.
                    'va_bank_name'  => trim(str_ireplace('Virtual Account', '', (string) ($payment['display_name'] ?? ''))) ?: self::VA_BANKS[$bankCode],
                    'instructions'  => $payment['instructions'] ?? null,
                    'checkout_url'  => $result['checkout_url'] ?? null,
                    'raw'           => $result,
                ];
            }

            Log::error('Fintar createVaTransaction failed: ' . json_encode($result));
            return [
                'success' => false,
                'message' => $result['message'] ?? 'Gagal membuat Virtual Account di Fintar',
                'raw'     => $result,
            ];
        } catch (\Throwable $e) {
            Log::error('Fintar createVaTransaction Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Cek status transaksi langsung ke API Fintar.
     */
    public function checkTransaction(string $transactionId): array
    {
        try {
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type'  => 'application/json',
                ])
                ->get("{$this->baseUrl}/transactions/{$transactionId}");

            $result = $response->json();
            $statusCode = $response->status();

            if ($statusCode >= 200 && $statusCode < 300) {
                $status = strtolower($result['status'] ?? 'pending');
                $isPaid = in_array($status, ['paid', 'succeeded', 'success']);

                return [
                    'success' => true,
                    'is_paid' => $isPaid,
                    'status'  => $status,
                    'data'    => $result,
                ];
            }

            return [
                'success' => false,
                'is_paid' => false,
                'status'  => 'unknown',
                'raw'     => $result,
            ];
        } catch (\Throwable $e) {
            Log::error('Fintar checkTransaction Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'is_paid' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verifikasi Signature Webhook HMAC-SHA256 dari Fintar.
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        if (empty($signatureHeader) || empty($this->webhookSecret)) {
            return false;
        }

        // Fintar format bisa 't=...,v1=...' atau raw hex signature
        if (str_contains($signatureHeader, 'v1=')) {
            preg_match('/t=([0-9]+)/', $signatureHeader, $mTime);
            preg_match('/v1=([a-zA-Z0-9]+)/', $signatureHeader, $mSig);

            $timestamp = $mTime[1] ?? '';
            $actualSignature = $mSig[1] ?? '';

            if (empty($timestamp) || empty($actualSignature)) {
                return false;
            }

            $expected = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $this->webhookSecret);
            return hash_equals($expected, $actualSignature);
        }

        // Simple raw HMAC-SHA256
        $expected = hash_hmac('sha256', $rawBody, $this->webhookSecret);
        return hash_equals($expected, $signatureHeader);
    }
}
