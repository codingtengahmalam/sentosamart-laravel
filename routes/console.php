<?php

use App\Console\Commands\RunMonitoringAction;
use App\Enums\MonitoringMode;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Live mode (ADR 0005): the scheduler runs the monitoring Actions at the current
| time: the Pulls as a job batch of one job per active Store, the late-store
| check in the scheduler itself. Demo mode schedules nothing; runs are started
| by hand at any Reference Time.
*/
if (MonitoringMode::current() === MonitoringMode::Live) {
    Schedule::command(RunMonitoringAction::class, ['pull-sales', '--queue'])
        ->everyFifteenMinutes()
        ->name('monitoring:pull-sales');

    Schedule::command(RunMonitoringAction::class, ['pull-stock', '--queue'])
        ->everyFifteenMinutes()
        ->name('monitoring:pull-stock');

    Schedule::command(RunMonitoringAction::class, ['pull-members', '--queue'])
        ->hourly()
        ->name('monitoring:pull-members');

    Schedule::command(RunMonitoringAction::class, ['check-late'])
        ->everyFiveMinutes()
        ->name('monitoring:check-late');
}
