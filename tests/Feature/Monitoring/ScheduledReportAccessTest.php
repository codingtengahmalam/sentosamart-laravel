<?php

use App\Enums\ReportFrequency;
use App\Enums\Role;
use App\Models\Region;
use App\Models\ReportDelivery;
use App\Models\ScheduledReport;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Exceptions;

/*
| Jadwal laporan and Riwayat pengiriman are the BI Lead's (`manage-scheduled-reports`,
| `view-report-deliveries`): every other Role gets the Akses ditolak page. Laporan stays open
| to every Role. The pages render with a Scheduled Report of every Coverage (one inactive)
| and more than a page of sent, failed and queued Report Deliveries.
*/
beforeEach(function () {
    givenBackOfficeData();
    $recipients = User::query()->whereNull('disabled_at')->limit(3)->get();
    $region = Region::query()->orderBy('id')->firstOrFail();
    $store = Store::query()->active()->orderBy('id')->firstOrFail();

    $daily = ScheduledReport::factory()->withRecipients($recipients)->create(['name' => 'Penjualan harian nasional']);
    $weekly = ScheduledReport::factory()->frequency(ReportFrequency::Weekly)->forRegion($region)->withRecipients($recipients)->create();
    ScheduledReport::factory()->frequency(ReportFrequency::Monthly)->forStore($store)->inactive()->withRecipients($recipients)->create();

    ReportDelivery::factory()->of($daily)->count(24)->sequence(fn ($sequence): array => [
        'period_from' => '2026-11-'.str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT),
        'period_to' => '2026-11-'.str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT),
    ])->create();
    ReportDelivery::factory()->of($weekly)->failed()->create(['period_from' => '2026-12-07', 'period_to' => '2026-12-13']);
    ReportDelivery::factory()->of($daily)->pending()->create(['period_from' => '2026-12-14', 'period_to' => '2026-12-14']);
});

dataset('scheduled report pages', [
    'jadwal laporan' => ['scheduled-reports.index', []],
    'jadwal baru' => ['scheduled-reports.index', ['schedule' => 'new']],
    'ubah jadwal' => ['scheduled-reports.index', ['schedule' => 'first']],
    'riwayat pengiriman' => ['report-deliveries.index', []],
    'riwayat pengiriman, halaman 2' => ['report-deliveries.index', ['page' => 2]],
]);

dataset('every role but BI Lead', fn (): array => collect(Role::cases())
    ->reject(Role::BiLead)
    ->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])
    ->all());

/**
 * The query with "first" replaced by the first Scheduled Report's id.
 *
 * @param  array<string, int|string>  $query
 * @return array<string, int|string>
 */
$withIds = fn (array $query): array => array_map(
    fn (int|string $value): int|string => $value === 'first' ? ScheduledReport::query()->orderBy('id')->value('id') : $value,
    $query,
);

test('a BI Lead can open the Scheduled Reports, their forms and the delivery history', function (string $routeName, array $query) use ($withIds) {
    Exceptions::fake();
    $this->actingAs(User::factory()->biLead()->create());

    $this->get(route($routeName, $withIds($query)))->assertOk();

    Exceptions::assertNothingReported();
})->with('scheduled report pages');

test('every other role is refused with the Akses ditolak page', function (string $routeName, array $query, Role $role) use ($withIds) {
    $this->actingAs(User::factory()->withRole($role)->create());

    $this->get(route($routeName, $withIds($query)))
        ->assertForbidden()
        ->assertSee('Akses ditolak');
})->with('scheduled report pages')->with('every role but BI Lead');

test('every role can still open Laporan, the BI Lead with the Scheduled Reports beside it', function (Role $role) {
    Exceptions::fake();
    $this->actingAs(User::factory()->withRole($role)->create());

    $this->get(route('reports.index'))->assertOk();

    Exceptions::assertNothingReported();
})->with(fn (): array => collect(Role::cases())->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])->all());

test('a guest is sent to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['scheduled-reports.index', 'report-deliveries.index']);
