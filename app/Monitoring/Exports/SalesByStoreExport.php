<?php

namespace App\Monitoring\Exports;

use App\Monitoring\Reads\SalesByStore;
use App\Monitoring\Reads\StoreSalesRow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

/**
 * "Toko di <Region>": the Stores' sales over a period, every Store's or one Region's
 * (SalesByStore).
 */
class SalesByStoreExport extends SalesExport
{
    public function query(): Builder
    {
        return app(SalesByStore::class)->query($this->period, $this->regionId, $this->storeId);
    }

    protected function toRow(object $record): StoreSalesRow
    {
        return StoreSalesRow::fromRecord($record);
    }

    protected function table(): string
    {
        return 'penjualan-per-toko';
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::text('Toko', fn (StoreSalesRow $row): string => $row->name),
            ExportColumn::text('Kode toko', fn (StoreSalesRow $row): string => $row->code),
            ExportColumn::text('Wilayah', fn (StoreSalesRow $row): string => $row->regionName),
            ExportColumn::text('Status', fn (StoreSalesRow $row): string => self::statusLabel($row->status)),
            ...$this->figureColumns(
                fn (StoreSalesRow $row) => $row->figures,
                fn (StoreSalesRow $row) => $row->comparison,
            ),
            ExportColumn::dateTime('Data terakhir', fn (StoreSalesRow $row): ?CarbonImmutable => $row->lastSalesPullAt),
            ExportColumn::text('Telat', fn (StoreSalesRow $row): string => $row->isLate ? 'Ya' : 'Tidak'),
        ];
    }
}
