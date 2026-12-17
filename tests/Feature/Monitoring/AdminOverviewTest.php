<?php

use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Reads\AdminOverview;

test('the connected percentage counts not connected stores against it and leaves deactivated stores out', function () {
    Store::factory()->count(3)->connected()->create();
    Store::factory()->count(5)->create();
    Store::factory()->count(2)->deactivated()->create();

    $overview = app(AdminOverview::class)->handle();

    expect($overview)
        ->activeStores->toBe(8)
        ->connectedStores->toBe(3)
        ->notConnectedStores->toBe(5)
        ->deactivatedStores->toBe(2)
        ->connectedPercentage->toBe(37.5);
});

test('the connected percentage of the demo stores before any pull is zero', function () {
    givenDemoStores();

    $overview = app(AdminOverview::class)->handle();

    expect($overview)
        ->activeStores->toBe(9)
        ->connectedPercentage->toBe(0.0)
        ->regionCount->toBe(3);
});

test('the connected percentage is zero when there are no active stores', function () {
    Store::factory()->deactivated()->create();

    expect(app(AdminOverview::class)->handle()->connectedPercentage)->toBe(0.0);
});

test('every region without an active regional manager is listed by name', function () {
    $jabodetabek = Region::factory()->create(['name' => 'Jabodetabek']);
    $jawaBarat = Region::factory()->create(['name' => 'Jawa Barat']);
    $jawaTimur = Region::factory()->create(['name' => 'Jawa Timur']);
    $bali = Region::factory()->create(['name' => 'Bali']);
    User::factory()->count(2)->regionalManager($jawaBarat)->create();
    User::factory()->regionalManager($jawaTimur)->disabled()->create();
    User::factory()->storeManager(Store::factory()->for($bali)->create())->create();
    User::factory()->admin()->create();

    $overview = app(AdminOverview::class)->handle();

    expect($overview->regionsWithoutRegionalManager->pluck('name')->all())
        ->toBe(['Bali', 'Jabodetabek', 'Jawa Timur']);
    expect($overview->activeUsers)->toBe(4);
});
