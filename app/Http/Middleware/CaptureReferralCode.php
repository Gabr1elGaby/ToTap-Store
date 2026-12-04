<?php

namespace App\Http\Middleware;

use App\Helpers\ResellerHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class CaptureReferralCode
{
    /**
     * Tangkap kode referral dari link reseller (?ref=KODE) dan tempelkan
     * ke sesi serta cookie 30 hari, agar checkout berikutnya tetap
     * teratribusi ke reseller yang membawa pembeli.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ref = $request->query('ref');
        if (is_string($ref) && trim($ref) !== '') {
            try {
                ResellerHelper::ensureSchema();
                $reseller = ResellerHelper::findResellerByCode($ref);
                if ($reseller) {
                    $code = strtoupper(trim($ref));
                    $request->session()->put('ref_code', $code);
                    Cookie::queue('ref_code', $code, 60 * 24 * 30);
                }
            } catch (\Throwable $e) {}
        }

        return $next($request);
    }
}
