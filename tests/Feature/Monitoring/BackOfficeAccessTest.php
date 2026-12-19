<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
| The back office is the Admin's alone (spec #15): every other Role gets the Akses ditolak page.
*/
dataset('back-office pages', [
    'admin home' => ['admin.home'],
    'pengguna' => ['admin.users'],
    'toko dan wilayah' => ['admin.locations'],
]);

dataset('every role but admin', fn (): array => collect(Role::cases())
    ->reject(Role::Admin)
    ->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])
    ->all());

test('an admin can open every back-office page', function (string $routeName) {
    givenBackOfficeData();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route($routeName))->assertOk();
})->with('back-office pages');

test('every other role is refused with the Akses ditolak page', function (string $routeName, Role $role) {
    givenBackOfficeData();
    $this->actingAs(User::factory()->withRole($role)->create());

    $this->get(route($routeName))
        ->assertForbidden()
        ->assertSee('Akses ditolak');
})->with('back-office pages')->with('every role but admin');

test('every role can open Ringkasan', function (Role $role) {
    $this->actingAs(User::factory()->withRole($role)->create());

    $this->get(route('dashboard'))->assertOk();
})->with(fn (): array => collect(Role::cases())->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])->all());

test('a guest is sent to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with('back-office pages');

test('a disabled admin is logged out instead of reaching the back office', function (string $routeName) {
    $this->actingAs(User::factory()->admin()->disabled()->create());

    $this->get(route($routeName))->assertRedirect(route('login'));
    $this->assertGuest();
})->with('back-office pages');

test('the sidebar files Toko dan wilayah and Pengguna under the Master data group', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Master data', 'id="nav-master-data"', 'href="'.route('admin.locations').'"', 'href="'.route('admin.users').'"'], false);
});

test('the sidebar shows each role only the menu items it may use', function (Role $role, array $expected) {
    $menu = [
        'dashboard' => 'Ringkasan',
        'sales.index' => 'Penjualan',
        'stock.index' => 'Stok',
        'members.index' => 'Member card',
        'reports.index' => 'Laporan',
        'scheduled-reports.index' => 'Jadwal laporan',
        'report-deliveries.index' => 'Riwayat pengiriman',
        'alerts.index' => 'Alert',
        'data-status.index' => 'Status data toko',
        'admin.home' => 'Beranda',
        'admin.locations' => 'Toko dan wilayah',
        'admin.users' => 'Pengguna',
        'control.index' => 'Data source',
    ];

    foreach (array_keys($menu) as $routeName) {
        if (! Route::has($routeName)) {
            Route::get('/menu-stub/'.$routeName, fn (): string => $routeName)->name($routeName);
        }
    }
    Route::getRoutes()->refreshNameLookups();

    $this->actingAs(User::factory()->withRole($role)->create());
    $response = $this->get(route('dashboard'))->assertOk();

    foreach ($menu as $routeName => $label) {
        if (in_array($routeName, $expected, true)) {
            $response->assertSee('href="'.route($routeName).'"', false);
        } else {
            $response->assertDontSee('href="'.route($routeName).'"', false);
        }
    }
})->with(function (): array {
    $monitoring = ['dashboard', 'sales.index', 'stock.index', 'members.index', 'reports.index', 'alerts.index', 'data-status.index'];

    return [
        'Admin' => [Role::Admin, [...$monitoring, 'admin.home', 'admin.locations', 'admin.users', 'control.index']],
        'BiLead' => [Role::BiLead, [...$monitoring, 'scheduled-reports.index', 'report-deliveries.index']],
        'BiAnalyst' => [Role::BiAnalyst, $monitoring],
        'RegionalManager' => [Role::RegionalManager, $monitoring],
        'StoreManager' => [Role::StoreManager, $monitoring],
    ];
});
