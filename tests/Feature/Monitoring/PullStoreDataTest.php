<?php

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Jobs\PullStoreData;
use App\Monitoring\Actions\PullFromStoreSystem;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    config(['monitoring.pulls.sales_history_days' => 1]);
    givenDemoStores();
});

it('goes back on the queue instead of pulling while another Pull of the same Store and kind runs', function () {
    $store = demoStore('JKT-01');
    Cache::lock(PullFromStoreSystem::lockKey($store, PullKind::Sales), 60)->get();
    $job = (new PullStoreData($store, PullKind::Sales, wib('2026-12-15 10:00')))->withFakeQueueInteractions();

    $job->handle();

    $job->assertReleased(delay: PullStoreData::RETRY_DELAY);
    expect($store->pulls()->count())->toBe(0);
});

it('pulls the Store when no other Pull of the same Store and kind runs', function () {
    $store = demoStore('JKT-01');
    $job = (new PullStoreData($store, PullKind::Sales, wib('2026-12-15 10:00')))->withFakeQueueInteractions();

    $job->handle();

    $job->assertNotReleased();
    expect($store->pulls()->sole()->outcome)->toBe(PullOutcome::Success);
});
