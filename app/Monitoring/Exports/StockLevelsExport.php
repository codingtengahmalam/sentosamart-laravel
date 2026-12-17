<?php

namespace App\Monitoring\Exports;

use App\Monitoring\Reads\StockLevelRow;
use App\Monitoring\Reads\StockLevels;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

/**
 * Stock levels: every active Store's Carried Products with their current stock, or those of
 * one Region or one Store (StockLevels), Store after Store.
 */
class StockLevelsExport extends QueryExport
{
    /**
     * @param  string|null  $asOfDay  The Business Day (Y-m-d) in the file name; today when null.
     */
    public function __construct(
        public readonly ?int $regionId = null,
        public readonly ?int $storeId = null,
        public readonly ?string $asOfDay = null,
    ) {}

    public function query(): Builder
    {
        return app(StockLevels::class)->query($this->regionId, $this->storeId);
    }

    protected function toRow(object $record): StockLevelRow
    {
        return StockLevelRow::fromRecord($record);
    }

    protected function name(): string
    {
        return self::nameOf('level-stok', self::placeOf($this->regionId, $this->storeId), $this->asOfDay ?? BusinessDay::of(CarbonImmutable::now()));
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::text('Toko', fn (StockLevelRow $row): string => $row->storeName),
            ExportColumn::text('Kode toko', fn (StockLevelRow $row): string => $row->storeCode),
            ExportColumn::text('Wilayah', fn (StockLevelRow $row): string => $row->regionName),
            ExportColumn::text('Produk', fn (StockLevelRow $row): string => $row->productName),
            ExportColumn::text('Kode produk', fn (StockLevelRow $row): string => $row->productCode),
            ExportColumn::text('Kategori', fn (StockLevelRow $row): string => $row->category->value),
            ExportColumn::integer('Stok', fn (StockLevelRow $row): int => $row->quantity),
            ExportColumn::integer('Batch', fn (StockLevelRow $row): int => $row->batchCount),
            ExportColumn::date('Kedaluwarsa terdekat', fn (StockLevelRow $row): ?string => $row->nearestExpiry),
            ExportColumn::text('Status', fn (StockLevelRow $row): string => $row->outOfStock ? 'Stok habis' : 'Ada'),
            ExportColumn::dateTime('Stok diperbarui', fn (StockLevelRow $row): ?CarbonImmutable => $row->lastStockPullAt),
        ];
    }
}
