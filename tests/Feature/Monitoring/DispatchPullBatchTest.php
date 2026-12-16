<?php

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Enums\StoreStatus;
use App\Jobs\PullStoreData;
use App\Models\Pull;
use App\Monitoring\Actions\DispatchPullBatch;
use Illuminate\Bus\PendingBatch;
use Illuminate\Support\Facades\Bus;

beforeEach(function () {
    config(['monitoring.pulls.sales_history_days' => 1]);
    givenDemoStores();
    demoStore('JTM-03')->forceFill(['status' => StoreStatus::Deactivated])->save();
});

it('dispatches one job per active Store in one batch', function () {
    Bus::fake();
    $referenceTime = wib('2026-12-15 10:00');

    app(DispatchPullBatch::class)->handle(PullKind::Sales, $referenceTime);

    Bus::assertBatched(function (PendingBatch $batch) use ($referenceTime): bool {
        $codes = $batch->jobs->map(fn (PullStoreData $job): string => $job->store->code)->all();

        return $codes === ['JBR-01', 'JBR-02', 'JBR-03', 'JKT-01', 'JKT-02', 'JKT-03', 'JTM-01', 'JTM-02']
            && $batch->jobs->every(fn (PullStoreData $job): bool => $job->kind === PullKind::Sales && $job->referenceTime->equalTo($referenceTime));
    });
});

it('records one Pull per active Store when the batch runs, even when one Store fails', function () {
    demoStore('JBR-02')->update(['access_token' => 'salah']);

    $batch = app(DispatchPullBatch::class)->handle(PullKind::Sales, wib('2026-12-15 10:00'));

    expect($batch->fresh())
        ->totalJobs->toBe(8)
        ->finished()->toBeTrue()
        ->failedJobs->toBe(0);
    expect(Pull::query()->with('store')->get()->mapWithKeys(fn (Pull $pull): array => [$pull->store->code => $pull->outcome])->sortKeys()->all())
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
});
