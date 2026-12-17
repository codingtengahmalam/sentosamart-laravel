<?php

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Enums\StoreStatus;
use App\Monitoring\Actions\PullFromStoreSystem;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Reads\DailyNetSales;
use App\Monitoring\Simulator\Simulator;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    givenDemoStores();
    /** Tuesday 15 December 2026, 10:00 WIB. */
    $this->referenceTime = wib('2026-12-15 10:00');
    /** Keeps a first Pull small: 3 days of history instead of 90. */
    $this->withShortHistory = fn () => config(['monitoring.pulls.sales_history_days' => 3]);
});

it('imports 90 days of history on a first Pull by default', function () {
    $store = demoStore('JKT-01');

    app(PullSales::class)->handle($store, $this->referenceTime);

    $ours = app(DailyNetSales::class)->handle($store, '2026-01-01', '2026-12-31');
    expect($ours)
        ->toHaveCount(91)
        ->toBe(simulatedDailyTotals('JKT-01', '2026-09-16', '2026-12-15', $this->referenceTime));
    expect(array_key_first($ours))->toBe('2026-09-16');
});

it('imports the history on a first Pull and turns the Store connected with its Region locked', function () {
    ($this->withShortHistory)();
    $store = demoStore('JKT-01');

    $result = app(PullSales::class)->handle($store, $this->referenceTime);

    expect($result)
        ->outcome->toBe(PullOutcome::Success)
        ->firstPull->toBeTrue()
        ->becameConnected->toBeTrue();
    expect($store->fresh())
        ->status->toBe(StoreStatus::Connected)
        ->isRegionLocked()->toBeTrue()
        ->connected_at->toEqual($this->referenceTime)
        ->lastSuccessfulPullAt(PullKind::Sales)->toEqual($this->referenceTime);
    expect(app(DailyNetSales::class)->handle($store, '2026-12-12', '2026-12-15'))
        ->toBe(simulatedDailyTotals('JKT-01', '2026-12-12', '2026-12-15', $this->referenceTime))
        ->toHaveCount(4);
    expect($store->pulls()->sole())
        ->kind->toBe(PullKind::Sales)
        ->outcome->toBe(PullOutcome::Success)
        ->reference_time->toEqual($this->referenceTime)
        ->record_count->toBe($result->recordCount);
});

it('brings in the sales since the last Pull on a later Pull', function () {
    ($this->withShortHistory)();
    $store = demoStore('JKT-01');
    app(PullSales::class)->handle($store, $this->referenceTime);

    $result = app(PullSales::class)->handle($store, $this->referenceTime->addHours(4));

    expect($result)
        ->outcome->toBe(PullOutcome::Success)
        ->firstPull->toBeFalse()
        ->becameConnected->toBeFalse();
    expect(app(DailyNetSales::class)->handle($store, '2026-12-15', '2026-12-15'))
        ->toBe(simulatedDailyTotals('JKT-01', '2026-12-15', '2026-12-15', $this->referenceTime->addHours(4)));
    expect($store->fresh()->lastSuccessfulPullAt(PullKind::Sales))->toEqual($this->referenceTime->addHours(4));
});

it('never duplicates sale lines when an overlapping window is pulled again', function () {
    ($this->withShortHistory)();
    $store = demoStore('JKT-01');
    $evening = $this->referenceTime->addHours(8);
    $lastHour = simulatedStoreSystem('JKT-01')->salesLines($evening->subHour(), $evening);
    app(PullSales::class)->handle($store, $evening);
    $linesOnce = $store->saleLines()->count();
    $totalsOnce = app(DailyNetSales::class)->handle($store, '2026-12-12', '2026-12-15');

    $again = app(PullSales::class)->handle($store, $evening);

    expect($lastHour)->not->toBeEmpty();
    expect($again->recordCount)->toBe(count($lastHour));
    expect($store->saleLines()->count())->toBe($linesOnce);
    expect(app(DailyNetSales::class)->handle($store, '2026-12-12', '2026-12-15'))->toBe($totalsOnce);
});

