<?php

use App\Enums\ReportCoverageKind;
use App\Enums\ReportFrequency;
use App\Enums\Role;
use App\Enums\StoreStatus;
use App\Models\Region;
use App\Models\ReportDelivery;
use App\Models\ScheduledReport;
use App\Models\User;
use App\Monitoring\Actions\CreateScheduledReport;
use App\Monitoring\Actions\DeleteScheduledReport;
use App\Monitoring\Actions\UpdateScheduledReport;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/*
| A BI Lead manages Scheduled Reports: a name, a frequency, a Report Coverage and recipients
| from the active users. No other Role may.
*/
beforeEach(function () {
    givenDemoStores();
    $this->biLead = User::factory()->biLead()->create();
    $this->analyst = User::factory()->biAnalyst()->create();
    $this->jabodetabek = Region::query()->where('name', 'Jabodetabek')->firstOrFail();
});

it('lets a BI Lead create a Scheduled Report for any Coverage and active users', function () {
    $report = app(CreateScheduledReport::class)->handle(
        $this->biLead,
        ' Penjualan mingguan Jabodetabek ',
        ReportFrequency::Weekly,
        ReportCoverageKind::Region,
        $this->jabodetabek->id,
        null,
        [$this->analyst->id, $this->biLead->id],
    );

    expect($report->fresh())
        ->name->toBe('Penjualan mingguan Jabodetabek')
        ->frequency->toBe(ReportFrequency::Weekly)
        ->coverage_kind->toBe(ReportCoverageKind::Region)
        ->region_id->toBe($this->jabodetabek->id)
        ->created_by->toBe($this->biLead->id)
        ->is_active->toBeTrue()
        ->and($report->recipients()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$this->analyst->id, $this->biLead->id])->sort()->values()->all());
});

it('refuses a Scheduled Report that is not complete', function (Closure $input, string $field) {
    $arguments = [
        'name' => 'Harian',
        'frequency' => ReportFrequency::Daily,
        'coverageKind' => ReportCoverageKind::AllStores,
        'regionId' => null,
        'storeId' => null,
        'recipientIds' => [$this->analyst->id],
        ...$input(),
    ];

    expect(fn () => app(CreateScheduledReport::class)->handle($this->biLead, ...$arguments))
        ->toThrow(fn (ValidationException $exception) => expect($exception->errors())->toHaveKey($field));
    expect(ScheduledReport::query()->count())->toBe(0);
})->with([
    'no name' => [fn (): array => ['name' => '  '], 'name'],
    'no recipient' => [fn (): array => ['recipientIds' => []], 'recipient_ids'],
    'a disabled recipient' => [fn (): array => ['recipientIds' => [User::factory()->biAnalyst()->disabled()->create()->id]], 'recipient_ids.0'],
    'a Region Coverage without a Region' => [fn (): array => ['coverageKind' => ReportCoverageKind::Region], 'region_id'],
    'a Store Coverage without a Store' => [fn (): array => ['coverageKind' => ReportCoverageKind::Store], 'store_id'],
    'a Deactivated Store' => [fn (): array => ['coverageKind' => ReportCoverageKind::Store, 'storeId' => tap(demoStore('JKT-01'), fn ($store) => $store->forceFill(['status' => StoreStatus::Deactivated, 'deactivated_at' => now()])->save())->id], 'store_id'],
]);

it('lets a BI Lead change a Scheduled Report, its recipients and whether it is active', function () {
    $report = ScheduledReport::factory()->withRecipients([$this->biLead])->create();
    $store = demoStore('JBR-01');

    app(UpdateScheduledReport::class)->handle($this->biLead, $report, 'Bulanan Bandung', ReportFrequency::Monthly, ReportCoverageKind::Store, null, $store->id, [$this->analyst->id], active: false);

    expect($report->fresh())
        ->name->toBe('Bulanan Bandung')
        ->frequency->toBe(ReportFrequency::Monthly)
        ->coverage_kind->toBe(ReportCoverageKind::Store)
        ->store_id->toBe($store->id)
        ->region_id->toBeNull()
        ->is_active->toBeFalse()
        ->and($report->recipients()->pluck('users.id')->all())->toBe([$this->analyst->id]);
});

it('deletes a Scheduled Report and keeps its delivery history', function () {
    $report = ScheduledReport::factory()->withRecipients([$this->biLead])->create(['name' => 'Harian nasional']);
    $delivery = ReportDelivery::factory()->of($report)->create();

    app(DeleteScheduledReport::class)->handle($this->biLead, $report);

    expect(ScheduledReport::query()->count())->toBe(0)
        ->and($delivery->fresh())->scheduled_report_id->toBeNull()->report_name->toBe('Harian nasional');
});

it('lets no other Role manage Scheduled Reports', function (Role $role) {
    $actor = User::factory()->withRole($role)->create();
    $report = ScheduledReport::factory()->withRecipients([$this->biLead])->create();
    $input = ['Harian', ReportFrequency::Daily, ReportCoverageKind::AllStores, null, null, [$this->analyst->id]];

    expect(fn () => app(CreateScheduledReport::class)->handle($actor, ...$input))->toThrow(AuthorizationException::class)
        ->and(fn () => app(UpdateScheduledReport::class)->handle($actor, $report, ...$input))->toThrow(AuthorizationException::class)
        ->and(fn () => app(DeleteScheduledReport::class)->handle($actor, $report))->toThrow(AuthorizationException::class)
        ->and(fn () => app(CreateScheduledReport::class)->handle(User::factory()->biLead()->disabled()->create(), ...$input))->toThrow(AuthorizationException::class);
    expect(ScheduledReport::query()->count())->toBe(1);
})->with(fn (): array => collect(Role::cases())->reject(Role::BiLead)->mapWithKeys(fn (Role $role): array => [$role->name => [$role]])->all());
