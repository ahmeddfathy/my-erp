<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// PRD §7.5 — Auto-return expired follow-up orders to Team Leader pool (daily at 8am)
\Illuminate\Support\Facades\Schedule::command('orders:auto-return-expired')
    ->dailyAt('08:00')
    ->timezone(config('app.timezone'));

// PRD §7.8 — Alert admin for late preparation (check every 30 minutes)
\Illuminate\Support\Facades\Schedule::command('orders:alert-late-preparations')
    ->everyThirtyMinutes()
    ->timezone(config('app.timezone'));

\Illuminate\Support\Facades\Schedule::command('notifications:send-scheduled')
    ->hourly()
    ->timezone(config('app.timezone'));

// PRD §7.7 — Check if stock has become available for reserved_confirmed orders (every hour)
\Illuminate\Support\Facades\Schedule::command('orders:check-reserved-stock')
    ->hourly()
    ->timezone(config('app.timezone'));
