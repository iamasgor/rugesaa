<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('memberships:expire')->dailyAt('06:00')->withoutOverlapping();
Schedule::command('payments:reconcile')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('model:prune')->dailyAt('03:00');

/*
 * Send queued emails and SMS once a minute, then exit, so no worker stays running and holding
 * a database connection between runs. --max-time keeps a long queue from overlapping the next run.
 */
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->name('queue-worker')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground();
