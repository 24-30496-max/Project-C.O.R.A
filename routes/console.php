<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Watches for a silent controller. Run `php artisan schedule:work` (or a cron entry) while the system is live.
// Sub-minute schedule so a controller silent for 45 s is caught within about 10 s (needs schedule:run every minute or schedule:work).
Schedule::command('greenhouse:check-connection')->everyTenSeconds()->withoutOverlapping();
Schedule::command('alerts:archive-old')->daily()->withoutOverlapping();
