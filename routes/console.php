<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expiry alerts (30 / 15 / 7 days before expiry) - runs every day at 8 AM.
// To run the scheduler locally:  php artisan schedule:work
Schedule::command('certificates:send-reminders')->dailyAt('08:00');
