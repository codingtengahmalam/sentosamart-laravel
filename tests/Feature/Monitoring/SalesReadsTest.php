<?php

use App\Enums\SaleLineType;
use App\Enums\SalesBaseline;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\CheckLateStores;
use App\Monitoring\Actions\DeactivateStore;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Reads\HourlySalesRow;
use App\Monitoring\Reads\ProductSalesRow;
use App\Monitoring\Reads\RegionSalesRow;
use App\Monitoring\Reads\SalesByHour;
use App\Monitoring\Reads\SalesByProduct;
use App\Monitoring\Reads\SalesByRegion;
use App\Monitoring\Reads\SalesByStore;
use App\Monitoring\Reads\SalesPeriod;
use App\Monitoring\Reads\SalesSummary;
use App\Monitoring\Reads\StoreSalesRow;
use Illuminate\Support\Facades\Mail;

/*
| Tuesday 15 December 2026, 14.30 WIB is the Reference Time. Today:
| - JKT-01: transaction A sells 100.000 (member card M1) and 30.000 of another product, then
|   voids that 30.000; B sells 50.000; C returns 20.000. Net Sales 130.000, 2 transactions.
| - JKT-02: D sells 200.000; E sells 40.000 and 10.000 (member card M2) and voids the 10.000.
|   Net Sales 240.000, 2 transactions. It sold 70.000 on 10 and 30.000 on 14 December: too
|   little history for a weekday baseline.
| - JBR-01: F sells 90.000; G returns 5.000. Net Sales 85.000, 1 transaction.
| On the 4 previous Tuesdays JKT-01 sold 120.000, 80.000, 100.000 less a 20.000 return, and
| 160.000 by 14.30 (440.000, an average of 110.000), plus 999.000 at 16.00 on 8 December;
| JBR-01 sold 100.000 at 09.00 each Tuesday. JBR-02 is Late.
*/
beforeEach(function () {
    config(['monitoring.pulls.sales_history_days' => 60]);
    givenDemoStores();
    givenScriptedStoreSystems([
        'JKT-01' => ['lines' => [
            scriptedSaleLine('2026-12-15 09:00', 100_000, card: 'M1', product: 'SM00001', transaction: 'A', lineNo: 1),
            scriptedSaleLine('2026-12-15 09:00', 30_000, card: 'M1', product: 'SM00002', transaction: 'A', lineNo: 2),
            scriptedSaleLine('2026-12-15 09:00', -30_000, card: 'M1', type: SaleLineType::Void, product: 'SM00002', transaction: 'A', lineNo: 3),
            scriptedSaleLine('2026-12-15 11:00', 50_000, product: 'SM00001'),
            scriptedSaleLine('2026-12-15 12:00', -20_000, type: SaleLineType::Return, product: 'SM00001'),
            scriptedSaleLine('2026-12-08 10:00', 120_000),
            scriptedSaleLine('2026-12-08 16:00', 999_000),
            scriptedSaleLine('2026-12-01 10:00', 80_000),
            scriptedSaleLine('2026-11-24 10:00', 100_000),
            scriptedSaleLine('2026-11-24 11:00', -20_000, type: SaleLineType::Return),
            scriptedSaleLine('2026-11-17 10:00', 160_000),
        ]],
        'JKT-02' => ['lines' => [
            scriptedSaleLine('2026-12-15 10:00', 200_000, product: 'SM00003'),
            scriptedSaleLine('2026-12-15 13:00', 40_000, card: 'M2', product: 'SM00001', transaction: 'E', lineNo: 1),
            scriptedSaleLine('2026-12-15 13:00', 10_000, card: 'M2', product: 'SM00002', transaction: 'E', lineNo: 2),
            scriptedSaleLine('2026-12-15 13:00', -10_000, card: 'M2', type: SaleLineType::Void, product: 'SM00002', transaction: 'E', lineNo: 3),
            scriptedSaleLine('2026-12-10 12:00', 70_000),
            scriptedSaleLine('2026-12-14 12:00', 30_000),
        ]],
        'JBR-01' => ['lines' => [
            scriptedSaleLine('2026-12-15 08:00', 90_000, product: 'SM00003'),
            scriptedSaleLine('2026-12-15 14:00', -5_000, type: SaleLineType::Return, product: 'SM00003'),
            scriptedSaleLine('2026-12-08 09:00', 100_000),
            scriptedSaleLine('2026-12-01 09:00', 100_000),
            scriptedSaleLine('2026-11-24 09:00', 100_000),
            scriptedSaleLine('2026-11-17 09:00', 100_000),
        ]],
    ]);

    $this->referenceTime = wib('2026-12-15 14:30');
    foreach (Store::query()->where('code', '!=', 'JBR-02')->orderBy('code')->get() as $store) {
        app(PullSales::class)->handle($store, $this->referenceTime);
    }
    // JBR-02 connected at 12.00 and was not pulled since: Late at 14.30.
    Mail::fake();
    app(PullSales::class)->handle(demoStore('JBR-02'), wib('2026-12-15 12:00'));
    app(CheckLateStores::class)->handle($this->referenceTime);

    $this->today = SalesPeriod::today($this->referenceTime);
    $this->storeRow = fn (string $code, ?SalesPeriod $period = null): ?StoreSalesRow => collect(app(SalesByStore::class)->handle($period ?? $this->today))
        ->first(fn (StoreSalesRow $row): bool => $row->code === $code);
    $this->regionRow = fn (string $name, ?SalesPeriod $period = null): ?RegionSalesRow => collect(app(SalesByRegion::class)->handle($period ?? $this->today))
        ->first(fn (RegionSalesRow $row): bool => $row->name === $name);
});

