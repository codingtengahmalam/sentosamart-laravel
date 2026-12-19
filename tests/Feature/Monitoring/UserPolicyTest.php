<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

dataset('every role and user ability', function (): array {
    $cases = [];

    foreach (['viewAny', 'create', 'changeRole', 'disable', 'enable', 'setPassword'] as $ability) {
        foreach (Role::cases() as $role) {
            $allowed = $role === Role::Admin;
            $cases["{$role->name} ".($allowed ? 'may' : 'may not')." {$ability}"] = [$role, $ability, $allowed];
        }
    }

    return $cases;
});

test('only an admin manages other users', function (Role $role, string $ability, bool $allowed) {
    $actor = User::factory()->withRole($role)->create();
    $otherUser = User::factory()->disabled()->create();

    $arguments = in_array($ability, ['viewAny', 'create'], true) ? User::class : $otherUser;

    expect(Gate::forUser($actor)->allows($ability, $arguments))->toBe($allowed);
})->with('every role and user ability');

test('an admin may not change their own role, disable themselves or set their own password here', function (string $ability) {
    $admin = User::factory()->admin()->create();

    expect(Gate::forUser($admin)->allows($ability, $admin))->toBeFalse();
})->with(['changeRole', 'disable', 'setPassword']);
