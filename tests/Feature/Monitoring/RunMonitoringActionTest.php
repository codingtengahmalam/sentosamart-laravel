<?php

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Jobs\PullStoreData;
use App\Models\Pull;
use App\Models\ReportDelivery;
use App\Models\ScheduledReport;
use App\Models\User;
use Illuminate\Bus\PendingBatch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Spatie\LaravelPdf\Facades\Pdf;

beforeEach(function () {
    config(['monitoring.pulls.sales_history_days' => 1]);
    givenDemoStores();
});

it('refuses a custom Reference Time in live mode', function () {
    config(['monitoring.mode' => 'live']);

    $this->artisan('monitoring:run', ['action' => 'pull-sales', '--store' => 'JKT-01', '--at' => '2026-12-15 10:00'])
        ->expectsOutputToContain('only allowed in demo mode')
        ->assertExitCode(2);

    expect(Pull::query()->count())->toBe(0);
});

it('pulls one Store at a custom Reference Time in demo mode and shows its result', function () {
    $this->artisan('monitoring:run', ['action' => 'pull-sales', '--store' => 'JKT-01', '--at' => '2026-12-15 10:00'])
        ->expectsOutputToContain('JKT-01')
        ->expectsOutputToContain('success')
        ->assertSuccessful();

    expect(demoStore('JKT-01')->pulls()->sole())
        ->kind->toBe(PullKind::Sales)
        ->outcome->toBe(PullOutcome::Success)
        ->reference_time->toEqual(wib('2026-12-15 10:00'));
});

it('pulls every active Store at the current time in live mode', function () {
    config(['monitoring.mode' => 'live']);
    $this->travelTo(wib('2026-12-15 10:00'));

    $this->artisan('monitoring:run', ['action' => 'pull-sales'])->assertSuccessful();

    expect(Pull::query()->count())->toBe(9)
        ->and(Pull::query()->where('reference_time', wib('2026-12-15 10:00'))->where('outcome', PullOutcome::Success)->count())->toBe(9);
});

it('dispatches a job batch with --queue instead of pulling', function () {
    Bus::fake();

    $this->artisan('monitoring:run', ['action' => 'pull-sales', '--store' => 'JBR-01', '--at' => '2026-12-15 10:00', '--queue' => true])
        ->assertSuccessful();

    Bus::assertBatched(fn (PendingBatch $batch): bool => $batch->jobs->count() === 1
        && $batch->hasJobs([fn (PullStoreData $job): bool => $job->store->code === 'JBR-01' && $job->referenceTime->equalTo(wib('2026-12-15 10:00'))]));
    expect(Pull::query()->count())->toBe(0);
});

it('rejects an unknown action', function () {
    $this->artisan('monitoring:run', ['action' => 'pull-everything'])
        ->expectsOutputToContain('pull-sales')
        ->assertExitCode(2);
});

it('pulls the stock of one Store with pull-stock', function () {
    $this->artisan('monitoring:run', ['action' => 'pull-stock', '--store' => 'JKT-01', '--at' => '2026-12-15 10:00'])
        ->expectsOutputToContain('success')
        ->assertSuccessful();

    expect(demoStore('JKT-01')->pulls()->sole())
        ->kind->toBe(PullKind::Stock)
        ->outcome->toBe(PullOutcome::Success);
    expect(demoStore('JKT-01')->lastSuccessfulPullAt(PullKind::Stock))->toEqual(wib('2026-12-15 10:00'));
});

it('pulls the Members of one Store with pull-members', function () {
    $this->artisan('monitoring:run', ['action' => 'pull-members', '--store' => 'JKT-01', '--at' => '2026-12-15 10:00'])
        ->expectsOutputToContain('success')
        ->assertSuccessful();

    expect(demoStore('JKT-01')->pulls()->sole())
        ->kind->toBe(PullKind::Members)
        ->outcome->toBe(PullOutcome::Success);
    expect(demoStore('JKT-01')->lastSuccessfulPullAt(PullKind::Members))->toEqual(wib('2026-12-15 10:00'));
});

it('runs the late-store check at a custom Reference Time in demo mode', function () {
    $this->artisan('monitoring:run', ['action' => 'pull-sales', '--store' => 'JKT-01', '--at' => '2026-12-15 10:00'])->assertSuccessful();

    $this->artisan('monitoring:run', ['action' => 'check-late', '--at' => '2026-12-15 12:01'])
        ->expectsOutputToContain('JKT-01')
        ->expectsOutputToContain('late')
        ->assertSuccessful();

    expect(demoStore('JKT-01')->latePeriods()->sole()->started_at)->toEqual(wib('2026-12-15 12:01'));
});

it('sends the Scheduled Reports due at a custom Reference Time in demo mode', function () {
    Mail::fake();
    Pdf::fake();
    ScheduledReport::factory()->withRecipients([User::factory()->biLead()->create()])->create(['name' => 'Harian nasional']);

    $this->artisan('monitoring:run', ['action' => 'send-due-reports', '--at' => '2026-12-15 07:00'])
        ->expectsOutputToContain('Harian nasional')
        ->assertSuccessful();

    expect(ReportDelivery::query()->sole())
        ->period_from->toBe('2026-12-14')
        ->reference_time->toEqual(wib('2026-12-15 07:00'));
});
