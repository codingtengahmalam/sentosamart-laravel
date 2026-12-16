<?php

use App\Enums\Role;
use App\Models\Region;
use App\Models\User;
use App\Monitoring\Rules\DefaultMonitoringFilter;

/*
| A user's assignment picks what Ringkasan and Penjualan show first, but never hides other
| Stores (ADR 0007).
*/
beforeEach(function () {
    givenDemoStores();
});

it('opens a Regional Manager on their Assigned Region', function () {
    $region = Region::query()->where('name', 'Jawa Barat')->firstOrFail();

    expect(DefaultMonitoringFilter::for(User::factory()->regionalManager($region)->create()))
        ->toBe(['region' => $region->id, 'store' => null]);
});

it('opens a Store Manager on their Assigned Store, inside its Region', function () {
    $store = demoStore('JTM-02');

    expect(DefaultMonitoringFilter::for(User::factory()->storeManager($store)->create()))
        ->toBe(['region' => $store->region_id, 'store' => $store->id]);
});

it('opens every other Role on all Regions', function (Role $role) {
    expect(DefaultMonitoringFilter::for(User::factory()->withRole($role)->create()))
        ->toBe(['region' => null, 'store' => null]);
})->with([Role::Admin, Role::BiLead, Role::BiAnalyst]);

it('opens a manager without an assignment on all Regions', function () {
    $manager = User::factory()->regionalManager()->create(['assigned_region_id' => null]);

    expect(DefaultMonitoringFilter::for($manager))->toBe(['region' => null, 'store' => null]);
});
