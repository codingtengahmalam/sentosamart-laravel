<?php

use App\Enums\Role;
use App\Livewire\Monitoring\Summary;
use App\Models\User;
use App\Services\Rules\BusinessDay;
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

    foreach (array_keys(Summary::TABS) as $tab) {
        $this->get(route('dashboard', ['tab' => $tab]))->assertOk();
        $this->get(route('dashboard', ['region' => '', 'tab' => $tab]))->assertOk();
        $this->get(route('dashboard', ['region' => $store->region_id, 'tab' => $tab]))->assertOk();
        $this->get(route('dashboard', ['region' => $store->region_id, 'store' => $store->id, 'tab' => $tab]))->assertOk();
    }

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

    $this->get(route($routeName, ['region' => 'x', 'store' => 999_999, 'from' => '2026-02-31', 'to' => 'kemarin', 'tab' => 'x']))->assertOk();
})->with(['dashboard', 'sales.index']);

test('a guest is sent to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['dashboard', 'sales.index']);

describe('Ringkasan tabs', function () {
    beforeEach(function () {
        givenPulledSales();
        $this->actingAs(User::factory()->admin()->create());
    });

    test('Ringkasan opens on Per jam, and an unknown tab falls back to it', function (array $query) {
        $this->get(route('dashboard', ['region' => '', ...$query]))
            ->assertOk()
            ->assertSeeInOrder(array_values(Summary::TABS))
            ->assertSee('Penjualan per jam hari ini')
            ->assertDontSee('Semua alert');
    })->with([
        'no tab' => [[]],
        'an unknown tab' => [['tab' => 'x']],
    ]);

    test('only the open tab renders its content', function (string $tab, string $shown, array $hidden) {
        $response = $this->get(route('dashboard', ['region' => '', 'tab' => $tab]))
            ->assertOk()
            ->assertSee($shown);

        foreach ($hidden as $text) {
            $response->assertDontSee($text);
        }
    })->with([
        'Wilayah & toko' => ['locations', 'Penjualan toko hari ini', ['Penjualan per jam hari ini', 'Semua alert']],
        'Produk terlaris' => ['products', 'Produk dengan penjualan tertinggi hari ini', ['Penjualan per jam hari ini', 'Penjualan toko hari ini']],
        'Alert terbaru' => ['alerts', 'Semua alert', ['Penjualan per jam hari ini', 'Penjualan toko hari ini']],
    ]);

    test('drilling down from Wilayah & toko stays on that tab', function () {
        $store = demoStore('JKT-02');

        $this->get(route('dashboard', ['region' => '', 'tab' => 'locations']))
            ->assertOk()
            ->assertSee(route('dashboard', ['region' => $store->region_id, 'tab' => 'locations']))
            ->assertSee(route('dashboard', ['region' => $store->region_id, 'store' => $store->id, 'tab' => 'locations']));
    });

    test('the location breadcrumb keeps the open tab', function () {
        $store = demoStore('JKT-02');

        $this->get(route('dashboard', ['region' => $store->region_id, 'tab' => 'alerts']))
            ->assertOk()
            ->assertSee(route('dashboard', ['region' => '', 'tab' => 'alerts']));
    });
});
