<?php

use App\Enums\AlertKind;
use App\Enums\Role;
use App\Models\Alert;
use App\Models\User;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Exceptions;

/*
| The Alert page is open to every Role (`view-monitoring`, ADR 0007). It is rendered for every
| kind and over a date range, with Stockout, Sales Drop and Late Store Alerts, one of them
| with no recipients, so the populated Blade runs.
*/
dataset('every role', fn (): array => collect(Role::cases())
    ->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])
    ->all());

test('every role can open the Alert history for every kind and a date range', function (Role $role) {
    givenAlertsAndStoreStatuses();
    expect(Alert::query()->distinct()->pluck('kind')->map->value->sort()->values()->all())->toBe(['late_store', 'sales_drop', 'stockout'])
        ->and(Alert::query()->doesntHave('recipients')->exists())->toBeTrue();
    Exceptions::fake();
    $today = BusinessDay::of(CarbonImmutable::now());
    $this->actingAs(User::factory()->withRole($role)->create());

    $this->get(route('alerts.index'))->assertOk();

    foreach (AlertKind::cases() as $kind) {
        $this->get(route('alerts.index', ['kind' => $kind->value]))->assertOk();
    }

    $this->get(route('alerts.index', ['from' => BusinessDay::addDays($today, -6), 'to' => $today, 'kind' => AlertKind::SalesDrop->value, 'page' => 2]))->assertOk();
    $this->get(route('dashboard'))->assertOk();

    Exceptions::assertNothingReported();
})->with('every role');

test('the Alert history renders with no Alert and with filters that are not valid', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('alerts.index'))->assertOk();
    $this->get(route('alerts.index', ['kind' => 'x', 'from' => '2026-02-31', 'to' => 'kemarin', 'page' => 'x']))->assertOk();
});

test('a guest is sent to the login page', function () {
    $this->get(route('alerts.index'))->assertRedirect(route('login'));
});
