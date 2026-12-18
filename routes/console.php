<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Nightly full backup (database + public files + .env), keeping the
// newest 7. Requires the server cron: * * * * * php artisan schedule:run
Schedule::command('backup:run')->dailyAt('02:00');
