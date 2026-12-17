<?php

use App\Enums\PullKind;
use App\Enums\SaleLineType;
use App\Models\LatePeriod;
use App\Models\Region;
use App\Models\Stockout;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\CheckLateStores;
use App\Monitoring\Actions\DeactivateStore;
use App\Monitoring\Actions\ForceOutOfStock;
use App\Monitoring\Actions\PullFromStoreSystem;
use App\Monitoring\Actions\PullMembers;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Actions\PullStock;
use App\Monitoring\Reads\MemberCounts;
use App\Monitoring\Reads\ReportBreakdownRow;
use App\Monitoring\Reads\ReportCoverage;
use App\Monitoring\Reads\ReportDataBuilder;
use App\Monitoring\Reads\ReportExpiringProductRow;
use App\Monitoring\Reads\ReportLateStoreRow;
use App\Monitoring\Reads\ReportProductRow;
use App\Monitoring\StoreSystem\StockBatchData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/*
| The Report range of these tests is Tuesday 8 to Monday 14 December 2026; it is made on
| Tuesday 15 December at 10.00 WIB. Its previous period is 1 to 7 December.
*/
beforeEach(function () {
    config(['monitoring.pulls.sales_history_days' => 30]);
    Mail::fake();
    givenDemoStores();

    $this->now = wib('2026-12-15 10:00');
    $this->build = fn (ReportCoverage $coverage, string $from = '2026-12-08', string $to = '2026-12-14') => app(ReportDataBuilder::class)
        ->handle($coverage, $from, $to, $this->now, 'Dewi Lestari');
    $this->pullSales = function (): void {
        foreach (Store::query()->orderBy('code')->get() as $store) {
            app(PullSales::class)->handle($store, $this->now);
        }
    };
    $this->region = fn (string $name): Region => Region::query()->where('name', $name)->firstOrFail();
    /*
    | JKT-01 sells 100.000 (member card M1) on 8 and 50.000 on 14 December, 120.000 on 7
    | December and 999.000 on 15 December at 08.00; JKT-02 sells 80.000 on 1 December only;
    | JBR-01 30.000 on 10 December; JTM-01 20.000 on 11 December and takes a 5.000 return on 12.
    */
    $this->givenWeekOfSales = function (): void {
        givenScriptedStoreSystems([
            'JKT-01' => ['lines' => [
                scriptedSaleLine('2026-12-08 09:00', 100_000, card: 'M1'),
                scriptedSaleLine('2026-12-14 21:00', 50_000),
                scriptedSaleLine('2026-12-07 23:59', 120_000),
                scriptedSaleLine('2026-12-15 08:00', 999_000),
            ]],
            'JKT-02' => ['lines' => [scriptedSaleLine('2026-12-01 00:00', 80_000)]],
            'JBR-01' => ['lines' => [scriptedSaleLine('2026-12-10 12:00', 30_000)]],
            'JTM-01' => ['lines' => [
                scriptedSaleLine('2026-12-11 12:00', 20_000),
                scriptedSaleLine('2026-12-12 12:00', -5_000, type: SaleLineType::Return),
            ]],
        ]);
        ($this->pullSales)();
    };
});

it('totals Net Sales against the previous period of the same length, per Region or per Store of one Region, with Member Share', function () {
    ($this->givenWeekOfSales)();

    $all = ($this->build)(ReportCoverage::allStores());

    expect($all)
        ->previousFrom->toBe('2026-12-01')
        ->previousTo->toBe('2026-12-07')
        ->netSales->toBe(195_000)
        ->previousNetSales->toBe(200_000)
        ->netSalesChangePercent->toBe(-2.5)
        ->memberNetSales->toBe(100_000)
        ->memberShare->toBe(100_000 / 195_000)
        ->generatedAt->toEqual($this->now)
        ->generatedBy->toBe('Dewi Lestari');
    expect($all->coverage->label())->toBe('Semua toko');
    expect(array_map(fn (ReportBreakdownRow $row): array => [$row->name, $row->storeCount, $row->netSales, $row->changePercent], $all->breakdown))
        ->toBe([
            ['Jabodetabek', 3, 150_000, -25.0],
            ['Jawa Barat', 3, 30_000, null],
            ['Jawa Timur', 3, 15_000, null],
        ]);
    expect($all->breakdown[0]->share)->toBe(150_000 / 195_000);

    $region = ($this->build)(ReportCoverage::region(($this->region)('Jabodetabek')));

    expect($region->coverage->label())->toBe('Jabodetabek');
    expect($region)->netSales->toBe(150_000)->previousNetSales->toBe(200_000);
    expect(array_map(fn (ReportBreakdownRow $row): array => [$row->name, $row->storeCount, $row->netSales, $row->changePercent], $region->breakdown))
        ->toBe([
            ['Sentosa Mart Kemang', 1, 150_000, 25.0],
            ['Sentosa Mart Kelapa Gading', 1, 0, -100.0],
            ['Sentosa Mart BSD', 1, 0, null],
        ]);

    $store = ($this->build)(ReportCoverage::store(demoStore('JTM-01')));

    expect($store->coverage->label())->toBe('Sentosa Mart Darmo');
    expect($store)->netSales->toBe(15_000)->breakdown->toBe([]);
});

