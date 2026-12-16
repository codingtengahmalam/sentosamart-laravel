<?php

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Enums\StoreStatus;
use App\Monitoring\Actions\PullFromStoreSystem;
use App\Monitoring\MonitoringRunner;
use App\Monitoring\Reads\PullBatchProgress;
use App\Monitoring\Reads\PullBatchRow;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    config(['monitoring.pulls.sales_history_days' => 1]);
    givenDemoStores();
});

it('shows each Store\'s recorded result once an all-Stores job batch has run', function () {
    demoStore('JBR-02')->update(['access_token' => 'salah']);
    demoStore('JTM-03')->forceFill(['status' => StoreStatus::Deactivated])->save();

    $run = app(MonitoringRunner::class)->run('pull-sales', wib('2026-12-15 10:00'), queue: true);
    $progress = app(PullBatchProgress::class)->handle($run->batch->id);

    expect($progress)
        ->kind->toBe(PullKind::Sales)
        ->referenceTime->toEqual(wib('2026-12-15 10:00'))
        ->totalJobs->toBe(8)
        ->processedJobs->toBe(8)
        ->done->toBeTrue()
        ->waitingForWorker->toBeFalse();
    expect(collect($progress->rows)->mapWithKeys(fn (PullBatchRow $row): array => [$row->store->code => $row->outcome])->all())
        ->toBe([
            'JBR-01' => PullOutcome::Success,
            'JBR-02' => PullOutcome::Failed,
            'JBR-03' => PullOutcome::Success,
            'JKT-01' => PullOutcome::Success,
            'JKT-02' => PullOutcome::Success,
            'JKT-03' => PullOutcome::Success,
            'JTM-01' => PullOutcome::Success,
            'JTM-02' => PullOutcome::Success,
        ]);
    expect(collect($progress->rows)->firstWhere('store.code', 'JBR-02')->error)->toBe(demoStore('JBR-02')->pulls()->sole()->error)->not->toBeEmpty()
        ->and(collect($progress->rows)->firstWhere('store.code', 'JKT-01')->recordCount)->toBe(demoStore('JKT-01')->pulls()->sole()->record_count);
});

it('shows a batch waiting for a worker while nothing has run', function () {
    config(['queue.default' => 'database']);

    $run = app(MonitoringRunner::class)->run('pull-stock', wib('2026-12-15 10:00'), queue: true);
    $progress = app(PullBatchProgress::class)->handle($run->batch->id);

    expect($progress)
        ->totalJobs->toBe(9)
        ->processedJobs->toBe(0)
        ->done->toBeFalse()
        ->waitingForWorker->toBeTrue()
        ->and(collect($progress->rows)->pluck('outcome')->unique()->all())->toBe([null]);
});

it('shows a Store skipped or locked by the worker, and only that batch\'s Pulls', function () {
    config(['queue.default' => 'database']);
    app(MonitoringRunner::class)->run('pull-sales', wib('2026-12-15 09:00'), demoStore('JKT-03'));

    $run = app(MonitoringRunner::class)->run('pull-sales', wib('2026-12-15 10:00'), queue: true);
    demoStore('JKT-02')->forceFill(['status' => StoreStatus::Deactivated])->save();
    $lock = Cache::lock(PullFromStoreSystem::lockKey(demoStore('JKT-01'), PullKind::Sales), 900);
    $lock->get();

    $this->artisan('queue:work', ['--stop-when-empty' => true, '--memory' => 512])->assertSuccessful();
    $progress = app(PullBatchProgress::class)->handle($run->batch->id);
    $rows = collect($progress->rows)->keyBy('store.code');

    expect($progress)
        ->processedJobs->toBe(8)
        ->done->toBeFalse()
        ->waitingForWorker->toBeFalse()
        ->and($rows['JKT-01']->outcome)->toBe(PullOutcome::Locked)
        ->and($rows['JKT-02']->outcome)->toBe(PullOutcome::Skipped)
        ->and($rows['JKT-02']->error)->not->toBeEmpty()
        ->and($rows['JKT-03']->outcome)->toBe(PullOutcome::Success)
        ->and($rows['JKT-03']->recordCount)->toBe(demoStore('JKT-03')->pulls()->latest('reference_time')->first()->record_count);
});

it('finds no batch for an unknown id', function () {
    expect(app(PullBatchProgress::class)->handle('nope'))->toBeNull();
});
