<?php

use App\Enums\AlertKind;
use App\Enums\Role;
use App\Enums\SaleLineType;
use App\Enums\StoreStatus;
use App\Models\Product;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\CheckLateStores;
use App\Monitoring\Actions\ForceOutOfStock;
use App\Monitoring\Actions\PullMembers;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Actions\PullStock;
use App\Monitoring\Actions\RaiseAlert;
use App\Monitoring\Actions\SeedDemoData;
use App\Monitoring\Actions\StopResponding;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\Simulator\Simulator;
use App\Monitoring\StoreSystem\DailyNetSalesData;
use App\Monitoring\StoreSystem\MemberData;
use App\Monitoring\StoreSystem\SaleLineData;
use App\Monitoring\StoreSystem\StockBatchData;
use App\Monitoring\StoreSystem\StoreSystem;
use App\Monitoring\StoreSystem\StoreSystemResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\ScriptedStoreSystems;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * The demo's 3 Regions, 9 Not Connected Stores (pointing at the simulator) and 200 products.
 */
function givenDemoStores(): void
{
    app(SeedDemoData::class)->handle(
        (string) config('monitoring.simulator.base_url'),
        (string) config('monitoring.simulator.access_token'),
    );
}

/**
 * A WIB wall-clock time as an instant, e.g. wib('2026-12-15 10:00').
 */
function wib(string $dateTime): CarbonImmutable
{
    return CarbonImmutable::parse($dateTime, BusinessDay::TIMEZONE);
}

/**
 * A demo Store's simulated Store System, called in-process with the simulator's access token.
 */
function simulatedStoreSystem(string $code): StoreSystem
{
    return app(Simulator::class)->storeSystem($code, (string) config('monitoring.simulator.access_token'));
}

/**
 * The simulator's own Net Sales per Business Day of a Store, as its Store System reports them.
 *
 * @return array<string, int>
 */
function simulatedDailyTotals(string $code, string $from, string $to, CarbonImmutable $asOf): array
{
    return collect(simulatedStoreSystem($code)->dailyTotals($from, $to, $asOf))
        ->mapWithKeys(fn (DailyNetSalesData $day): array => [$day->businessDay => $day->netSales])
        ->all();
}

/**
 * A demo Store by code.
 */
function demoStore(string $code): Store
{
    return Store::query()->where('code', $code)->firstOrFail();
}

/**
 * A product a demo Store has on the shelf at an instant, by the simulator: a stock Pull then
 * makes it a Carried Product of that Store.
 */
function productOnShelf(string $storeCode, CarbonImmutable $at): string
{
    return collect(simulatedStoreSystem($storeCode)->stock($at))
        ->filter(fn (StockBatchData $batch): bool => $batch->quantity > 0)
        ->pluck('productCode')
        ->sort()
        ->first();
}

/**
 * Makes every Pull read Store Systems that answer from data the test writes down, by Store
 * code, instead of the simulator. Change the returned object's `$stores` between Pulls.
 *
 * @param  array<string, array{members?: list<MemberData>, lines?: list<SaleLineData>, stock?: list<StockBatchData>|Closure(CarbonImmutable): list<StockBatchData>}>  $stores
 */
function givenScriptedStoreSystems(array $stores): ScriptedStoreSystems
{
    $scripted = new ScriptedStoreSystems($stores);
    app()->instance(StoreSystemResolver::class, $scripted);

    return $scripted;
}

/**
 * A Member as a Store System sends it.
 */
function scriptedMember(string $cardNo, string $name, string $joinDate, string $homeStoreCode = 'JKT-01', string $phone = '081200000000'): MemberData
{
    return new MemberData($cardNo, $name, $phone, $joinDate, $homeStoreCode);
}

/**
 * A one-line transaction of the catalog's first product at a WIB time, e.g.
 * scriptedSaleLine('2026-12-10 12:00', 40_000, card: 'F'). A return or void is negative.
 * Pass `product` for another product code, and `transaction` with `lineNo` to put several
 * lines (e.g. a sale and its void) in one transaction.
 */
function scriptedSaleLine(
    string $at,
    int $netAmount,
    ?string $card = null,
    SaleLineType $type = SaleLineType::Sale,
    ?string $product = null,
    ?string $transaction = null,
    int $lineNo = 1,
    ?int $quantity = null,
): SaleLineData {
    static $transactionCount = 0;
    $transactionCount++;

    return new SaleLineData(
        transactionNo: $transaction ?? "T{$transactionCount}",
        lineNo: $lineNo,
        time: wib($at),
        type: $type,
        productCode: $product ?? Product::query()->orderBy('code')->value('code'),
        quantity: $quantity ?? ($type === SaleLineType::Sale ? 1 : -1),
        netAmount: $netAmount,
        memberCardNo: $card,
    );
}

