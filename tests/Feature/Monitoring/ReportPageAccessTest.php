<?php

use App\Enums\Role;
use App\Models\User;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Exceptions;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

/*
| Laporan and the PDF Report download are open to every Role (`download-reports`, ADR 0007).
| Managers open on their assignment, so each Coverage's form is rendered. The PDF is faked.
*/
dataset('every role', fn (): array => collect(Role::cases())
    ->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])
    ->all());

test('every role can open Laporan and download a PDF Report', function (Role $role) {
    givenPulledSales();
    Pdf::fake();
    Exceptions::fake();
    $store = demoStore('JKT-02');
    $user = match ($role) {
        Role::RegionalManager => User::factory()->regionalManager($store->region)->create(),
        Role::StoreManager => User::factory()->storeManager($store)->create(),
        default => User::factory()->withRole($role)->create(),
    };
    $today = BusinessDay::of(CarbonImmutable::now());
    $this->actingAs($user);

    $this->get(route('reports.index'))->assertOk();
    $this->get(route('reports.download', ['coverage' => 'all_stores', 'from' => BusinessDay::addDays($today, -6), 'to' => $today]))->assertOk();

    Pdf::assertRespondedWithPdf(fn (PdfBuilder $pdf): bool => $pdf->isDownload());
    Exceptions::assertNothingReported();
})->with('every role');

test('a guest is sent to the login page', function () {
    $this->get(route('reports.index'))->assertRedirect(route('login'));
    $this->get(route('reports.download', ['coverage' => 'all_stores', 'from' => '2026-12-01', 'to' => '2026-12-14']))
        ->assertRedirect(route('login'));
});

test('a disabled user is logged out instead of downloading', function () {
    $this->actingAs(User::factory()->biAnalyst()->disabled()->create());

    $this->get(route('reports.download', ['coverage' => 'all_stores', 'from' => '2026-12-01', 'to' => '2026-12-14']))
        ->assertRedirect(route('login'));
    $this->assertGuest();
});
