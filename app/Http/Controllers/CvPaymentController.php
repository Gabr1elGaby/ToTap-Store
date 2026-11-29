<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CvPaymentController extends Controller
{
    public function show($token)
    {
        $cv = DB::table('cvs')
            ->join('cv_templates', 'cvs.template_id', '=', 'cv_templates.id')
            ->where('cvs.access_token', $token)
            ->orWhere('cvs.id', $token)
            ->select('cvs.*', 'cv_templates.name as template_name', 'cv_templates.price', 'cv_templates.slug as template_slug')
            ->first();

        if (!$cv) {
            abort(404, 'CV not found');
        }

        // Owner check: if cv has user_id and user is logged in, ensure ownership unless admin
        if ($cv->user_id && auth()->check() && auth()->id() !== $cv->user_id && !auth()->user()->is_admin) {
            abort(403, 'Akses tidak diizinkan untuk CV ini.');
        }

        $qrString = null;

        // Biaya QRIS Fintar dibebankan ke pembeli (gross up).
        $qrisFeeCalc = \App\Helpers\QrisFeeHelper::grossUp((int) $cv->price);
        $qrisFee = $qrisFeeCalc['fee'];
        $payTotal = $qrisFeeCalc['total'];

        if (($cv->status ?? 'PENDING') !== 'PAID') {
            $cacheKey = 'cv_fintar_qr_v2_' . $cv->id;
            $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);

            if (!empty($cached['qr_string'])) {
                $qrString = $cached['qr_string'];
            } else {
                // Satu-satunya gateway QRIS adalah Fintar.
                $fintarRes = app(\App\Services\FintarService::class)->createTransaction([
                    'external_id'    => 'CV-' . $cv->id,
                    'amount'         => $payTotal,
                    'product_name'   => 'CV ATS - ' . ($cv->template_name ?? 'Template CV'),
                    'customer_name'  => $cv->name ?? 'Pelanggan ToTap',
                    'customer_email' => $cv->email ?? 'customer@totapstore.com',
                    'return_url'     => 'https://totapstore.com/checkout/cv/' . ($cv->access_token ?? $cv->id),
                ]);

                if (!empty($fintarRes['success']) && !empty($fintarRes['qr_string'])) {
                    $qrString = $fintarRes['qr_string'];
                    \Illuminate\Support\Facades\Cache::put($cacheKey, [
                        'fintar_id' => $fintarRes['id'] ?? null,
                        'qr_string' => $qrString,
                    ], now()->addHours(24));
                } else {
                    \Illuminate\Support\Facades\Log::error('Fintar CV creation failed for CV #' . $cv->id . ': ' . ($fintarRes['message'] ?? ''));
                }
            }
        }

        return view('checkout.cv', compact('cv', 'qrString', 'qrisFee', 'payTotal'));
    }

    public function statusApi($token)
    {
        $cv = DB::table('cvs')
            ->where('access_token', $token)
            ->orWhere('id', $token)
            ->first();

        if (!$cv) {
            return response()->json(['status' => 'NOT_FOUND'], 404);
        }

        // Jika webhook belum sampai, verifikasi langsung ke Fintar.
        if ($cv->status !== 'PAID') {
            $cached = \Illuminate\Support\Facades\Cache::get('cv_fintar_qr_v2_' . $cv->id);
            if (!empty($cached['fintar_id'])) {
                $check = app(\App\Services\FintarService::class)->checkTransaction($cached['fintar_id']);
                if (!empty($check['is_paid'])) {
                    DB::table('cvs')->where('id', $cv->id)->update(['status' => 'PAID', 'updated_at' => now()]);
                    $cv->status = 'PAID';
                }
            }
        }

        return response()->json([
            'status' => $cv->status,
            'is_paid' => ($cv->status === 'PAID'),
            'download_url' => route('cv.download', $cv->access_token ?? $cv->id),
        ]);
    }
}
