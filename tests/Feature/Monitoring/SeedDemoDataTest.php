<?php

use App\Enums\StoreStatus;
use App\Models\Product;
use App\Models\Region;
use App\Models\Store;

test('seeding creates 3 regions of 3 not connected stores and a catalog of 200 products', function () {
    $this->seed();

    $regions = Region::query()->with('stores')->orderBy('name')->get();

    expect($regions->pluck('name')->all())->toBe(['Jabodetabek', 'Jawa Barat', 'Jawa Timur'])
        ->and($regions->map(fn (Region $region): int => $region->stores->count())->all())->toBe([3, 3, 3])
        ->and($regions->flatMap->stores->every(fn ($store): bool => $store->status === StoreStatus::NotConnected))->toBeTrue()
        ->and(Product::query()->count())->toBe(200);
});

test('seeding again adds nothing and leaves a connected store connected', function () {
    $this->seed();
    $connectedStore = Store::query()->where('code', 'JKT-01')->firstOrFail();
    $connectedStore->forceFill(['status' => StoreStatus::Connected, 'connected_at' => now()])->save();

    $this->seed();

    expect(Region::query()->count())->toBe(3)
        ->and(Store::query()->count())->toBe(9)
        ->and(Product::query()->count())->toBe(200)
        ->and($connectedStore->fresh()->status)->toBe(StoreStatus::Connected);
});

test('seeded stores reach the simulator with its access token, which is never serialized', function () {
    config([
        'monitoring.simulator.base_url' => 'http://sentosamart.internal:8000/',
        'monitoring.simulator.access_token' => 'demo-token-123',
    ]);

    $this->seed();

    $store = Store::query()->where('code', 'JTM-01')->firstOrFail();

    expect($store->store_system_url)->toBe('http://sentosamart.internal:8000/api/sim/stores/JTM-01')
        ->and($store->access_token)->toBe('demo-token-123')
        ->and($store->getRawOriginal('access_token'))->not->toContain('demo-token-123')
        ->and($store->toArray())->not->toHaveKey('access_token');
});