it('totals today\'s Net Sales per Store, per Region and nationally, with returns and voids taken off', function () {
    expect(($this->storeRow)('JKT-01')->figures)->toMatchObject(['netSales' => 130_000, 'transactions' => 2, 'memberNetSales' => 100_000])
        ->and(($this->storeRow)('JKT-02')->figures)->toMatchObject(['netSales' => 240_000, 'transactions' => 2, 'memberNetSales' => 40_000])
        ->and(($this->storeRow)('JBR-01')->figures)->toMatchObject(['netSales' => 85_000, 'transactions' => 1, 'memberNetSales' => 0])
        ->and(($this->storeRow)('JTM-01')->figures)->toMatchObject(['netSales' => 0, 'transactions' => 0]);

    expect(($this->regionRow)('Jabodetabek'))->toMatchObject(['storeCount' => 3])
        ->and(($this->regionRow)('Jabodetabek')->figures)->toMatchObject(['netSales' => 370_000, 'transactions' => 4])
        ->and(($this->regionRow)('Jawa Barat')->figures->netSales)->toBe(85_000)
        ->and(($this->regionRow)('Jawa Timur')->figures->netSales)->toBe(0);

    $national = app(SalesSummary::class)->handle($this->today);
    expect($national->figures)->toMatchObject(['netSales' => 455_000, 'transactions' => 5, 'memberNetSales' => 140_000])
        ->and($national->figures->averagePerTransaction())->toBe(91_000.0)
        ->and($national->figures->memberShare())->toBe(140_000 / 455_000)
        ->and($national)->toMatchObject(['storeCount' => 9, 'regionCount' => 3]);
});

it('compares today with the average of the 4 previous same weekdays up to the same time of day, only for Stores that have them', function () {
    $jkt01 = ($this->storeRow)('JKT-01')->comparison;
    expect($jkt01->baselineNetSales())->toBe(110_000)
        ->and($jkt01->netSalesChangePercent())->toBe(80_000 * 100 / 440_000)
        ->and(($this->storeRow)('JBR-01')->comparison->netSalesChangePercent())->toBe(-15.0)
        ->and(($this->storeRow)('JKT-02')->comparison)->toBeNull();

    expect(($this->regionRow)('Jabodetabek')->comparison->netSalesChangePercent())->toBe(80_000 * 100 / 440_000)
        ->and(($this->regionRow)('Jawa Timur')->comparison)->toBeNull();

    // JKT-01 and JBR-01: 215.000 and 3 transactions today, against 840.000 and 8 over 4 days.
    $national = app(SalesSummary::class)->handle($this->today)->comparison;
    expect($national->basis)->toBe(SalesBaseline::WeekdayAverage)
        ->and($national->baselineNetSales())->toBe(210_000)
        ->and($national->netSalesChangePercent())->toBe(20_000 * 100 / 840_000)
        ->and($national->transactionsChangePercent())->toBe(50.0)
        ->and($national->averagePerTransactionChangePercent())->toEqualWithDelta((215_000 / 3 - 105_000) * 100 / 105_000, 1e-9)
        ->and($national->memberSharePoints())->toEqualWithDelta(100_000 / 215_000 * 100, 1e-9);
});

it('marks the Stores that are Late at the Reference Time', function () {
    expect(collect(app(SalesByStore::class)->handle($this->today))->where('isLate', true)->pluck('code')->all())->toBe(['JBR-02'])
        ->and(($this->regionRow)('Jawa Barat')->lateStoreCount)->toBe(1)
        ->and(app(SalesSummary::class)->handle($this->today)->lateStoreCount)->toBe(1);
});

it('gives the oldest last sales Pull of the connected Stores, for the data-freshness pill', function () {
    expect(app(SalesSummary::class)->handle($this->today)->oldestLastSalesPullAt?->equalTo(wib('2026-12-15 12:00')))->toBeTrue()
        ->and(app(SalesSummary::class)->handle($this->today, demoStore('JKT-01')->region_id)->oldestLastSalesPullAt?->equalTo($this->referenceTime))->toBeTrue();
});

