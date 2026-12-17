<?php

use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\AddStore;
use App\Monitoring\Actions\UpdateStore;
use App\Monitoring\Reads\AdminOverview;
use App\Monitoring\Reads\RegionList;
use App\Monitoring\Reads\StoreList;

test('every region is listed by name with its number of stores', function () {
    $jawaTimur = Region::factory()->create(['name' => 'Jawa Timur']);
    Region::factory()->create(['name' => 'Bali']);
    Store::factory()->count(2)->for($jawaTimur)->create();
    Store::factory()->deactivated()->for($jawaTimur)->create();

    $regions = app(RegionList::class)->handle();

    expect($regions->map(fn (Region $region): array => [$region->name, $region->stores_count])->all())
        ->toBe([['Bali', 0], ['Jawa Timur', 3]]);
});

test('every store is listed by code with its region and whether its region can still change', function () {
    $jawaTimur = Region::factory()->create(['name' => 'Jawa Timur']);
    Store::factory()->for($jawaTimur)->connected()->create(['code' => 'JTM-02']);
    Store::factory()->for($jawaTimur)->create(['code' => 'JTM-01']);
    Store::factory()->for($jawaTimur)->deactivated()->create(['code' => 'JTM-03']);

    $stores = app(StoreList::class)->handle();

    expect($stores->map(fn (Store $store): array => [$store->code, $store->region->name, $store->canChangeRegion()])->all())
        ->toBe([['JTM-01', 'Jawa Timur', true], ['JTM-02', 'Jawa Timur', false], ['JTM-03', 'Jawa Timur', false]]);
});

test('the access token is never present in any read result', function () {
    $admin = User::factory()->admin()->create();
    $region = Region::factory()->create();
    $store = app(AddStore::class)->handle($admin, 'Sentosa Mart Kediri', 'Jl. Dhoho No. 5, Kediri', 'JTM-04', 'https://kediri.toko.example/api', 'rahasia-kediri-1', $region->id);
    app(UpdateStore::class)->handle($admin, $store, 'Sentosa Mart Kediri', 'Jl. Dhoho No. 5, Kediri', 'https://kediri.toko.example/api', 'rahasia-kediri-2');

    $listedStores = app(StoreList::class)->handle();
    $everything = json_encode([
        $store->fresh(),
        $listedStores,
        $listedStores->map(fn (Store $store): array => $store->getAttributes()),
        app(RegionList::class)->handle(),
        app(AdminOverview::class)->handle(),
    ]);

    expect($everything)
        ->toContain('JTM-04')
        ->not->toContain('rahasia-kediri')
        ->not->toContain('access_token');
});