it('keeps Deactivated Stores for their history, even in a range that reaches today', function () {
    ($this->givenWeekOfSales)();
    $admin = User::factory()->admin()->create();
    app(DeactivateStore::class)->handle($admin, demoStore('JKT-01'), wib('2026-12-15 09:00'));
    app(DeactivateStore::class)->handle($admin, demoStore('JKT-02'), wib('2026-12-15 09:00'));

    $lastWeek = ($this->build)(ReportCoverage::allStores());

    expect($lastWeek)->netSales->toBe(195_000)->previousNetSales->toBe(200_000);
    expect($lastWeek->breakdown[0])->name->toBe('Jabodetabek')->storeCount->toBe(3)->netSales->toBe(150_000);

    // 9 to 15 December up to 10.00 against 2 to 8 December up to 10.00: JKT-01 sold 50.000 and
    // 999.000 against 120.000 and 100.000; JKT-02 sold in neither, so it is left out.
    $sevenDays = ($this->build)(ReportCoverage::region(($this->region)('Jabodetabek')), '2026-12-09', '2026-12-15');

    expect($sevenDays)->netSales->toBe(1_049_000)->previousNetSales->toBe(220_000);
    expect(array_map(fn (ReportBreakdownRow $row): array => [$row->name, $row->netSales], $sevenDays->breakdown))
        ->toBe([['Sentosa Mart Kemang', 1_049_000], ['Sentosa Mart BSD', 0]]);
});

it('lists the 10 best products and the 10 slowest of those carried during the range, zero sellers included, ties by product code', function () {
    $code = fn (int $number): string => sprintf('SM%05d', $number);
    $batch = fn (int $number, int $quantity): StockBatchData => new StockBatchData("{$code($number)}-A", $code($number), $quantity, '2027-06-01');
    // SM00001 sells 12.000 down to SM00012 at 1.000 on 9 December; SM00013 ties SM00012 on 10
    // December; SM00060 sold only before the range. SM00040 is in stock when the range starts
    // and sells nothing; SM00020 to SM00022 come into stock during it and sell nothing; SM00041
    // was never in stock.
    givenScriptedStoreSystems(['JKT-01' => [
        'lines' => [
            ...array_map(fn (int $number) => scriptedSaleLine('2026-12-09 10:00', (13 - $number) * 1_000, product: $code($number)), range(1, 12)),
            scriptedSaleLine('2026-12-10 10:00', 1_000, product: $code(13)),
            scriptedSaleLine('2026-12-01 10:00', 50_000, product: $code(60)),
        ],
        'stock' => fn (CarbonImmutable $asOf): array => $asOf->lessThan(wib('2026-12-08 00:00'))
            ? [$batch(40, 5), $batch(41, 0)]
            : [$batch(20, 3), $batch(21, 1), $batch(22, 7), $batch(40, 0)],
    ]]);
    app(PullSales::class)->handle(demoStore('JKT-01'), $this->now);
    app(PullStock::class)->handle(demoStore('JKT-01'), wib('2026-12-05 08:00'));
    app(PullStock::class)->handle(demoStore('JKT-01'), wib('2026-12-10 08:00'));

    $report = ($this->build)(ReportCoverage::store(demoStore('JKT-01')));
    $codesAndNetSales = fn (array $products): array => array_map(fn (ReportProductRow $product): array => [$product->code, $product->netSales], $products);

    expect($codesAndNetSales($report->bestProducts))
        ->toBe(array_map(fn (int $number): array => [$code($number), (13 - $number) * 1_000], range(1, 10)));
    expect($codesAndNetSales($report->slowestProducts))->toBe([
        [$code(20), 0],
        [$code(21), 0],
        [$code(22), 0],
        [$code(40), 0],
        [$code(12), 1_000],
        [$code(13), 1_000],
        [$code(11), 2_000],
        [$code(10), 3_000],
        [$code(9), 4_000],
        [$code(8), 5_000],
    ]);
});

