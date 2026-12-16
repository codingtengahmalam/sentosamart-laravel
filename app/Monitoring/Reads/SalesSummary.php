<?php

namespace App\Monitoring\Reads;

use App\Enums\StoreStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The KPI tiles of a period (Net Sales, transactions, average per transaction, Member Share,
 * each against its baseline) nationally, for one Region or for one Store: the SalesByStore
 * rows added up, so the national figure is always the sum of the Stores. No user filter
 * (ADR 0007). Ported from sentosamart-next (lib/monitoring/sales.ts, salesSummary).
 */
class SalesSummary
{
    public function __construct(private readonly SalesByStore $salesByStore) {}

    public function handle(SalesPeriod $period, ?int $regionId = null, ?int $storeId = null): SalesSummaryData
    {
        /** @var Collection<int, StoreSalesRow> $stores */
        $stores = collect($this->salesByStore->handle($period, $regionId, $storeId));

        return new SalesSummaryData(
            $period,
            $stores->reduce(fn (SalesFigures $total, StoreSalesRow $row): SalesFigures => $total->plus($row->figures), SalesFigures::zero()),
            SalesComparison::sum($stores->pluck('comparison')->filter()->values()->all()),
            $stores->count(),
            $stores->where('status', StoreStatus::Connected)->count(),
            $stores->where('isLate', true)->count(),
            $stores->pluck('regionId')->unique()->count(),
            $stores->where('status', StoreStatus::Connected)->pluck('lastSalesPullAt')->filter()->sortBy(fn (CarbonImmutable $at): int => $at->getTimestamp())->first(),
        );
    }
}
