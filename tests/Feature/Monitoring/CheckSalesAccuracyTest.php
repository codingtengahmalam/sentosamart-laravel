<?php

use App\Models\Store;
use App\Monitoring\Actions\CheckSalesAccuracy;
use App\Monitoring\Actions\PullSales;

it('matches every Store\'s own daily Net Sales total to at least 99.5% for every Business Day', function () {
    config(['monitoring.pulls.sales_history_days' => 7]);
    givenDemoStores();
    $morning = wib('2026-12-15 10:00');
    $evening = wib('2026-12-15 19:30');
    $stores = Store::query()->orderBy('code')->get();
    foreach ($stores as $store) {
        app(PullSales::class)->handle($store, $morning);
        app(PullSales::class)->handle($store, $evening);
    }

    $accuracy = $stores->mapWithKeys(fn (Store $store): array => [
        $store->code => app(CheckSalesAccuracy::class)->handle($store, '2026-12-08', '2026-12-15', $evening),
    ]);

    expect($accuracy)->toHaveCount(9);
    foreach ($accuracy as $code => $storeAccuracy) {
        expect($storeAccuracy['days'])->toHaveCount(8);
        expect($storeAccuracy['days'][0]['store_system'])->toBeGreaterThan(0);
        expect($storeAccuracy['lowest_match'])->toBeGreaterThanOrEqual(0.995, "Store {$code}");
    }
});

it('reports a day whose sale lines were never pulled as not matching', function () {
    config(['monitoring.pulls.sales_history_days' => 1]);
    givenDemoStores();
    $store = demoStore('JKT-01');
    $referenceTime = wib('2026-12-15 10:00');
    app(PullSales::class)->handle($store, $referenceTime);

    $accuracy = app(CheckSalesAccuracy::class)->handle($store, '2026-12-13', '2026-12-15', $referenceTime);

    expect($accuracy['days'][0])->toMatchArray(['business_day' => '2026-12-13', 'ours' => 0, 'match' => 0.0]);
    expect($accuracy['days'][1]['match'])->toBe(1.0);
    expect($accuracy['lowest_match'])->toBe(0.0);
});
