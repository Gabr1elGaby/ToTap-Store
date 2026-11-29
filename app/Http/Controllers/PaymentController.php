<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Order;
use App\Services\FintarService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function page($order_number)
    {
        $order = Order::where('order_number', $order_number)->firstOrFail();

        $qrString = null;

        // Biaya QRIS Fintar dibebankan ke pembeli (gross up).
        $qrisFeeCalc = \App\Helpers\QrisFeeHelper::grossUp((int) $order->amount);
        $qrisFee = $qrisFeeCalc['fee'];
        $payTotal = $qrisFeeCalc['total'];

        if ($order->payment_status === 'PENDING') {
            $cacheKey = 'order_fintar_qr_v2_' . $order->order_number;
            $cached = Cache::get($cacheKey);

            if (!empty($cached['qr_string'])) {
                $qrString = $cached['qr_string'];
            } else {
                // Satu-satunya gateway QRIS adalah Fintar.
                $fintar = app(FintarService::class);
                $fintarRes = $fintar->createTransaction([
                    'external_id'    => $order->order_number,
                    'amount'         => $payTotal,
                    'product_name'   => ($order->product->name ?? 'Software') . ' - ' . ($order->plan->name ?? 'Paket'),
                    'customer_name'  => $order->user->name ?? 'Pelanggan ToTap',
                    'customer_email' => $order->user->email ?? 'customer@totapstore.com',
                    'return_url'     => 'https://totapstore.com/payment/' . $order->order_number,
                ]);

                if (!empty($fintarRes['success']) && !empty($fintarRes['qr_string'])) {
                    $qrString = $fintarRes['qr_string'];
                    $order->update([
                        'gateway' => 'fintar',
                        'gateway_transaction_id' => $fintarRes['id'] ?? null,
                    ]);
                    Cache::put($cacheKey, [
                        'fintar_id' => $fintarRes['id'] ?? null,
                        'qr_string' => $qrString,
                    ], now()->addHours(24));
                } else {
                    Log::error('Fintar order creation failed for ' . $order->order_number . ': ' . ($fintarRes['message'] ?? ''));
                }
            }
        }

        return view('checkout.payment', compact('order', 'qrString', 'qrisFee', 'payTotal'));
    }

    public function status($order_number)
    {
        $order = Order::where('order_number', $order_number)->firstOrFail();

        // Jika webhook belum sampai, verifikasi langsung ke Fintar lalu
        // jalankan aktivasi langganan yang sama seperti jalur webhook.
        if ($order->payment_status === 'PENDING' && $order->gateway === 'fintar' && !empty($order->gateway_transaction_id)) {
            $check = app(FintarService::class)->checkTransaction($order->gateway_transaction_id);
            if (!empty($check['is_paid'])) {
                app(\App\Http\Controllers\Api\FintarWebhookController::class)
                    ->activateOrder($order->fresh());
                $order->refresh();
            }
        }

        return response()->json(['status' => $order->payment_status]);
    }

    public function success($order_number)
    {
        $order = Order::where('order_number', $order_number)->firstOrFail();
        return view('checkout.success', compact('order'));
    }
}