it('gives today\'s Net Sales per WIB hour with the weekday average of whole baseline days per hour', function () {
    $hours = collect(app(SalesByHour::class)->handle($this->referenceTime))
        ->mapWithKeys(fn (HourlySalesRow $row): array => [$row->hour => [$row->netSales, $row->weekdayAverage]]);

    // JKT-01 and JBR-01 have a baseline; 999.000 at 16.00 on 8 December counts for the whole-day average line.
    $expected = array_fill(0, 24, [0, 0]);
    $expected[8] = [90_000, 0];
    $expected[9] = [100_000, 100_000];
    $expected[10] = [200_000, 115_000];
    $expected[11] = [50_000, -5_000];
    $expected[12] = [-20_000, 0];
    $expected[13] = [40_000, 0];
    $expected[14] = [-5_000, 0];
    $expected[16] = [0, 249_750];
    expect($hours->all())->toBe($expected);

    $withoutBaseline = app(SalesByHour::class)->handle($this->referenceTime, storeId: demoStore('JKT-02')->id);
    expect(collect($withoutBaseline)->pluck('weekdayAverage')->unique()->all())->toBe([null])
        ->and(collect($withoutBaseline)->sum('netSales'))->toBe(240_000);
});

it('gives the products sold at a Store and in a Region, leaving out a product whose sale was voided', function () {
    $products = fn (?int $regionId = null, ?int $storeId = null): array => collect(app(SalesByProduct::class)->handle($this->today, $regionId, $storeId))
        ->mapWithKeys(fn (ProductSalesRow $row): array => [$row->code => [$row->figures->netSales, $row->quantity, $row->comparison?->netSalesChangePercent()]])
        ->all();
    $jabodetabek = demoStore('JKT-01')->region_id;

    expect($products(storeId: demoStore('JKT-01')->id))->toBe(['SM00001' => [130_000, 1, 80_000 * 100 / 440_000]])
        ->and($products(regionId: $jabodetabek))->toBe([
            'SM00003' => [200_000, 1, null],
            'SM00001' => [170_000, 2, 80_000 * 100 / 440_000],
        ]);
});

it('leaves a Deactivated Store out of today but keeps it for a past range it sold in', function () {
    $admin = User::factory()->admin()->create();
    app(DeactivateStore::class)->handle($admin, demoStore('JKT-02'), wib('2026-12-15 14:00'));
    app(DeactivateStore::class)->handle($admin, demoStore('JTM-03'), wib('2026-12-15 14:00'));
    $lastWeek = SalesPeriod::between('2026-12-08', '2026-12-14', $this->referenceTime);

    expect(($this->storeRow)('JKT-02'))->toBeNull()
        ->and(($this->regionRow)('Jabodetabek'))->toMatchObject(['storeCount' => 2])
        ->and(($this->regionRow)('Jabodetabek')->figures->netSales)->toBe(130_000)
        ->and(app(SalesSummary::class)->handle($this->today))->toMatchObject(['storeCount' => 7])
        ->and(app(SalesSummary::class)->handle($this->today)->figures->netSales)->toBe(215_000);

    expect(($this->storeRow)('JKT-02', $lastWeek)->figures->netSales)->toBe(100_000)
        ->and(($this->storeRow)('JTM-03', $lastWeek))->toBeNull()
        ->and(($this->regionRow)('Jabodetabek', $lastWeek)->figures->netSales)->toBe(1_219_000)
        ->and(app(SalesSummary::class)->handle($lastWeek)->figures->netSales)->toBe(1_319_000);
});

it('compares any other period with the period of the same length before it, up to the same time of day when it reaches today', function () {
    // 8–14 December against 1–7 December: JKT-01 80.000 and JBR-01 100.000.
    $lastWeek = app(SalesSummary::class)->handle(SalesPeriod::between('2026-12-14', '2026-12-08', $this->referenceTime))->comparison;
    expect($lastWeek->basis)->toBe(SalesBaseline::PreviousPeriod)
        ->and($lastWeek->baselineNetSales())->toBe(180_000)
        ->and($lastWeek->netSalesChangePercent())->toBe((1_319_000 - 180_000) * 100 / 180_000);

    // 9–15 December up to 14.30 (today's 455.000 plus JKT-02's 100.000 on 10 and 14 December)
    // against 2–8 December up to 14.30, so without the 999.000 at 16.00 on 8 December.
    $sevenDays = app(SalesSummary::class)->handle(SalesPeriod::between('2026-12-09', '2026-12-15', $this->referenceTime));
    expect($sevenDays->figures->netSales)->toBe(555_000)
        ->and($sevenDays->comparison->baselineNetSales())->toBe(220_000)
        ->and($sevenDays->comparison->netSalesChangePercent())->toBe((555_000 - 220_000) * 100 / 220_000);
});
