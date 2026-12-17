<?php

use App\Models\Store;
use Carbon\CarbonImmutable;

test('an instant keeps its moment in a timestampTz column whatever its timezone', function () {
    $connectedAt = CarbonImmutable::parse('2026-12-15T03:00:00Z');
    $store = Store::factory()->create(['connected_at' => $connectedAt]);

    expect($store->fresh()->connected_at->equalTo($connectedAt))->toBeTrue()
        ->and(Store::query()->where('connected_at', $connectedAt)->exists())->toBeTrue()
        ->and(Store::query()->where('connected_at', '<', CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Jakarta'))->exists())->toBeFalse();
});