it('counts the Stockouts that started in the range, lists Expiring Soon products and counts Members on the range\'s last day', function () {
    givenScriptedStoreSystems(['JKT-01' => [
        'members' => [
            scriptedMember('NEW', 'New', '2026-12-01'),
            scriptedMember('ACTIVE', 'Active', '2026-06-01'),
            scriptedMember('INACTIVE', 'Inactive', '2026-01-02'),
            scriptedMember('LATER', 'Later', '2026-12-15'),
        ],
        'lines' => [scriptedSaleLine('2026-12-10 10:00', 10_000, card: 'ACTIVE')],
        // SM00051 runs out by 7 December 20.00 (before the range), SM00050 by 9 December 08.00.
        'stock' => fn (CarbonImmutable $asOf): array => [
            new StockBatchData('A1', 'SM00050', $asOf->lessThan(wib('2026-12-09 00:00')) ? 4 : 0, '2027-01-01'),
            new StockBatchData('B1', 'SM00051', $asOf->lessThan(wib('2026-12-07 12:00')) ? 4 : 0, '2027-01-01'),
            new StockBatchData('C1', 'SM00052', 6, '2026-12-18'),
            new StockBatchData('C2', 'SM00052', 2, '2026-12-20'),
            new StockBatchData('D1', 'SM00053', 9, '2026-12-30'),
        ],
    ]]);
    foreach (['2026-12-07 08:00', '2026-12-07 20:00', '2026-12-09 08:00'] as $at) {
        app(PullStock::class)->handle(demoStore('JKT-01'), wib($at));
    }
    app(PullMembers::class)->handle(demoStore('JKT-01'), wib('2026-12-15 09:00'));
    app(PullSales::class)->handle(demoStore('JKT-01'), $this->now);

    $report = ($this->build)(ReportCoverage::region(($this->region)('Jabodetabek')));

    expect($report->stockoutCount)->toBe(1);
    expect(array_map(fn (ReportExpiringProductRow $product): array => [$product->code, $product->batches, $product->quantity, $product->stores, $product->earliestExpiry], $report->expiringSoon))
        ->toBe([['SM00052', 2, 8, 1, '2026-12-18']]);
    expect($report->expiringSoonBatchCount())->toBe(2);
    expect($report->members)->toEqual(new MemberCounts(newMembers: 1, active: 1, inactive: 1, total: 3));
    expect(($this->build)(ReportCoverage::region(($this->region)('Jawa Barat'))))
        ->stockoutCount->toBe(0)
        ->expiringSoon->toBe([])
        ->members->toEqual(new MemberCounts(0, 0, 0, 0));
});

it('lists every Store with a Late Period overlapping the range, Deactivated ones included, and counts those late as it is made', function () {
    givenScriptedStoreSystems([]);
    $pull = function (string $code, string $at): void {
        foreach (PullKind::cases() as $kind) {
            PullFromStoreSystem::for($kind)->handle(demoStore($code), wib($at));
        }
    };
    $check = fn (string $at) => app(CheckLateStores::class)->handle(wib($at));
    // Every Store pulled is late from 7 December 11.00. JKT-02 catches up before the range and
    // is late again only from 15 December 02.00, missing 14 December from 23.00 on; JKT-01
    // catches up on 8 December and is late again from 10 December; JKT-03 and JBR-01 never
    // catch up, and JKT-03 is deactivated on 12 December.
    foreach (['JKT-01', 'JKT-02', 'JKT-03', 'JBR-01'] as $code) {
        $pull($code, '2026-12-07 08:00');
    }
    $check('2026-12-07 11:00');
    $pull('JKT-02', '2026-12-07 23:00');
    $pull('JKT-01', '2026-12-08 09:00');
    $pull('JKT-02', '2026-12-10 07:00');
    $check('2026-12-10 08:00');
    $pull('JKT-02', '2026-12-14 23:00');
    $check('2026-12-15 02:00');
    app(DeactivateStore::class)->handle(User::factory()->admin()->create(), demoStore('JKT-03'), wib('2026-12-12 12:00'));
    $lateStores = fn (ReportCoverage $coverage): array => array_map(
        fn (ReportLateStoreRow $store): array => [$store->code, $store->regionName, $store->latePeriods],
        ($this->build)($coverage)->lateStores,
    );

    expect($lateStores(ReportCoverage::allStores()))->toBe([
        ['JKT-01', 'Jabodetabek', 2],
        ['JBR-01', 'Jawa Barat', 1],
        ['JKT-03', 'Jabodetabek', 1],
    ]);
    expect($lateStores(ReportCoverage::region(($this->region)('Jabodetabek'))))->toBe([
        ['JKT-01', 'Jabodetabek', 2],
        ['JKT-03', 'Jabodetabek', 1],
    ]);
    expect($lateStores(ReportCoverage::store(demoStore('JKT-02'))))->toBe([]);
    // JKT-01, JKT-02 and JBR-01 are late at 10.00 on 15 December; JKT-03 is deactivated.
    expect(($this->build)(ReportCoverage::allStores())->lateNowCount)->toBe(3);
    expect(($this->build)(ReportCoverage::store(demoStore('JKT-02')))->lateNowCount)->toBe(1);
    expect(($this->build)(ReportCoverage::store(demoStore('JKT-02')), '2026-12-08', '2026-12-13')->lateNowCount)->toBe(0);
});

