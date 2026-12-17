<?php

namespace App\Monitoring\Exports;

use App\Monitoring\Reads\ProductSalesRow;
use App\Monitoring\Reads\SalesByProduct;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

/**
 * "Produk di <Store>", the last level of the drill-down: the products sold over a period,
 * nationally, in one Region or at one Store (SalesByProduct). Only one Store's has its stock.
 */
class SalesByProductExport extends SalesExport
{
    public function query(): Builder
    {
        return app(SalesByProduct::class)->query($this->period, $this->regionId, $this->storeId);
    }

    protected function toRow(object $record): ProductSalesRow
    {
        return ProductSalesRow::fromRecord($record);
    }

    protected function table(): string
    {
        return 'penjualan-per-produk';
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::text('Produk', fn (ProductSalesRow $row): string => $row->name),
            ExportColumn::text('Kode produk', fn (ProductSalesRow $row): string => $row->code),
            ExportColumn::text('Kategori', fn (ProductSalesRow $row): string => $row->category->value),
            ExportColumn::integer('Terjual', fn (ProductSalesRow $row): int => $row->quantity),
            ...$this->figureColumns(
                fn (ProductSalesRow $row) => $row->figures,
                fn (ProductSalesRow $row) => $row->comparison,
            ),
            ExportColumn::integer('Stok sekarang', fn (ProductSalesRow $row): ?int => $row->currentStock),
            ExportColumn::dateTime('Habis sejak', fn (ProductSalesRow $row): ?CarbonImmutable => $row->outOfStockSince),
        ];
    }
}
