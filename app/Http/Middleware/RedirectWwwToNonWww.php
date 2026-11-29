<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectWwwToNonWww
{
    /**
     * Redirect www ke non-www (301) di level aplikasi.
     *
     * Aturan yang sama sudah ada di public/.htaccess, tetapi di sebagian
     * konfigurasi hosting file itu tidak terpakai (mis. document root tidak
     * menunjuk ke folder public), sehingga redirect tidak berjalan dan sesi
     * login di www terpisah dari sesi di domain utama. Middleware ini
     * memastikan www.totapstore.com selalu diarahkan ke totapstore.com
     * beserta path dan query yang sama.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();

        if (str_starts_with($host, 'www.')) {
            $url = $request->getScheme() . '://' . substr($host, 4) . $request->getRequestUri();

            return redirect()->away($url, 301);
        }

        return $next($request);
    }
}
