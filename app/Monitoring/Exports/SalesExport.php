<?php

namespace App\Monitoring\Exports;

use App\Enums\SalesBaseline;
use App\Enums\StoreStatus;
use App\Monitoring\Reads\SalesComparison;
use App\Monitoring\Reads\SalesFigures;
use App\Monitoring\Reads\SalesPeriod;

/**
 * The sales tables of the Penjualan page (comparisons and the drill-down) over a period,
 * nationally, in one Region or at one Store.
 */
abstract class SalesExport extends QueryExport
{
    public function __construct(
        public readonly SalesPeriod $period,
        public readonly ?int $regionId = null,
        public readonly ?int $storeId = null,
    ) {}

    /**
     * The table's name in the file name, e.g. "penjualan-per-toko".
     */
    abstract protected function table(): string;

    protected function name(): string
    {
        return self::nameOf($this->table(), self::placeOf($this->regionId, $this->storeId), "{$this->period->from}_{$this->period->to}");
    }

    /**
     * Net Sales, transactions, the change against the baseline and Member Share.
     *
     * @param  \Closure(never): SalesFigures  $figures
     * @param  \Closure(never): (SalesComparison|null)  $comparison
     * @return list<ExportColumn>
     */
    protected function figureColumns(\Closure $figures, \Closure $comparison): array
    {
        $versus = $this->period->baseline() === SalesBaseline::WeekdayAverage ? 'vs rata-rata' : 'vs periode sebelumnya';

        return [
            ExportColumn::rupiah('Penjualan (Rp)', fn (object $row): int => $figures($row)->netSales),
            ExportColumn::integer('Transaksi', fn (object $row): int => $figures($row)->transactions),
            ExportColumn::rupiah('Rata-rata per transaksi (Rp)', fn (object $row): ?float => $figures($row)->averagePerTransaction()),
            ExportColumn::percent("{$versus} (%)", fn (object $row): ?float => $comparison($row)?->netSalesChangePercent()),
            ExportColumn::percent('Porsi member (%)', fn (object $row): ?float => self::percent($figures($row)->memberShare())),
        ];
    }

    protected static function percent(?float $ratio): ?float
    {
        return $ratio === null ? null : $ratio * 100;
    }

    protected static function statusLabel(StoreStatus $status): string
    {
        return match ($status) {
            StoreStatus::NotConnected => 'Toko baru',
            StoreStatus::Connected => 'Terhubung',
            StoreStatus::Deactivated => 'Nonaktif',
        };
    }
}
