<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Laravel Inspirational Command
|--------------------------------------------------------------------------
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| CampusHelp SLA Monitoring Scheduler
|--------------------------------------------------------------------------
|
| Automatically monitor active ICT service tickets,
| detect SLA breaches and generate escalation records.
|
| The execution interval is configured in config/sla.php.
|
*/

Schedule::command('sla:monitor')
    ->cron(
        '*/'.config('sla.monitoring.interval_minutes').' * * * *'
    )
    ->withoutOverlapping(15);
