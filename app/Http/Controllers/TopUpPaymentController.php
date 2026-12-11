<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\DuitkuService;
use App\Services\TripayService;
use App\Services\VipResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TopUpPaymentController extends Controller
{
    public function show($id)
    {
        $transaction = Transaction::with(['game', 'gameProduct'])
            ->where('id', $id)
            ->firstOrFail();

        // KERANJANG BELANJA: penuhi/sinkronkan tiap barang, lalu tampilkan
        // rincian barangnya di invoice. Jalur satu produk dilewati.
        $cartItems = collect();
        if ($transaction->isCart()) {
            if (in_array(strtolower($transaction->status), ['processing', 'paid', 'success'])) {
                \App\Services\CartFulfillmentService::fulfill($transaction);
                $transaction->refresh();
            }
            \App\Models\TransactionItem::ensureSchema();
            $cartItems = \App\Models\TransactionItem::where('transaction_id', $transaction->id)
                ->orderBy('id')
                ->get();
            return view('topup.checkout', compact('transaction', 'cartItems'));
        }

        // Jika produk manual: hanya alokasikan stok jika statusnya SUDAH DIBAYAR/LUNAS (processing/paid)
        $prod = $transaction->gameProduct ?? $transaction->product;
        if ($prod && ($prod->provider === 'manual' || ($transaction->game && $transaction->game->category === 'manual'))) {
            if (in_array(strtolower($transaction->status), ['processing', 'paid', 'success']) && (empty($transaction->provider_sn) || VipResellerService::isPendingSn($transaction->provider_sn))) {
                \App\Models\GameProductStock::fulfillManualStock($transaction);
                $transaction->refresh();
            }
        } else {
            // Untuk produk provider otomatis: tarik data SN/voucher terbaru dari VIP Reseller secara real-time
            if (empty($transaction->provider_sn) || VipResellerService::isPendingSn($transaction->provider_sn) || $transaction->status === 'processing') {
                try {
                    $vipService = app(VipResellerService::class);
                    $vipService->syncTransaction($transaction);
                } catch (\Throwable $e) {
                    Log::warning('Auto sync provider_sn on checkout view failed: ' . $e->getMessage());
                }
            }
        }

        return view('topup.checkout', compact('transaction', 'cartItems'));
    }

    public function cancel(Request $request, $id)
    {
        $transaction = Transaction::where('id', $id)->firstOrFail();

        if (strtolower($transaction->status) !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Pesanan ini sudah tidak dapat dibatalkan.'], 422);
        }

        if ($transaction->user_id && auth()->check() && (int) auth()->id() !== (int) $transaction->user_id) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak membatalkan pesanan ini.'], 403);
        }

        $transaction->update(['status' => 'cancelled']);

        return response()->json(['success' => true, 'message' => 'Pesanan berhasil dibatalkan.']);
    }

    public function verify($id)
    {
        $transaction = Transaction::with(['game', 'gameProduct'])
            ->where('id', $id)
            ->firstOrFail();
        $paymentData = json_decode($transaction->snap_token, true);

        // KERANJANG BELANJA: verifikasi dan pemenuhan per barang.
        if ($transaction->isCart()) {
            $statusLower = strtolower((string) $transaction->status);

            if (in_array($statusLower, ['success', 'paid', 'processing', 'completed'])) {
                \App\Services\CartFulfillmentService::fulfill($transaction);
                $transaction->refresh();
                return response()->json(['success' => true, 'status' => $transaction->status, 'message' => 'Pembayaran Berhasil!']);
            }

            if ($statusLower === 'cancelled') {
                return response()->json(['success' => false, 'status' => 'cancelled', 'message' => 'Transaksi ini sudah dibatalkan.']);
            }

            $fintarId = $paymentData['fintar_id'] ?? null;
            if (($paymentData['gateway'] ?? '') === 'fintar' || !empty($fintarId)) {
                $fintar = app(\App\Services\FintarService::class);
                $checkRes = $fintar->checkTransaction($fintarId ?: $transaction->id);

                if (!empty($checkRes['is_paid'])) {
                    $transaction->update(['status' => 'processing']);
                    try {
                        \App\Services\CartFulfillmentService::fulfill($transaction->fresh());
                        \App\Services\NotificationService::sendAdminPaymentReceivedNotification($transaction->fresh(), 'transaction');
                    } catch (\Throwable $e) {
                        Log::error('Fintar Verify Cart Fulfillment Error: ' . $e->getMessage());
                    }
                    return response()->json(['success' => true, 'status' => 'processing', 'message' => 'Pembayaran Berhasil & Pesanan Sedang Diproses!']);
                }
            }

            return response()->json(['success' => false, 'message' => 'Pembayaran belum terdeteksi. Silakan selesaikan pembayaran terlebih dahulu.']);
        }

        if (in_array(strtolower($transaction->status), ['success', 'paid', 'processing', 'completed'])) {
            $prod = $transaction->gameProduct ?? $transaction->product;
            if ($prod && ($prod->provider === 'manual' || ($transaction->game && $transaction->game->category === 'manual'))) {
                if (empty($transaction->provider_sn) || VipResellerService::isPendingSn($transaction->provider_sn)) {
                    \App\Models\GameProductStock::fulfillManualStock($transaction);
                    $transaction->refresh();
                }
            }
            \App\Helpers\ResellerHelper::creditForTransaction($transaction->fresh());
            return response()->json(['success' => true, 'status' => $transaction->status, 'message' => 'Pembayaran Berhasil!']);
        }

        if (strtolower($transaction->status) === 'cancelled') {
            return response()->json(['success' => false, 'status' => 'cancelled', 'message' => 'Transaksi ini sudah dibatalkan.']);
        }

        // 0. Verifikasi via Fintar Payment Gateway
        $fintarId = $paymentData['fintar_id'] ?? null;
        if (($paymentData['gateway'] ?? '') === 'fintar' || !empty($fintarId)) {
            $fintar = app(\App\Services\FintarService::class);
            $checkRes = $fintar->checkTransaction($fintarId ?: $transaction->id);

            if (!empty($checkRes['is_paid'])) {
                $transaction->update([
                    'status' => 'processing',
                ]);

                // Eksekusi otomatis ke VIP Reseller / Fulfill Manual Stok
                try {
                    $product = $transaction->gameProduct ?? $transaction->product;
                    $game = $transaction->game;
                    if ($product) {
                        if ($product->provider === 'manual' || ($game && $game->category === 'manual')) {
                            \App\Models\GameProductStock::fulfillManualStock($transaction);
                        } else {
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
                    \App\Services\NotificationService::sendAdminPaymentReceivedNotification($transaction->fresh(), 'transaction');
                } catch (\Throwable $e) {
                    Log::error('Fintar Verify Auto-Fulfillment Error: ' . $e->getMessage());
                }

                \App\Helpers\ResellerHelper::creditForTransaction($transaction->fresh());
                return response()->json(['success' => true, 'status' => 'processing', 'message' => 'Pembayaran Berhasil & Pesanan Sedang Diproses!']);
            }
        }

        // 1. Verifikasi via Duitku
        if (isset($paymentData['gateway']) && $paymentData['gateway'] === 'duitku') {
            $duitku = app(DuitkuService::class);
            $detail = $duitku->checkTransaction($transaction->id);
            
            if (isset($detail['statusCode']) && $detail['statusCode'] == '00') {
                $transaction->update([
                    'status' => 'processing',
                ]);

                // Eksekusi otomatis ke VIP Reseller
                try {
                    $product = $transaction->gameProduct;
                    $game = $transaction->game;
                    if ($product && $game) {
                        if ($product->provider === 'manual') {
                            \App\Models\GameProductStock::fulfillManualStock($transaction);
                        } else {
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

                            if (isset($orderRes['result']) && $orderRes['result'] === true) {
                                $pData = $orderRes['data'] ?? [];
                                $trxId = $pData['trxid'] ?? ($pData['id'] ?? null);
                                $sn = VipResellerService::extractSnFromData($pData);
                                $transaction->update([
                                    'status' => 'success',
                                    'provider_trx_id' => $trxId,
                                    'provider_sn' => $sn,
                                ]);
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Duitku Verify Auto-Fulfillment Error: ' . $e->getMessage());
                }

                return response()->json(['success' => true, 'message' => 'Pembayaran Berhasil & Pesanan Sedang Diproses!']);
            }
        }

        // 2. Verifikasi via TriPay (Fallback)
        if (isset($paymentData['gateway']) && $paymentData['gateway'] === 'tripay' && !empty($paymentData['reference'])) {
            $tripay = app(TripayService::class);
            $detail = $tripay->getTransactionDetail($paymentData['reference']);
            
            if (isset($detail['success']) && $detail['success'] === true && isset($detail['data']['status'])) {
                $status = strtoupper($detail['data']['status']);
                if ($status === 'PAID') {
                    $transaction->update([
                        'status' => 'processing',
                    ]);

                    try {
                        $product = $transaction->gameProduct;
                        $game = $transaction->game;
                        if ($product && $game) {
                            if ($product->provider === 'manual') {
                                \App\Models\GameProductStock::fulfillManualStock($transaction);
                            } else {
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

                                if (isset($orderRes['result']) && $orderRes['result'] === true) {
                                    $pData = $orderRes['data'] ?? [];
                                    $trxId = $pData['trxid'] ?? ($pData['id'] ?? null);
                                    $sn = VipResellerService::extractSnFromData($pData);
                                    $transaction->update([
                                        'status' => 'success',
                                        'provider_trx_id' => $trxId,
                                        'provider_sn' => $sn,
                                    ]);
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        Log::error('TriPay Verify Auto-Fulfillment Error: ' . $e->getMessage());
                    }

                    return response()->json(['success' => true, 'message' => 'Pembayaran Berhasil & Pesanan Sedang Diproses!']);
                }
            }
        }

        return response()->json(['success' => false, 'message' => 'Pembayaran belum terdeteksi. Silakan selesaikan pembayaran terlebih dahulu.']);
    }
}
