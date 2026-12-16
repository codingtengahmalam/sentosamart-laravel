<?php

use App\Models\User;
use App\Monitoring\Actions\DisableUser;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

test('an admin disables a user at the given time', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->biAnalyst()->create();
    $disabledAt = CarbonImmutable::parse('2026-12-17 09:30', 'Asia/Jakarta');

    app(DisableUser::class)->handle($admin, $user, $disabledAt);

    expect($user->fresh())
        ->isDisabled()->toBeTrue()
        ->disabled_at->toEqual($disabledAt);
});

test('disabling a user again keeps the time they were first disabled', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->biAnalyst()->create();
    $firstDisabledAt = CarbonImmutable::parse('2026-12-17 09:30', 'Asia/Jakarta');

    app(DisableUser::class)->handle($admin, $user, $firstDisabledAt);
    app(DisableUser::class)->handle($admin, $user, $firstDisabledAt->addDay());

    expect($user->fresh()->disabled_at)->toEqual($firstDisabledAt);
});

test('an admin cannot disable themselves', function () {
    $admin = User::factory()->admin()->create();

    expect(fn () => app(DisableUser::class)->handle($admin, $admin, CarbonImmutable::parse('2026-12-17 09:30', 'Asia/Jakarta')))
        ->toThrow(AuthorizationException::class);

    expect($admin->fresh()->isDisabled())->toBeFalse();
});

test('only an admin may disable a user', function () {
    $biLead = User::factory()->biLead()->create();
    $user = User::factory()->biAnalyst()->create();

    expect(fn () => app(DisableUser::class)->handle($biLead, $user, CarbonImmutable::parse('2026-12-17 09:30', 'Asia/Jakarta')))
        ->toThrow(AuthorizationException::class);

    expect($user->fresh()->isDisabled())->toBeFalse();
});
