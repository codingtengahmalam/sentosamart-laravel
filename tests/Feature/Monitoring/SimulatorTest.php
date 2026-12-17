<?php

use App\Enums\SaleLineType;
use App\Monitoring\Actions\ResetSimulatorScenarios;
use App\Monitoring\Actions\SeedDemoData;
use App\Monitoring\Simulator\Simulator;
use App\Monitoring\StoreSystem\SaleLineData;

beforeEach(function () {
    givenDemoStores();
});

it('gives the same sale lines for the same Store and time, from a fresh simulator', function () {
    $lines = simulatedStoreSystem('JKT-01')->salesLines(wib('2026-12-14 00:00'), wib('2026-12-15 00:00'));
    app()->forgetScopedInstances();
    mt_srand(42);

    expect(simulatedStoreSystem('JKT-01')->salesLines(wib('2026-12-14 00:00'), wib('2026-12-15 00:00')))->toEqual($lines)
        ->and(simulatedStoreSystem('JKT-02')->salesLines(wib('2026-12-14 00:00'), wib('2026-12-15 00:00')))->not->toEqual($lines);
});

it('sells about 200 transactions a day of about 3 lines from about 150 Carried Products, in opening hours', function () {
    $lines = collect(simulatedStoreSystem('JKT-01')->salesLines(wib('2026-12-07 00:00'), wib('2026-12-14 00:00')));
    $sales = $lines->filter(fn (SaleLineData $line): bool => $line->type === SaleLineType::Sale);

    $transactionsPerDay = $lines->unique('transactionNo')->count() / 7;
    $linesPerSale = $sales->count() / $sales->unique('transactionNo')->count();

    expect($transactionsPerDay)->toBeGreaterThan(150)->toBeLessThan(260);
    expect($linesPerSale)->toBeGreaterThan(2.7)->toBeLessThan(3.3);
    expect($lines->pluck('productCode')->unique()->count())->toBeGreaterThan(140)->toBeLessThanOrEqual(150);
    expect($lines->every(fn (SaleLineData $line): bool => $line->time->hour >= 7 && $line->time->hour <= 21))->toBeTrue();
    expect($lines->pluck('type')->unique()->sortBy('value')->values()->all())->toBe([SaleLineType::Return, SaleLineType::Sale, SaleLineType::Void]);
    expect($lines->whereNotNull('memberCardNo')->count() / $lines->count())->toBeGreaterThan(0.3)->toBeLessThan(0.5);
});

it('has about 2,000 Members across the demo Stores, each sent by their Home Store', function () {
    $members = collect(SeedDemoData::storeCodes())
        ->flatMap(fn (string $code): array => simulatedStoreSystem($code)->members(null, wib('2026-12-31 23:59')));

    expect($members->count())->toBeGreaterThan(1800)->toBeLessThan(2200);
    expect($members->pluck('cardNo')->unique()->count())->toBe($members->count());
    expect(simulatedStoreSystem('JTM-02')->members(null, wib('2026-12-31 23:59')))
        ->each(fn ($member) => $member->homeStoreCode->toBe('JTM-02'));
});

it('clears every scenario of one Store, and only that Store, on reset', function () {
    $scenarios = app(Simulator::class)->scenarios();
    $scenarios->stopResponding('JKT-01');
    $scenarios->forceOutOfStock('JKT-01', 'P001');
    $scenarios->dropSales('JKT-01', '2026-12-15', 0.6);
    $scenarios->stopResponding('JKT-02');

    app(ResetSimulatorScenarios::class)->handle(demoStore('JKT-01'));

    expect($scenarios->isNotResponding('JKT-01'))->toBeFalse()
        ->and($scenarios->outOfStockProductCodes('JKT-01'))->toBe([])
        ->and($scenarios->salesDrop('JKT-01'))->toBeNull()
        ->and($scenarios->isNotResponding('JKT-02'))->toBeTrue();
});
