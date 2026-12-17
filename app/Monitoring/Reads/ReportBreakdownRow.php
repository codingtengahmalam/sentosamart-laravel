<?php

namespace App\Monitoring\Reads;

/**
 * One row of a Report's "Penjualan per wilayah" (a Region, for every Store) or "Penjualan per
 * toko" (a Store, for one Region).
 */
final readonly class ReportBreakdownRow
{
    /**
     * @param  int  $id  The Region's or the Store's id.
     * @param  int  $storeCount  Stores in the row: active ones, and Deactivated ones that sold in the range or its previous period.
     * @param  int  $netSales  Whole Rupiah over the range.
     * @param  float|null  $share  Of the Coverage's Net Sales (0.403 = 40,3%); null when it has none.
     * @param  float|null  $changePercent  Against the previous period, in percent (3.9 = ▲ 3,9%); null when that had no Net Sales.
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $storeCount,
        public int $netSales,
        public ?float $share,
        public ?float $changePercent,
    ) {}
}
