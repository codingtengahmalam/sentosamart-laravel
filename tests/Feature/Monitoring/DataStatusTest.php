<?php

use App\Enums\PullKind;
use App\Enums\StoreDataStatus;
use App\Models\User;
use App\Monitoring\Actions\CheckLateStores;
use App\Monitoring\Actions\DeactivateStore;
use App\Monitoring\Actions\PullFromStoreSystem;
use App\Monitoring\Actions\StartResponding;
use App\Monitoring\Actions\StopResponding;
use App\Monitoring\Reads\DataStatus;
use App\Monitoring\Reads\DataStatusRow;
use Illuminate\Support\Facades\Mail;

/*
| Status data toko: every Store with its last successful Pull per kind, its status (Late from
| the open Late Periods, Not Connected, Deactivated, otherwise on time) and the error of a
| failed Pull newer than its last success. Tuesday 15 December 2026 from 10:00 WIB.
*/
beforeEach(function () {
    givenDemoStores();
    Mail::fake();
    config(['monitoring.pulls.sales_history_days' => 1]);
    $this->t0 = wib('2026-12-15 10:00');
    $this->at = fn (int $minutes) => $this->t0->addMinutes($minutes);
    $this->pullAll = function (string $storeCode, int $minutes): void {
        foreach (PullKind::cases() as $kind) {
            PullFromStoreSystem::for($kind)->handle(demoStore($storeCode), ($this->at)($minutes));
        }
    };
    $this->byCode = fn (array $rows): array => collect($rows)->keyBy('storeCode')->all();
});

it('gives each Store its last successful Pulls, its status and the error of a newer failed Pull', function () {
    User::factory()->biLead()->create();
    ($this->pullAll)('JKT-01', 0);
    ($this->pullAll)('JKT-02', 0);
    ($this->pullAll)('JBR-01', 0);
    app(StopResponding::class)->handle(demoStore('JKT-02'));
    ($this->pullAll)('JKT-02', 30);
    ($this->pullAll)('JKT-02', 60);
    app(StopResponding::class)->handle(demoStore('JKT-01'));
    ($this->pullAll)('JKT-01', 60);
    app(StartResponding::class)->handle(demoStore('JKT-01'));
    ($this->pullAll)('JKT-01', 90);
    app(DeactivateStore::class)->handle(User::factory()->admin()->create(), demoStore('JBR-01'), ($this->at)(100));
    app(CheckLateStores::class)->handle(($this->at)(121));

    $rows = app(DataStatus::class)->handle(($this->at)(125));
    $byCode = ($this->byCode)($rows);

    expect($rows)->toHaveCount(9)
        ->and(collect($rows)->map(fn (DataStatusRow $row): string => $row->status->value)->unique()->values()->all())
        ->toBe([StoreDataStatus::Late->value, StoreDataStatus::NotConnected->value, StoreDataStatus::OnTime->value, StoreDataStatus::Deactivated->value]);

    expect($byCode['JKT-02'])
        ->status->toBe(StoreDataStatus::Late)
        ->lastSalesPullAt->toEqual(($this->at)(0))
        ->lastStockPullAt->toEqual(($this->at)(0))
        ->lastMembersPullAt->toEqual(($this->at)(0))
        ->lateSince->toEqual(($this->at)(121))
        ->lastFailedPullAt->toEqual(($this->at)(60))
        ->lastError->toBe('Sistem toko tidak merespons');
    expect($byCode['JKT-02']->oldestLastSuccessfulPullAt())->toEqual(($this->at)(0));

    expect($byCode['JKT-01'])
        ->status->toBe(StoreDataStatus::OnTime)
        ->lastSalesPullAt->toEqual(($this->at)(90))
        ->lateSince->toBeNull()
        ->lastFailedPullAt->toBeNull()
        ->lastError->toBeNull();

    expect($byCode['JTM-01'])
        ->status->toBe(StoreDataStatus::NotConnected)
        ->lastSalesPullAt->toBeNull()
        ->lastFailedPullAt->toBeNull();
    expect($byCode['JTM-01']->oldestLastSuccessfulPullAt())->toBeNull();

    expect($byCode['JBR-01'])
        ->status->toBe(StoreDataStatus::Deactivated)
        ->lastSalesPullAt->toEqual(($this->at)(0));
});

it('shows a failed Pull of a never connected Store', function () {
    app(StopResponding::class)->handle(demoStore('JTM-01'));
    ($this->pullAll)('JTM-01', 0);

    $row = ($this->byCode)(app(DataStatus::class)->handle(($this->at)(5)))['JTM-01'];

    expect($row)
        ->status->toBe(StoreDataStatus::NotConnected)
        ->lastFailedPullAt->toEqual(($this->at)(0))
        ->lastError->toBe('Sistem toko tidak merespons');
});

it('keeps only the Stores of a status', function () {
    User::factory()->biLead()->create();
    ($this->pullAll)('JKT-01', 0);
    ($this->pullAll)('JKT-02', 0);
    app(StopResponding::class)->handle(demoStore('JKT-02'));
    ($this->pullAll)('JKT-02', 60);
    ($this->pullAll)('JKT-01', 90);
    app(CheckLateStores::class)->handle(($this->at)(121));
    $codes = fn (StoreDataStatus $status): array => collect(app(DataStatus::class)->handle(($this->at)(125), $status))->pluck('storeCode')->all();

    expect($codes(StoreDataStatus::Late))->toBe(['JKT-02'])
        ->and($codes(StoreDataStatus::OnTime))->toBe(['JKT-01'])
        ->and($codes(StoreDataStatus::NotConnected))->toHaveCount(7)
        ->and($codes(StoreDataStatus::Deactivated))->toBe([]);
});

it('stops calling a Store Late once its Late Period is closed', function () {
    User::factory()->biLead()->create();
    ($this->pullAll)('JKT-01', 0);
    app(StopResponding::class)->handle(demoStore('JKT-01'));
    app(CheckLateStores::class)->handle(($this->at)(150));
    app(StartResponding::class)->handle(demoStore('JKT-01'));
    ($this->pullAll)('JKT-01', 160);

    expect(($this->byCode)(app(DataStatus::class)->handle(($this->at)(140)))['JKT-01']->status)->toBe(StoreDataStatus::OnTime)
        ->and(($this->byCode)(app(DataStatus::class)->handle(($this->at)(155)))['JKT-01']->status)->toBe(StoreDataStatus::Late)
        ->and(($this->byCode)(app(DataStatus::class)->handle(($this->at)(165)))['JKT-01']->status)->toBe(StoreDataStatus::OnTime);
});
