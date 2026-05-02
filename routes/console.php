<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('seats:release-expired-holds')->everyMinute();
Schedule::command('orders:expire-offline-holds')->everyTenMinutes();
Schedule::command('orders:send-payment-reminders')->dailyAt('10:00');
