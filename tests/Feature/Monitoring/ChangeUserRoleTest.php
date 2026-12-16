<?php

use App\Enums\Role;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\ChangeUserRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

test('an admin makes a bi analyst the regional manager of a region', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->biAnalyst()->create();
    $region = Region::factory()->create();

    app(ChangeUserRole::class)->handle($admin, $user, Role::RegionalManager, assignedRegionId: $region->id);

    expect($user->fresh())
        ->role->toBe(Role::RegionalManager)
        ->assigned_region_id->toBe($region->id)
        ->assigned_store_id->toBeNull();
});

test('moving a regional manager to store manager replaces the assigned region with the assigned store', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->regionalManager()->create();
    $store = Store::factory()->create();

    app(ChangeUserRole::class)->handle($admin, $user, Role::StoreManager, assignedStoreId: $store->id);

    expect($user->fresh())
        ->role->toBe(Role::StoreManager)
        ->assigned_region_id->toBeNull()
        ->assigned_store_id->toBe($store->id);
});

test('an invalid role and assignment combination is refused and the user is unchanged', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->biAnalyst()->create();
    $store = Store::factory()->create();

    expect(fn () => app(ChangeUserRole::class)->handle($admin, $user, Role::BiLead, assignedStoreId: $store->id))
        ->toThrow(function (ValidationException $exception): void {
            expect($exception->errors())->toHaveKey('assigned_store_id');
        });

    expect($user->fresh())
        ->role->toBe(Role::BiAnalyst)
        ->assigned_store_id->toBeNull();
});

test('a role that does not exist is refused on the role field and the user is unchanged', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->biAnalyst()->create();

    expect(fn () => app(ChangeUserRole::class)->handle($admin, $user, 'superuser'))
        ->toThrow(function (ValidationException $exception): void {
            expect($exception->errors())->toHaveKey('role');
        });

    expect($user->fresh()->role)->toBe(Role::BiAnalyst);
});

test('an admin cannot change their own role', function () {
    $admin = User::factory()->admin()->create();

    expect(fn () => app(ChangeUserRole::class)->handle($admin, $admin, Role::BiAnalyst))
        ->toThrow(AuthorizationException::class);

    expect($admin->fresh()->role)->toBe(Role::Admin);
});

test('only an admin may change a role', function () {
    $biLead = User::factory()->biLead()->create();
    $user = User::factory()->biAnalyst()->create();

    expect(fn () => app(ChangeUserRole::class)->handle($biLead, $user, Role::Admin))
        ->toThrow(AuthorizationException::class);

    expect($user->fresh()->role)->toBe(Role::BiAnalyst);
});
