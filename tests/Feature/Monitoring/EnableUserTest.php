<?php

use App\Models\User;
use App\Monitoring\Actions\EnableUser;
use Illuminate\Auth\Access\AuthorizationException;

test('an admin gives a disabled user their access back', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->disabled()->create();

    app(EnableUser::class)->handle($admin, $user);

    expect($user->fresh()->isDisabled())->toBeFalse();
});

test('only an admin may enable a user', function () {
    $biLead = User::factory()->biLead()->create();
    $user = User::factory()->disabled()->create();

    expect(fn () => app(EnableUser::class)->handle($biLead, $user))
        ->toThrow(AuthorizationException::class);

    expect($user->fresh()->isDisabled())->toBeTrue();
});
