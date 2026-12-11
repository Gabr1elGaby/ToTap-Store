<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\FintarService;
use App\Services\NotificationService;
use App\Services\VipResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FintarWebhookController extends Controller
{
    /**
     * Handle incoming webhook notification from Fintar.
     */
    public function handle(Request $request)
    {
        $rawBody = $request->getContent();
        $signatureHeader = $request->header('Fintar-Signature') ?? $request->header('fintar-signature');

        Log::info('Fintar Webhook Received:', [
            'headers' => [
                'fintar-signature' => $signatureHeader,
                'fintar-event-id'  => $request->header('Fintar-Event-Id'),
            ],
            'payload' => $request->all(),
        ]);

        // Verifikasi Signature Keamanan Fintar
        $fintar = app(FintarService::class);
        if (!$fintar->verifyWebhookSignature($rawBody, $signatureHeader)) {
            Log::warning('Fintar Webhook: Invalid signature', [
                'signature_received' => $signatureHeader,
            ]);
            // Jika signature gagal, kembalikan 401 Unauthorized
            return response()->json(['success' => false, 'message' => 'Invalid webhook signature'], 401);
        }

        $payload = $request->all();
        $eventType = $payload['type'] ?? '';
        $data = $payload['data'] ?? [];
        $externalId = $data['external_id'] ?? null;
        $status = strtolower($data['status'] ?? '');
        $amount = (int) ($data['amount'] ?? 0);

        if (empty($externalId)) {
            Log::warning('Fintar Webhook: Missing external_id in payload');
            return response()->json(['success' => false, 'message' => 'Missing external_id'], 400);
        }

        // Hanya proses pembayaran yang statusnya lunas (payment.paid atau succeeded)
        $isPaid = ($eventType === 'payment.paid') || in_array($status, ['succeeded', 'paid', 'success']);
        if (!$isPaid) {
            Log::info("Fintar Webhook: Event {$eventType} with status {$status} ignored.");
            return response()->json(['success' => true, 'message' => 'Event ignored']);
        }

        // 1. Cek Transaksi Top Up Game / Aplikasi Premium
        $transaction = Transaction::with(['game', 'gameProduct', 'user'])
            ->where('id', $externalId)
            ->first();

        if ($transaction) {
            return $this->processTransaction($transaction, $amount, $data);
        }

        // 2. Cek Transaksi Deposit Saldo
        $deposit = Deposit::with('user')
            ->where('id', $externalId)
            ->first();

        if ($deposit) {
            return $this->processDeposit($deposit, $amount, $data);
        }

        // 3. Cek Pembayaran CV (external_id format: CV-<id>)
        if (str_starts_with($externalId, 'CV-')) {
            $cvId = (int) substr($externalId, 3);
            $cv = DB::table('cvs')->where('id', $cvId)->first();

            if ($cv) {
                if ($cv->status !== 'PAID') {
                    DB::table('cvs')->where('id', $cvId)->update([
                        'status' => 'PAID',
                        'updated_at' => now(),
                    ]);
                }
                Log::info("Fintar Webhook: CV #{$cvId} marked as PAID.");
                return response()->json(['success' => true, 'type' => 'cv', 'message' => 'CV marked as paid']);
            }
        }

        // 4. Cek Transaksi Order Software / Lisensi POS
        $order = Order::where('order_number', $externalId)
            ->orWhere('id', $externalId)
            ->first();

        if ($order) {
            $this->activateOrder($order);
            Log::info("Fintar Webhook: Order software #{$order->order_number} activated via Fintar payment.");
            return response()->json(['success' => true, 'message' => 'Order marked as paid']);
        }

        Log::warning("Fintar Webhook: No matching transaction, deposit, or order for external_id: {$externalId}");
        return response()->json(['success' => true, 'message' => 'No matching entity, acknowledged']);
    }

    /**
     * Aktivasi order software setelah pembayaran Fintar terverifikasi:
     * menandai order PAID dan menjalankan pembuatan langganan serta
     * provisioning yang sama seperti webhook pembayaran sebelumnya.
     */
    public function activateOrder(Order $order): void
    {
        if ($order->payment_status === 'PAID') {
            return;
        }

        $payload = [
            'order_id' => $order->order_number,
            'transaction_status' => 'settlement',
            'transaction_id' => $order->gateway_transaction_id ?? ('FINTAR-' . $order->order_number),
            'gross_amount' => $order->amount,
            'payment_type' => 'qris',
            'signature_key' => hash('sha512', $order->order_number . '200' . $order->amount . env('PAYMENT_GATEWAY_SECRET', 'secret')),
        ];

        $webhookRequest = \Illuminate\Http\Request::create('/api/payment/webhook', 'POST', $payload);
        (new \App\Http\Controllers\Api\WebhookController())->handle($webhookRequest);
    }

    /**
     * Proses transaksi Top Up Game / Aplikasi & Eksekusi Otomatis ke VIP Reseller
     */
    protected function processTransaction(Transaction $transaction, int $amount, array $data)
    {
        if (strtolower($transaction->status) === 'cancelled') {
            Log::warning("Fintar Webhook: Payment received for CANCELLED transaction {$transaction->id}; automatic processing skipped, needs manual review.");
            return response()->json(['success' => true, 'message' => 'Transaction cancelled, skipped']);
        }

        if (in_array(strtolower($transaction->status), ['success', 'completed'])) {
            Log::info("Fintar Webhook: Transaction {$transaction->id} already processed previously.");
            return response()->json(['success' => true, 'message' => 'Already processed']);
        }

        $previousStatus = strtolower((string) $transaction->status);

        DB::beginTransaction();
        try {
            $transaction->update([
                'status'          => 'processing',
                'provider_status' => 'payment_received_fintar',
            ]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Fintar Webhook: Error updating transaction status: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Database error'], 500);
        }

        // KERANJANG BELANJA: tiap barang dikirim sendiri sendiri oleh
        // CartFulfillmentService (termasuk refund per barang dan komisi
        // reseller per barang). Jalur satu produk di bawah dilewati.
        if ($transaction->isCart()) {
            try {
                \App\Services\CartFulfillmentService::fulfill($transaction->fresh());
            } catch (\Throwable $e) {
                Log::error('Fintar Webhook: Cart Fulfillment Error: ' . $e->getMessage());
            }

            if ($previousStatus === 'pending') {
                try {
                    NotificationService::sendAdminPaymentReceivedNotification($transaction->fresh(), 'transaction');
                } catch (\Throwable $e) {}
            }

            Log::info("Fintar Webhook: Cart transaction {$transaction->id} processed.");

            return response()->json([
                'success'  => true,
                'type'     => 'transaction',
                'order_id' => $transaction->id,
                'status'   => $transaction->fresh()->status,
                'message'  => 'Payment verified and transaction processed automatically.',
            ]);
        }

        // EKSEKUSI OTOMATIS: Fulfill Manual Stok atau Tembak API VIP Reseller
        try {
            $product = $transaction->gameProduct ?? $transaction->product;
            $game = $transaction->game;

            if ($product) {
                // A. Produk Manual (Akun Canva, Muse.ai, Netflix, dsb)
                if ($product->provider === 'manual' || ($game && $game->category === 'manual')) {
                    \App\Models\GameProductStock::fulfillManualStock($transaction);
                    Log::info("Fintar Webhook: Manual stock allocated for transaction {$transaction->id}");
                } else {
                    // B. Produk Otomatis: Tembak Langsung ke API VIP Reseller
                    $vipService = app(VipResellerService::class);
                    if (method_exists($vipService, 'order')) {
                        $orderRes = $vipService->order(
                            $product->product_code,
                            $transaction->target_field_1,
                            $transaction->target_field_2,
                            $transaction->id
                        );
                    } else {
                        $orderRes = $vipService->createOrder(
                            $product->product_code,
                            $transaction->target_field_1,
                            $transaction->target_field_2 ?? ''
                        );
                    }

                    Log::info('Fintar Webhook: VIP Reseller Order Response:', ['orderRes' => $orderRes]);

                    if (isset($orderRes['result']) && $orderRes['result'] === true) {
                        $pData = $orderRes['data'] ?? [];
                        $trxId = $pData['trxid'] ?? ($pData['id'] ?? null);
                        $sn = VipResellerService::extractSnFromData($pData);

                        $transaction->update([
                            'status'          => 'success',
                            'provider_trx_id' => $trxId,
                            'provider_sn'     => $sn,
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('Fintar Webhook: Fulfillment Error: ' . $e->getMessage());
        }

        // Kirim Notifikasi Pembayaran ke Admin
        try {
            NotificationService::sendAdminPaymentReceivedNotification($transaction->fresh(), 'transaction');
        } catch (\Throwable $e) {}

        Log::info("Fintar Webhook: Transaction {$transaction->id} successfully fulfilled and confirmed.");

        \App\Helpers\ResellerHelper::creditForTransaction($transaction->fresh());

        return response()->json([
            'success'  => true,
            'type'     => 'transaction',
            'order_id' => $transaction->id,
            'status'   => $transaction->fresh()->status,
            'message'  => 'Payment verified and transaction processed automatically.',
        ]);
    }

    /**
     * Proses Deposit Saldo User
     */
    protected function processDeposit(Deposit $deposit, int $amount, array $data)
    {
        if (strtolower($deposit->status) === 'success') {
            return response()->json(['success' => true, 'message' => 'Deposit already credited']);
        }

        DB::beginTransaction();
        try {
            $deposit->update([
                'status' => 'success',
            ]);

            $user = $deposit->user;
            if ($user) {
                $user->increment('balance', $deposit->amount);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Fintar Webhook: Error crediting deposit: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Deposit error'], 500);
        }

        Log::info("Fintar Webhook: Deposit {$deposit->id} credited successfully.");

        return response()->json([
            'success'    => true,
            'type'       => 'deposit',
            'deposit_id' => $deposit->id,
            'amount'     => $deposit->amount,
            'message'    => 'Deposit successfully credited.',
        ]);
    }
}