it('no longer lists a Late Store after it is deactivated: its Late Period and open Stockouts close at the deactivation', function () {
    config(['monitoring.pulls.sales_history_days' => 1]);
    $product = productOnShelf('JKT-01', wib('2026-12-10 08:00'));
    foreach (PullKind::cases() as $kind) {
        PullFromStoreSystem::for($kind)->handle(demoStore('JKT-01'), wib('2026-12-10 08:00'));
    }
    app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $product);
    app(PullStock::class)->handle(demoStore('JKT-01'), wib('2026-12-10 09:00'));
    app(CheckLateStores::class)->handle(wib('2026-12-10 11:00'));
    expect(LatePeriod::query()->open()->count())->toBe(1)
        ->and(Stockout::query()->open()->count())->toBe(1);

    app(DeactivateStore::class)->handle(User::factory()->admin()->create(), demoStore('JKT-01'), wib('2026-12-11 09:00'));

    expect(LatePeriod::query()->sole()->ended_at)->toEqual(wib('2026-12-11 09:00'))
        ->and(Stockout::query()->sole()->ended_at)->toEqual(wib('2026-12-11 09:00'))
        ->and(Stockout::query()->open()->count())->toBe(0);
    expect(($this->build)(ReportCoverage::allStores(), '2026-12-12', '2026-12-14')->lateStores)->toBe([]);
    expect(array_map(
        fn (ReportLateStoreRow $store): string => $store->code,
        ($this->build)(ReportCoverage::allStores(), '2026-12-08', '2026-12-14')->lateStores,
    ))->toBe(['JKT-01']);
});

it('refuses a range longer than 3 months, in the wrong order, after today or of dates that do not exist', function (string $from, string $to, string $message) {
    expect(fn () => ($this->build)(ReportCoverage::allStores(), $from, $to))->toThrow(ValidationException::class, $message);
})->with([
    'one day over 3 months' => ['2026-09-15', '2026-12-15', 'Rentang terlalu panjang untuk satu PDF. Persempit jadi 3 bulan atau kurang.'],
    'from the first of a month to the first after 3 months' => ['2026-09-01', '2026-12-01', 'Rentang terlalu panjang untuk satu PDF. Persempit jadi 3 bulan atau kurang.'],
    'to before from' => ['2026-12-10', '2026-12-09', 'Tanggal dari harus sebelum tanggal sampai.'],
    'to after today' => ['2026-12-10', '2026-12-16', 'Tanggal sampai tidak boleh setelah hari ini.'],
    'a date that does not exist' => ['2026-02-30', '2026-03-02', 'Isi tanggal dari dan sampai.'],
]);

it('accepts a range of up to 3 months, ending today at the latest', function (string $from, string $to) {
    expect(($this->build)(ReportCoverage::allStores(), $from, $to))->from->toBe($from)->to->toBe($to);
})->with([
    'exactly 3 months to yesterday' => ['2026-09-15', '2026-12-14'],
    'three whole months' => ['2026-09-01', '2026-11-30'],
    'today alone' => ['2026-12-15', '2026-12-15'],
]);
