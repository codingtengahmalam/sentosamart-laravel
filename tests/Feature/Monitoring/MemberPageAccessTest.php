<?php

use App\Enums\Role;
use App\Models\User;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Exceptions;

/*
| Member card is open to every Role (`view-monitoring`, ADR 0007). It is rendered at every
| location, for a period and with a search, over real pulled sales and Members, so the
| populated Blade runs.
*/
dataset('every role', fn (): array => collect(Role::cases())
    ->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])
    ->all());

test('every role can open Member card at every location, for a period and with a search', function (Role $role) {
    givenPulledMembers();
    Exceptions::fake();
    $store = demoStore('JKT-02');
    $today = BusinessDay::of(CarbonImmutable::now());
    $this->actingAs(User::factory()->withRole($role)->create());

    $this->get(route('members.index'))->assertOk();
    $this->get(route('members.index', ['region' => '']))->assertOk();
    $this->get(route('members.index', ['region' => $store->region_id]))->assertOk();
    $this->get(route('members.index', ['region' => $store->region_id, 'store' => $store->id]))->assertOk();
    $this->get(route('members.index', ['region' => '', 'from' => BusinessDay::addDays($today, -6), 'to' => $today]))->assertOk();
    $this->get(route('members.index', ['region' => '', 'search' => 'a', 'page' => 2]))->assertOk();
    $this->get(route('members.index', ['store' => $store->id, 'search' => 'tidak ada yang cocok']))->assertOk();

    Exceptions::assertNothingReported();
})->with('every role');

test('Member card renders before any Member is pulled', function () {
    givenDemoStores();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('members.index'))->assertOk();
});

test('filters that are not valid fall back instead of failing', function () {
    givenPulledMembers();
    $this->actingAs(User::factory()->biAnalyst()->create());

    $this->get(route('members.index', ['region' => 'x', 'store' => 999_999, 'from' => '2026-02-31', 'to' => 'kemarin', 'page' => 'x', 'search' => str_repeat('a', 300)]))->assertOk();
});

test('a guest is sent to the login page', function () {
    $this->get(route('members.index'))->assertRedirect(route('login'));
});
