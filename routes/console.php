<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Inquiry maintenance. Needs the standard cron entry for the scheduler
// (`* * * * * cd /path/to/app && php artisan schedule:run`), or call the
// commands directly from cron - see docs/INQUIRIES.md.
Schedule::command('inquiries:notify')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('inquiries:prune-photos')->dailyAt('03:30');
