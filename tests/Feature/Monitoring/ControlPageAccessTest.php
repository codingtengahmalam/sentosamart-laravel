<?php

use App\Enums\Role;
use App\Models\User;
use App\Monitoring\MonitoringRunner;
use App\Monitoring\Simulator\Simulator;

/*
| Kontrol demo is the Admin's alone (ADR 0005): every other Role gets the Akses ditolak page.
*/
beforeEach(function () {
    givenBackOfficeData();
});

test('an admin can open Kontrol demo, with the simulator on or off, in demo or live mode', function (bool $simulatorEnabled, string $mode) {
    app(MonitoringRunner::class)->run('pull-stock', wib('2026-12-15 10:00'), demoStore('JKT-01'));
    app(Simulator::class)->scenarios()->stopResponding('JKT-02');
    app(Simulator::class)->scenarios()->dropSales('JKT-03', '2026-12-15', 0.6);
    app(Simulator::class)->scenarios()->forceOutOfStock('JKT-01', productOnShelf('JKT-01', wib('2026-12-15 10:00')));
    config(['monitoring.simulator.enabled' => $simulatorEnabled, 'monitoring.mode' => $mode]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('control.index'))->assertOk();
})->with(['simulator on' => true, 'simulator off' => false])->with(['demo', 'live']);

test('every other role is refused with the Akses ditolak page', function (Role $role) {
    $this->actingAs(User::factory()->withRole($role)->create());

    $this->get(route('control.index'))
        ->assertForbidden()
        ->assertSee('Akses ditolak');
})->with(fn (): array => collect(Role::cases())
    ->reject(Role::Admin)
    ->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])
    ->all());
