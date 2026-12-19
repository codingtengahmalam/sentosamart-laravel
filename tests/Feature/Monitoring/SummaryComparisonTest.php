<?php

use App\Enums\SalesBaseline;
use App\Enums\StoreStatus;
use App\Models\User;
use App\Services\Reads\RegionSalesRow;
use App\Services\Reads\SalesByHour;
use App\Services\Reads\SalesByRegion;
use App\Services\Reads\SalesByStore;
use App\Services\Reads\SalesComparison;
use App\Services\Reads\SalesFigures;
use App\Services\Reads\StoreSalesRow;
use Mockery\MockInterface;

/*
| The comparison card of Ringkasan ("Penjualan per wilayah", or "per toko" once a Region is
| chosen) over the pulled demo data, with the comparison rows written down here so each
| case has the baselines and Late Stores it needs. The hourly chart is left empty, so the
| only "Rata-rata Selasa" legend on the page is the comparison card's.
*/
beforeEach(function () {
    $this->travelTo(wib('2026-12-15 14:30'));
    givenPulledSales();
    $this->mock(SalesByHour::class, fn (MockInterface $mock) => $mock->shouldReceive('handle')->andReturn([]));
    $this->actingAs(User::factory()->admin()->create());
});

/**
 * Today's Net Sales against one baseline day of `$baselineNetSales`.
 */
function comparedWith(int $netSales, int $baselineNetSales): SalesComparison
{
    return new SalesComparison(SalesBaseline::WeekdayAverage, 1, new SalesFigures($netSales, 1, 0, 0), new SalesFigures($baselineNetSales, 1, 0, 0));
}

/**
 * @param  list<RegionSalesRow>  $rows
 */
function givenRegionComparison(array $rows): void
{
    givenRowsOf(SalesByRegion::class, $rows);
}

/**
 * Makes a sales read return `$rows` from handle(), while its other methods (the exports'
 * query()) still run for real.
 *
 * @param  class-string  $read
 * @param  list<object>  $rows
 */
function givenRowsOf(string $read, array $rows): void
{
    $proxy = Mockery::mock(app($read));
    $proxy->shouldReceive('handle')->andReturn($rows);
    app()->instance($read, $proxy);
}

test('the comparison legend lists the weekday average only when a row has one', function (bool $hasBaseline, bool $listsAverage) {
    givenRegionComparison([
        new RegionSalesRow(1, 'Jabodetabek', 2, 2, 0, new SalesFigures(80_000, 2, 0, 0), $hasBaseline ? comparedWith(80_000, 100_000) : null),
        new RegionSalesRow(2, 'Jawa Barat', 1, 1, 0, new SalesFigures(40_000, 1, 0, 0), null),
    ]);

    $response = $this->get(route('dashboard', ['region' => '', 'tab' => 'locations']));

    $response->assertOk();

    if ($listsAverage) {
        $response->assertSee('Rata-rata Selasa');
    } else {
        $response->assertDontSee('Rata-rata Selasa');
    }
})->with([
    'a row with a baseline' => [true, true],
    'no row with a baseline' => [false, false],
]);

test('region rows show their Store count and Net Sales per connected Store', function () {
    givenRegionComparison([
        new RegionSalesRow(1, 'Jabodetabek', 50, 48, 0, new SalesFigures(1_939_200_000, 1, 0, 0), null),
        new RegionSalesRow(2, 'Wilayah Baru', 3, 0, 0, SalesFigures::zero(), null),
    ]);

    $response = $this->get(route('dashboard', ['region' => '', 'tab' => 'locations']));

    $response->assertOk()
        ->assertSee('Jabodetabek, 50 toko · Rp40,4 jt per toko')
        ->assertSee('Wilayah Baru, 3 toko')
        ->assertDontSee('Wilayah Baru, 3 toko ·');
});

test('a Late Store shows no change in the store comparison, as in the store table', function () {
    $store = demoStore('JKT-02');
    givenRowsOf(SalesByStore::class, [
        new StoreSalesRow(101, 'JKT-91', 'SM Telat', $store->region_id, 'Jabodetabek', StoreStatus::Connected, new SalesFigures(62_500, 1, 0, 0), comparedWith(62_500, 100_000), now()->toImmutable()->subHours(3), true),
        new StoreSalesRow(102, 'JKT-92', 'SM Tepat', $store->region_id, 'Jabodetabek', StoreStatus::Connected, new SalesFigures(110_000, 1, 0, 0), comparedWith(110_000, 100_000), now()->toImmutable(), false),
    ]);

    $response = $this->get(route('dashboard', ['region' => $store->region_id, 'tab' => 'locations']));

    $response->assertOk()
        ->assertSee('belum lengkap')
        ->assertDontSee('37,5%')
        ->assertSee('10,0%');
});
