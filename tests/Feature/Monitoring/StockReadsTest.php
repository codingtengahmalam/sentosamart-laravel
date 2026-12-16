<?php

use App\Models\Region;
use App\Monitoring\Actions\ClearOutOfStock;
use App\Monitoring\Actions\ForceOutOfStock;
use App\Monitoring\Actions\PullStock;
use App\Monitoring\Reads\ExpiringBatchRow;
use App\Monitoring\Reads\ExpiringSoon;
use App\Monitoring\Reads\StockLevels;
use App\Monitoring\Reads\StockoutCountRow;
use App\Monitoring\Reads\StockoutsPerMonth;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\StoreSystem\StockBatchData;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    givenDemoStores();
    Mail::fake();
    $this->pullStock = fn (string $storeCode, string $at) => app(PullStock::class)->handle(demoStore($storeCode), wib($at));
    /** The simulator's Batches of a Store at an instant that expire from $from up to 7 days later. */
    $this->simulatedExpiringSoon = fn (string $storeCode, string $at, string $from): array => collect(simulatedStoreSystem($storeCode)->stock(wib($at)))
        ->filter(fn (StockBatchData $batch): bool => $batch->quantity > 0 && $batch->expiryDate >= $from && $batch->expiryDate <= BusinessDay::addDays($from, 7))
        ->map(fn (StockBatchData $batch): string => "{$storeCode} {$batch->batchNo} {$batch->quantity} {$batch->expiryDate}")
        ->sort()
        ->values()
        ->all();
    $this->describe = fn (array $rows): array => collect($rows)
        ->map(fn (ExpiringBatchRow $row): string => "{$row->storeCode} {$row->batchNo} {$row->quantity} {$row->expiryDate}")
        ->sort()
        ->values()
        ->all();
});

it('lists the Batches expiring within 7 days of the Business Day, as the Store System reported them', function () {
    ($this->pullStock)('JKT-01', '2026-12-15 10:00');
    ($this->pullStock)('JBR-01', '2026-12-15 10:00');

    $rows = app(ExpiringSoon::class)->handle('2026-12-15', storeId: demoStore('JKT-01')->id);

    $expected = ($this->simulatedExpiringSoon)('JKT-01', '2026-12-15 10:00', '2026-12-15');
    expect($expected)->not->toBeEmpty();
    expect(($this->describe)($rows))->toBe($expected);
    expect(collect($rows)->every(fn (ExpiringBatchRow $row): bool => $row->daysLeft >= 0 && $row->daysLeft <= 7))->toBeTrue();
    expect(collect($rows)->pluck('expiryDate')->all())->toBe(collect($rows)->pluck('expiryDate')->sort()->values()->all());

    // Two days later the window moves with the Business Day.
    expect(($this->describe)(app(ExpiringSoon::class)->handle('2026-12-17', storeId: demoStore('JKT-01')->id)))
        ->toBe(($this->simulatedExpiringSoon)('JKT-01', '2026-12-15 10:00', '2026-12-17'));
});

it('narrows Expiring Soon and stock levels to a Region', function () {
    ($this->pullStock)('JKT-01', '2026-12-15 10:00');
    ($this->pullStock)('JBR-01', '2026-12-15 10:00');
    $jawaBarat = Region::query()->where('name', 'Jawa Barat')->sole();

    $rows = app(ExpiringSoon::class)->handle('2026-12-15', regionId: $jawaBarat->id);
    $levels = app(StockLevels::class)->handle(regionId: $jawaBarat->id);

    expect(($this->describe)($rows))->toBe(($this->simulatedExpiringSoon)('JBR-01', '2026-12-15 10:00', '2026-12-15'));
    expect(collect($levels)->map(fn ($store): string => $store->store->code)->all())->toBe(['JBR-01', 'JBR-02', 'JBR-03']);
    expect($levels[0]->lastStockPullAt)->toEqual(wib('2026-12-15 10:00'));
    expect($levels[1])->lastStockPullAt->toBeNull()->rows->toBe([]);
});

it('counts Stockouts per Store and per Region in the WIB month each starts', function () {
    $product = productOnShelf('JKT-01', wib('2026-11-30 10:00'));
    ($this->pullStock)('JKT-01', '2026-11-30 10:00');
    // Starts 30 November 21:00 WIB, ends in December: counted in November.
    app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $product);
    ($this->pullStock)('JKT-01', '2026-11-30 21:00');
    app(ClearOutOfStock::class)->handle(demoStore('JKT-01'), $product);
    ($this->pullStock)('JKT-01', '2026-12-01 03:00');
    // Starts 1 December 05:00 WIB (still 30 November in UTC): counted in December.
    app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $product);
    ($this->pullStock)('JKT-01', '2026-12-01 05:00');

    $counts = app(StockoutsPerMonth::class)->handle('2026-11', '2026-12');

    $byName = fn (array $rows): array => collect($rows)->mapWithKeys(fn (StockoutCountRow $row): array => [$row->name => $row->counts])->all();
    expect($counts->months)->toBe(['2026-11', '2026-12']);
    expect($byName($counts->regions))->toBe([
        'Jabodetabek' => ['2026-11' => 1, '2026-12' => 1],
        'Jawa Barat' => ['2026-11' => 0, '2026-12' => 0],
        'Jawa Timur' => ['2026-11' => 0, '2026-12' => 0],
    ]);
    expect(collect($counts->stores)->first())
        ->code->toBe('JKT-01')
        ->counts->toBe(['2026-11' => 1, '2026-12' => 1])
        ->total->toBe(2);
    expect(collect($counts->stores)->sum('total'))->toBe(2);

    $december = app(StockoutsPerMonth::class)->handle('2026-12', storeId: demoStore('JKT-01')->id);
    expect($december->stores)->toHaveCount(1);
    expect($december->stores[0]->counts)->toBe(['2026-12' => 1]);
    expect($december->regions)->toHaveCount(1);
});
