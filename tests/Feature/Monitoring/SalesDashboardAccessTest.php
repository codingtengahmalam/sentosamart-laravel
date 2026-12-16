<?php

use App\Enums\Role;
use App\Models\User;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Exceptions;

/*
| Ringkasan and Penjualan are open to every Role (`view-monitoring`, ADR 0007). Each page is
| rendered at every drill-down level over real pulled data, so the populated Blade runs.
*/
dataset('every role', fn (): array => collect(Role::cases())
    ->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])
    ->all());

test('every role can open Ringkasan and Penjualan at every level', function (Role $role) {
    givenPulledSales();
    Exceptions::fake();
    $user = User::factory()->withRole($role)->create();
    $store = demoStore('JKT-02');
    $today = BusinessDay::of(CarbonImmutable::now());
    $this->actingAs($user);

    $this->get(route('dashboard'))->assertOk();
    $this->get(route('dashboard', ['region' => '']))->assertOk();
    $this->get(route('dashboard', ['region' => $store->region_id]))->assertOk();
    $this->get(route('dashboard', ['region' => $store->region_id, 'store' => $store->id]))->assertOk();

    $this->get(route('sales.index'))->assertOk();
    $this->get(route('sales.index', ['region' => '']))->assertOk();
    $this->get(route('sales.index', ['region' => $store->region_id]))->assertOk();
    $this->get(route('sales.index', ['region' => $store->region_id, 'store' => $store->id]))->assertOk();
    $this->get(route('sales.index', ['region' => '', 'from' => BusinessDay::addDays($today, -6), 'to' => $today]))->assertOk();
    $this->get(route('sales.index', ['store' => $store->id, 'from' => BusinessDay::addDays($today, -29), 'to' => $today]))->assertOk();

    Exceptions::assertNothingReported();
})->with('every role');

test('Ringkasan and Penjualan render before any Store is connected', function (string $routeName) {
    givenDemoStores();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route($routeName))->assertOk();
})->with(['dashboard', 'sales.index']);

test('filters that are not valid fall back instead of failing', function (string $routeName) {
    givenPulledSales();
    $this->actingAs(User::factory()->biAnalyst()->create());

    $this->get(route($routeName, ['region' => 'x', 'store' => 999_999, 'from' => '2026-02-31', 'to' => 'kemarin']))->assertOk();
})->with(['dashboard', 'sales.index']);

test('a guest is sent to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['dashboard', 'sales.index']);
