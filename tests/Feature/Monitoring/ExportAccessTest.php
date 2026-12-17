<?php

use App\Enums\ExportTable;
use App\Enums\Role;
use App\Models\ReportDelivery;
use App\Models\User;

/*
| Every Role may download every table (ADR 0007) but the Report Delivery history, which only
| the BI Lead may see; a guest or a disabled user may not.
*/
dataset('every table', fn (): array => collect(ExportTable::cases())
    ->reject(fn (ExportTable $table): bool => $table === ExportTable::ReportDeliveries)
    ->mapWithKeys(fn (ExportTable $table): array => [$table->value => [$table]])
    ->all());

dataset('every role', fn (): array => collect(Role::cases())
    ->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])
    ->all());

test('every role can download every table as Excel and as CSV', function (Role $role, ExportTable $table) {
    givenDemoStores();
    $this->actingAs(User::factory()->withRole($role)->create());

    $this->get(route('exports.download', ['table' => $table, 'format' => 'xlsx']))
        ->assertOk()
        ->assertDownload();
    $this->get(route('exports.download', ['table' => $table, 'format' => 'csv']))
        ->assertOk()
        ->assertDownload();
})->with('every role')->with('every table');

test('only a bi lead can download the report delivery history', function (Role $role) {
    $this->actingAs(User::factory()->withRole($role)->create());
    ReportDelivery::factory()->create();

    foreach (['xlsx', 'csv'] as $format) {
        $response = $this->get(route('exports.download', ['table' => ExportTable::ReportDeliveries, 'format' => $format]));

        $role === Role::BiLead ? $response->assertOk()->assertDownload() : $response->assertForbidden();
    }
})->with('every role');

test('a guest is sent to the login page', function () {
    $this->get(route('exports.download', ['table' => ExportTable::SalesByStore, 'format' => 'csv']))
        ->assertRedirect(route('login'));
});

test('a disabled user is logged out instead of downloading', function () {
    $this->actingAs(User::factory()->biAnalyst()->disabled()->create());

    $this->get(route('exports.download', ['table' => ExportTable::SalesByStore, 'format' => 'csv']))
        ->assertRedirect(route('login'));
    $this->assertGuest();
});
