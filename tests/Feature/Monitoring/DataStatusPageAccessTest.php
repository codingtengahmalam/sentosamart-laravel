<?php

use App\Enums\Role;
use App\Enums\StoreDataStatus;
use App\Models\User;
use App\Monitoring\Reads\DataStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Exceptions;

/*
| Status data toko is open to every Role (`view-monitoring`, ADR 0007). It is rendered for
| every status filter over Late, on time, Not Connected and Deactivated Stores with a failed
| Pull, so the populated Blade runs.
*/
dataset('every role', fn (): array => collect(Role::cases())
    ->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])
    ->all());

test('every role can open Status data toko with every status filter', function (Role $role) {
    givenAlertsAndStoreStatuses();
    $rows = collect(app(DataStatus::class)->handle(CarbonImmutable::now()));
    expect($rows->pluck('status')->unique()->count())->toBe(count(StoreDataStatus::cases()))
        ->and($rows->whereNotNull('lastError'))->not->toBeEmpty();
    Exceptions::fake();
    $this->actingAs(User::factory()->withRole($role)->create());

    $this->get(route('data-status.index'))->assertOk();

    foreach (StoreDataStatus::cases() as $status) {
        $this->get(route('data-status.index', ['status' => $status->value]))->assertOk();
    }

    Exceptions::assertNothingReported();
})->with('every role');

test('Status data toko renders before any Store exists and with a status that is not valid', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('data-status.index'))->assertOk();
    $this->get(route('data-status.index', ['status' => 'x']))->assertOk();
});

test('a guest is sent to the login page', function () {
    $this->get(route('data-status.index'))->assertRedirect(route('login'));
});
