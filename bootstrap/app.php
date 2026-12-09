<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(prepend: [
            \App\Http\Middleware\RedirectWwwToNonWww::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\CheckMaintenanceMode::class,
            \App\Http\Middleware\TrackOnlineVisitors::class,
            \App\Http\Middleware\CheckBlockedUser::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\CaptureReferralCode::class,
        ]);
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'subscribed' => \App\Http\Middleware\CheckSubscription::class,
        ]);
        // Cookie penanda popup (promo_popup_seen, reseller_popup_seen)
        // dipasang oleh JavaScript peramban sebagai teks biasa. Tanpa
        // pengecualian ini, middleware enkripsi cookie Laravel membuang
        // nilainya karena tidak terenkripsi, sehingga server menganggap
        // popup belum pernah tampil dan menggambarnya di setiap halaman.
        $middleware->encryptCookies(except: [
            'promo_popup_seen',
            'reseller_popup_seen',
        ]);
        $middleware->validateCsrfTokens(except: [
            'api/payment/webhook',
            'api/callback/*',
            'api/tripay/*',
            'api/duitku/*',
            'api/webhook/*',
            'api/webhook/fintar',
            'cv/preview/*',
            'topup/*/check-nickname',
            'topup/*/process',
            'topup/checkout/*/verify',
            'api/reviews',
            'admin/games/*/products/sync',
            'admin/maintenance/toggle',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
