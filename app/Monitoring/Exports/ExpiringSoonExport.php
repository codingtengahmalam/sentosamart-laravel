<?php

namespace App\Monitoring\Exports;

use App\Monitoring\Reads\ExpiringBatchRow;
use App\Monitoring\Reads\ExpiringSoon;
use Illuminate\Database\Query\Builder;

/**
 * "Kedaluwarsa dalam 7 hari": the Expiring Soon Batches of a Business Day (ExpiringSoon).
 */
class ExpiringSoonExport extends QueryExport
{
    /**
     * @param  string  $businessDay  "Today" (Y-m-d).
     */
    public function __construct(
        public readonly string $businessDay,
        public readonly ?int $regionId = null,
        public readonly ?int $storeId = null,
    ) {}

    public function query(): Builder
    {
        return app(ExpiringSoon::class)->query($this->businessDay, $this->regionId, $this->storeId);
    }

    protected function toRow(object $record): ExpiringBatchRow
    {
        return ExpiringBatchRow::fromRecord($record, $this->businessDay);
    }

    protected function name(): string
    {
        return self::nameOf('kedaluwarsa-7-hari', self::placeOf($this->regionId, $this->storeId), $this->businessDay);
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::text('Produk', fn (ExpiringBatchRow $row): string => $row->productName),
            ExportColumn::text('Kode produk', fn (ExpiringBatchRow $row): string => $row->productCode),
            ExportColumn::text('Toko', fn (ExpiringBatchRow $row): string => $row->storeName),
            ExportColumn::text('Kode toko', fn (ExpiringBatchRow $row): string => $row->storeCode),
            ExportColumn::text('Wilayah', fn (ExpiringBatchRow $row): string => $row->regionName),
            ExportColumn::text('Batch', fn (ExpiringBatchRow $row): string => $row->batchNo),
            ExportColumn::integer('Jumlah', fn (ExpiringBatchRow $row): int => $row->quantity),
            ExportColumn::date('Kedaluwarsa', fn (ExpiringBatchRow $row): string => $row->expiryDate),
            ExportColumn::integer('Sisa hari', fn (ExpiringBatchRow $row): int => $row->daysLeft),
        ];
    }
}
