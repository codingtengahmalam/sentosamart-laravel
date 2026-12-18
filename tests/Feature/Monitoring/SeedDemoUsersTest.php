<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('seeding creates one user per role at role@example.com', function () {
    $this->seed();

    $users = User::query()->orderBy('email')->get();

    expect($users->map(fn (User $user): array => [$user->email, $user->role])->all())->toBe([
        ['admin@example.com', Role::Admin],
        ['bi_analyst@example.com', Role::BiAnalyst],
        ['bi_lead@example.com', Role::BiLead],
        ['regional_manager@example.com', Role::RegionalManager],
        ['store_manager@example.com', Role::StoreManager],
    ]);
});

test('the seeded regional manager has the first region and the seeded store manager the first store', function () {
    $this->seed();

    $regionalManager = User::query()->where('role', Role::RegionalManager)->sole();
    $storeManager = User::query()->where('role', Role::StoreManager)->sole();

    expect($regionalManager->assignedRegion->name)->toBe('Jabodetabek')
        ->and($storeManager->assignedStore->code)->toBe('JKT-01');
});

test('seeded users log in with the password "password"', function () {
    $this->seed();

    expect(Hash::check('password', User::query()->where('email', 'bi_lead@example.com')->sole()->password))->toBeTrue();
});

test('seeding again adds no users', function () {
    $this->seed();
    $this->seed();

    expect(User::query()->count())->toBe(5);
});
