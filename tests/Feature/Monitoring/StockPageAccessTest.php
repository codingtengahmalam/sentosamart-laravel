<?php

use App\Enums\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Exceptions;

/*
| Stok is open to every Role (`view-monitoring`, ADR 0007). Each tab is rendered at every
| location over real pulled stock, so the populated Blade runs.
*/
dataset('every role', fn (): array => collect(Role::cases())
    ->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])
    ->all());

test('every role can open every tab of Stok at every location', function (Role $role) {
    givenPulledStock();
    Exceptions::fake();
    $store = demoStore('JKT-01');
    $month = substr(BusinessDay::of(CarbonImmutable::now()), 0, 7);
    $this->actingAs(User::factory()->withRole($role)->create());

    foreach (['level', 'expiring-soon', 'per-month'] as $tab) {
        $this->get(route('stock.index', ['tab' => $tab]))->assertOk();
        $this->get(route('stock.index', ['tab' => $tab, 'region' => '']))->assertOk();
        $this->get(route('stock.index', ['tab' => $tab, 'region' => $store->region_id]))->assertOk();
        $this->get(route('stock.index', ['tab' => $tab, 'region' => $store->region_id, 'store' => $store->id]))->assertOk();
    }

    $this->get(route('stock.index', ['tab' => 'per-month', 'per' => 'store', 'from_month' => $month, 'to_month' => $month]))->assertOk();

    Exceptions::assertNothingReported();
})->with('every role');

test('Stok renders before any stock is pulled', function () {
    givenDemoStores();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('stock.index'))->assertOk();
});

test('filters that are not valid fall back instead of failing', function () {
    givenPulledStock();
    $this->actingAs(User::factory()->biAnalyst()->create());

    $this->get(route('stock.index', ['tab' => 'x', 'region' => 'x', 'store' => 999_999, 'from_month' => '2026-13', 'to_month' => 'kemarin', 'per' => 'x']))->assertOk();
});

test('a guest is sent to the login page', function () {
    $this->get(route('stock.index'))->assertRedirect(route('login'));
});

test('the store table keeps the stock pull time and the data status badge in their own columns', function () {
    $this->travelTo(wib('2026-12-15 14:30'));
    givenPulledStock();
    $lateStore = Store::query()->active()->orderBy('code')->skip(1)->firstOrFail();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('stock.index', ['region' => '']))
        ->assertOk()
        ->assertSeeInOrder(['Stok diperbarui', 'Status data', $lateStore->name])
        ->assertSeeInOrder([$lateStore->name, '11.30', '</td>', 'Telat', '</td>'], false)
        ->assertSee('Tepat waktu');
});
