<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('subscriptions:expire')->daily();
Schedule::command('vip:sync-stock')->everyFifteenMinutes();
Schedule::command('invoices:delete-expired-pending')->everyFiveMinutes();
// Mulai pengiriman broadcast email yang jadwalnya sudah tiba, lalu proses
// antreannya bertahap (shared hosting tanpa queue worker tetap jalan lewat
// cron schedule:run). Pemeriksaan jadwal didaftarkan lebih dulu supaya batch
// pertama broadcast yang jatuh tempo bisa terkirim pada menit yang sama.
Schedule::call(function () {
    \App\Services\BroadcastDispatchService::dispatchDue();
})->name('broadcast-dispatch-due')->everyMinute()->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=1')->everyMinute()->withoutOverlapping();