/**
 * The demo Regions and Stores plus a connected and a Deactivated Store, a Region with no
 * Regional Manager, and a user of every Role, so every back-office page renders real rows.
 */
function givenBackOfficeData(): void
{
    givenDemoStores();

    $region = Region::query()->orderBy('id')->firstOrFail();
    Store::query()->whereKey(Store::query()->orderBy('id')->value('id'))
        ->update(['status' => StoreStatus::Connected, 'connected_at' => now(), 'last_sales_pull_at' => now()]);
    Store::factory()->for($region)->create(['status' => StoreStatus::Deactivated, 'deactivated_at' => now()]);
    Region::factory()->create(['name' => 'Wilayah Tanpa Manajer']);

    User::factory()->biLead()->create();
    User::factory()->regionalManager($region)->create(['last_visited_at' => now()]);
    User::factory()->storeManager(Store::query()->orderBy('id')->firstOrFail())->create();
    User::factory()->biAnalyst()->disabled()->create();
}

/**
 * The back-office data with a week of simulated sales and stock pulled for most Stores, and
 * one Store that stopped being pulled 3 hours ago, so it is Late.
 */
function givenPulledSales(): void
{
    config(['monitoring.pulls.sales_history_days' => 7]);
    givenBackOfficeData();
    Mail::fake();
    $now = CarbonImmutable::now();

    foreach (Store::query()->active()->orderBy('code')->get() as $index => $store) {
        $pulledAt = $index === 1 ? $now->subHours(3) : $now;
        app(PullSales::class)->handle($store, $pulledAt);
        app(PullStock::class)->handle($store, $pulledAt);
    }

    app(CheckLateStores::class)->handle($now);
}

/**
 * The back-office data with stock pulled from every active Store by the simulator: one Store
 * stopped being pulled 3 hours ago, so it is Late, and one product went Out of Stock at the
 * first Store, so it has an open Stockout.
 */
function givenPulledStock(): void
{
    givenBackOfficeData();
    Mail::fake();
    $now = CarbonImmutable::now();
    $stores = Store::query()->active()->orderBy('code')->get();

    foreach ($stores as $index => $store) {
        app(PullStock::class)->handle($store, $index === 1 ? $now->subHours(3) : $now->subMinutes(5));
    }

    $first = $stores->first();
    app(ForceOutOfStock::class)->handle($first, productOnShelf($first->code, $now));
    app(PullStock::class)->handle($first, $now);
    app(CheckLateStores::class)->handle($now);
}

/**
 * The pulled sales of givenPulledSales(), and every active Store's Members pulled by the
 * simulator, so the Member card page has New, Active and Inactive Members and a Member Share.
 */
function givenPulledMembers(): void
{
    givenPulledSales();
    $now = CarbonImmutable::now();

    foreach (Store::query()->active()->orderBy('code')->get() as $store) {
        app(PullMembers::class)->handle($store, $now);
    }
}

/**
 * The pulled stock of givenPulledStock() (a Stockout Alert, a Late Store and its Late Store
 * Alert), plus a Sales Drop Alert to the Regional Manager, a Sales Drop Alert with no
 * recipients, a Store whose last stock Pull failed and a new, Not Connected Store, so the
 * Alert and Status data toko pages have every kind of row.
 */
function givenAlertsAndStoreStatuses(): void
{
    givenPulledStock();
    $now = CarbonImmutable::now();
    $manager = User::query()->where('role', Role::RegionalManager)->firstOrFail();
    $managedStore = Store::query()->active()->where('region_id', $manager->assigned_region_id)->orderBy('code')->firstOrFail();
    $otherStore = Store::query()->active()->where('region_id', '!=', $manager->assigned_region_id)->orderBy('code')->firstOrFail();
    $details = ['netSales' => 1_000_000, 'baselineAverage' => 1_500_000, 'changePercent' => -33.3, 'baselineDays' => 4];

    app(RaiseAlert::class)->handle(AlertKind::SalesDrop, 'sales-drop:test-managed', $managedStore, $now->subHour(), collect([$manager]), $details);
    app(RaiseAlert::class)->handle(AlertKind::SalesDrop, 'sales-drop:test-unmanaged', $otherStore, $now->subMinutes(30), collect(), $details);

    app(StopResponding::class)->handle($managedStore);
    app(PullStock::class)->handle($managedStore, $now);

    Store::factory()->for($managedStore->region)->create(['name' => 'Sentosa Mart Baru']);
}