it('records a failing Store System as a failed Pull with its error, and the next Pull still works', function () {
    ($this->withShortHistory)();
    $store = demoStore('JBR-02');
    app(Simulator::class)->scenarios()->stopResponding('JBR-02');

    $failed = app(PullSales::class)->handle($store, $this->referenceTime);

    expect($failed)
        ->outcome->toBe(PullOutcome::Failed)
        ->error->toBe('Sistem toko tidak merespons')
        ->becameConnected->toBeFalse();
    expect($store->pulls()->sole())
        ->outcome->toBe(PullOutcome::Failed)
        ->error->toBe('Sistem toko tidak merespons')
        ->reference_time->toEqual($this->referenceTime);
    expect($store->fresh())
        ->status->toBe(StoreStatus::NotConnected)
        ->isRegionLocked()->toBeFalse()
        ->lastSuccessfulPullAt(PullKind::Sales)->toBeNull();
    expect($store->saleLines()->count())->toBe(0);

    app(Simulator::class)->scenarios()->respondAgain('JBR-02');
    $next = app(PullSales::class)->handle($store, $this->referenceTime->addHours(1));

    expect($next)
        ->outcome->toBe(PullOutcome::Success)
        ->firstPull->toBeTrue()
        ->becameConnected->toBeTrue();
    expect(app(DailyNetSales::class)->handle($store, '2026-12-12', '2026-12-15'))
        ->toBe(simulatedDailyTotals('JBR-02', '2026-12-12', '2026-12-15', $this->referenceTime->addHours(1)));
});

it('records a refused access token as a failed Pull', function () {
    ($this->withShortHistory)();
    $store = demoStore('JTM-01');
    $store->update(['access_token' => 'salah']);

    $result = app(PullSales::class)->handle($store, $this->referenceTime);

    expect($result)
        ->outcome->toBe(PullOutcome::Failed)
        ->error->toBe('Token akses ditolak');
    expect($store->fresh()->status)->toBe(StoreStatus::NotConnected);
});

it('skips a Deactivated Store without recording a Pull', function () {
    ($this->withShortHistory)();
    $store = demoStore('JTM-03');
    $store->forceFill(['status' => StoreStatus::Deactivated, 'deactivated_at' => $this->referenceTime->subDay()])->save();

    $result = app(PullSales::class)->handle($store, $this->referenceTime);

    expect($result->outcome)->toBe(PullOutcome::Skipped);
    expect($store->pulls()->count())->toBe(0);
    expect($store->saleLines()->count())->toBe(0);
    expect($store->fresh()->status)->toBe(StoreStatus::Deactivated);
});

it('skips a Store deactivated after the caller loaded it', function () {
    ($this->withShortHistory)();
    $loadedBeforehand = demoStore('JTM-03');
    demoStore('JTM-03')->forceFill(['status' => StoreStatus::Deactivated, 'deactivated_at' => $this->referenceTime->subDay()])->save();

    $result = app(PullSales::class)->handle($loadedBeforehand, $this->referenceTime);

    expect($result->outcome)->toBe(PullOutcome::Skipped);
    expect($loadedBeforehand->pulls()->count())->toBe(0);
    expect($loadedBeforehand->saleLines()->count())->toBe(0);
});

it('does not run while another Pull of the same Store and kind holds the lock', function () {
    ($this->withShortHistory)();
    $store = demoStore('JKT-02');
    $runningPull = Cache::lock(PullFromStoreSystem::lockKey($store, PullKind::Sales), 60);
    $runningPull->get();

    $result = app(PullSales::class)->handle($store, $this->referenceTime);

    expect($result->outcome)->toBe(PullOutcome::Locked);
    expect($store->pulls()->count())->toBe(0);
    expect($store->saleLines()->count())->toBe(0);

    $runningPull->release();

    expect(app(PullSales::class)->handle($store, $this->referenceTime)->outcome)->toBe(PullOutcome::Success);
});
