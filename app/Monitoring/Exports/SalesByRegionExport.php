<?php

namespace App\Monitoring\Exports;

use App\Monitoring\Reads\RegionSalesRow;
use App\Monitoring\Reads\SalesByRegion;
use App\Monitoring\Reads\SalesPeriod;
use Illuminate\Database\Query\Builder;

/**
 * "Bandingkan wilayah" and the Region level of the drill-down: every Region's sales over a
 * period (SalesByRegion).
 */
class SalesByRegionExport extends SalesExport
{
    public function __construct(SalesPeriod $period)
    {
        parent::__construct($period);
    }

    public function query(): Builder
    {
        return app(SalesByRegion::class)->query($this->period);
    }

    protected function toRow(object $record): RegionSalesRow
    {
        return RegionSalesRow::fromRecord($record);
    }

    protected function table(): string
    {
        return 'penjualan-per-wilayah';
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::text('Wilayah', fn (RegionSalesRow $row): string => $row->name),
            ExportColumn::integer('Toko', fn (RegionSalesRow $row): int => $row->storeCount),
            ExportColumn::integer('Toko terhubung', fn (RegionSalesRow $row): int => $row->connectedStoreCount),
            ExportColumn::integer('Toko telat', fn (RegionSalesRow $row): int => $row->lateStoreCount),
            ...$this->figureColumns(
                fn (RegionSalesRow $row) => $row->figures,
                fn (RegionSalesRow $row) => $row->comparison,
            ),
        ];
    }
}
