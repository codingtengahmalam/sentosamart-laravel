<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('seeding creates one user per role with resend test addresses', function () {
    $this->seed();

    $users = User::query()->orderBy('email')->get();

    expect($users->map(fn (User $user): array => [$user->email, $user->role])->all())->toBe([
        ['delivered+admin@resend.dev', Role::Admin],
        ['delivered+bianalyst@resend.dev', Role::BiAnalyst],
        ['delivered+bilead@resend.dev', Role::BiLead],
        ['delivered+regionalmanager@resend.dev', Role::RegionalManager],
        ['delivered+storemanager@resend.dev', Role::StoreManager],
    ]);
});

test('the seeded regional manager has the first region and the seeded store manager the first store', function () {
    $this->seed();

    $regionalManager = User::query()->where('role', Role::RegionalManager)->sole();
    $storeManager = User::query()->where('role', Role::StoreManager)->sole();

    expect($regionalManager->assignedRegion->name)->toBe('Jabodetabek')
        ->and($storeManager->assignedStore->code)->toBe('JKT-01');
});

test('seeded users log in with the password from the environment', function () {
    config(['monitoring.seed_user_password' => 'kata-sandi-demo']);

    $this->seed();

    expect(Hash::check('kata-sandi-demo', User::query()->where('email', 'delivered+bilead@resend.dev')->sole()->password))->toBeTrue();
});

test('seeding again adds no users', function () {
    $this->seed();
    $this->seed();

    expect(User::query()->count())->toBe(5);
});
