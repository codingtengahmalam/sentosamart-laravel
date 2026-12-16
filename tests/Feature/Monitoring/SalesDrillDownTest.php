<?php

use App\Models\Store;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Actions\PullStock;
use App\Monitoring\Reads\HourlySalesRow;
use App\Monitoring\Reads\ProductSalesRow;
use App\Monitoring\Reads\RegionSalesRow;
use App\Monitoring\Reads\SalesByHour;
use App\Monitoring\Reads\SalesByProduct;
use App\Monitoring\Reads\SalesByRegion;
use App\Monitoring\Reads\SalesByStore;
use App\Monitoring\Reads\SalesPeriod;
use App\Monitoring\Reads\SalesSummary;
use App\Monitoring\Reads\StockLevelRow;
use App\Monitoring\Reads\StockLevels;
use App\Monitoring\Reads\StoreSalesRow;

/*
| Every demo Store pulled at Tuesday 15 December 2026, 14.30 WIB with a week of simulated
| history: the simulator's own daily totals are the independent truth. Ported from
| sentosamart-next (lib/monitoring/sales.test.ts, "Drill-down Region › Store › product").
*/
beforeEach(function () {
    config(['monitoring.pulls.sales_history_days' => 7]);
    givenDemoStores();
    $this->referenceTime = wib('2026-12-15 14:30');

    foreach (Store::query()->orderBy('code')->get() as $store) {
        app(PullSales::class)->handle($store, $this->referenceTime);
    }

    $this->lastSevenDays = SalesPeriod::between('2026-12-09', '2026-12-15', $this->referenceTime);
});

it('adds up at every level of the drill-down Region › Store › product, and matches the Store Systems\' own totals', function () {
    $period = $this->lastSevenDays;
    $storeSystemTotal = Store::query()->pluck('code')
        ->sum(fn (string $code): int => array_sum(simulatedDailyTotals($code, $period->from, $period->to, $this->referenceTime)));
    $national = app(SalesSummary::class)->handle($period)->figures;
    $regions = app(SalesByRegion::class)->handle($period);

    expect($national->netSales)->toBe($storeSystemTotal)
        ->and(collect($regions)->sum(fn (RegionSalesRow $region): int => $region->figures->netSales))->toBe($national->netSales)
        ->and(collect($regions)->sum(fn (RegionSalesRow $region): int => $region->figures->transactions))->toBe($national->transactions);

    foreach ($regions as $region) {
        $stores = app(SalesByStore::class)->handle($period, $region->regionId);
        $regionProducts = app(SalesByProduct::class)->handle($period, $region->regionId);

        expect(collect($stores)->pluck('regionName')->unique()->all())->toBe([$region->name])
            ->and(collect($stores)->sum(fn (StoreSalesRow $store): int => $store->figures->netSales))->toBe($region->figures->netSales)
            ->and(collect($stores)->sum(fn (StoreSalesRow $store): int => $store->figures->transactions))->toBe($region->figures->transactions)
            ->and(collect($regionProducts)->sum(fn (ProductSalesRow $product): int => $product->figures->netSales))->toBe($region->figures->netSales);

        foreach ($stores as $store) {
            $products = app(SalesByProduct::class)->handle($period, storeId: $store->storeId);

            expect(collect($products)->sum(fn (ProductSalesRow $product): int => $product->figures->netSales))->toBe($store->figures->netSales);
        }
    }
});

it('gives hours of today that add up to today\'s Net Sales', function () {
    $hours = app(SalesByHour::class)->handle($this->referenceTime);

    expect(collect($hours)->sum(fn (HourlySalesRow $hour): int => $hour->netSales))
        ->toBe(app(SalesSummary::class)->handle(SalesPeriod::today($this->referenceTime))->figures->netSales)
        ->and(collect($hours)->filter(fn (HourlySalesRow $hour): bool => $hour->hour > 14)->sum('netSales'))->toBe(0);
});

it('shows each product\'s current stock when the drill-down reaches one Store', function () {
    $store = demoStore('JKT-01');
    app(PullStock::class)->handle($store, $this->referenceTime);
    $stock = collect(app(StockLevels::class)->handle(storeId: $store->id)[0]->rows)
        ->mapWithKeys(fn (StockLevelRow $row): array => [$row->productCode => $row->quantity]);

    $products = collect(app(SalesByProduct::class)->handle($this->lastSevenDays, storeId: $store->id));

    expect($products->filter(fn (ProductSalesRow $row): bool => $row->currentStock !== null)->count())->toBeGreaterThan(0);
    $products->each(fn (ProductSalesRow $row) => expect($row->currentStock)->toBe($stock->get($row->code)));
    expect(collect(app(SalesByProduct::class)->handle($this->lastSevenDays))->pluck('currentStock')->filter()->all())->toBe([]);
});
