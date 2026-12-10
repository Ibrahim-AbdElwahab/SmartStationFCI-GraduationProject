<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Release queue slots of bookings that were never used (requires `php artisan schedule:work` or a cron entry).
Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
