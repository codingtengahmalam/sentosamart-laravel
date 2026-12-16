<?php

namespace App\Monitoring\Reads;

use Carbon\CarbonImmutable;

/**
 * The KPI tiles of a period, nationally or for one Region or Store.
 */
final readonly class SalesSummaryData
{
    /**
     * @param  SalesComparison|null  $comparison  Null when no Store has a baseline.
     * @param  int  $storeCount  Stores in the read: active ones (a live period) plus Deactivated ones that sold (a past period).
     * @param  int  $lateStoreCount  Of those, the ones Late at the Reference Time ("3 toko telat").
     * @param  CarbonImmutable|null  $oldestLastSalesPullAt  The oldest last successful sales Pull of the connected Stores ("Data per 23.45"); null when none is connected or pulled.
     */
    public function __construct(
        public SalesPeriod $period,
        public SalesFigures $figures,
        public ?SalesComparison $comparison,
        public int $storeCount,
        public int $connectedStoreCount,
        public int $lateStoreCount,
        public int $regionCount,
        public ?CarbonImmutable $oldestLastSalesPullAt = null,
    ) {}
}
