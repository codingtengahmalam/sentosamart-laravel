<?php

namespace App\Monitoring\Reads;

use App\Enums\StoreStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Regions compared side by side over a period: the SalesByStore rows added up per Region, so
 * a Region is always the sum of its Stores. No user filter (ADR 0007). Ported from
 * sentosamart-next (lib/monitoring/sales.ts, salesByRegion).
 */
class SalesByRegion
{
    public function __construct(private readonly SalesByStore $salesByStore) {}

    /**
     * @return list<RegionSalesRow> By Net Sales, largest first, then name.
     */
    public function handle(SalesPeriod $period): array
    {
        return $this->query($period)
            ->get()
            ->map(fn (object $record): RegionSalesRow => RegionSalesRow::fromRecord($record))
            ->all();
    }

    /**
     * One record per Region with Stores in the read, by Net Sales (largest first) then name:
     * `region_id`, `region_name`, `store_count`, `connected_store_count`, `late_store_count`,
     * `has_baseline`, `baseline`, `baseline_day_count` and the NetSales::totals() sums. Map
     * each with RegionSalesRow::fromRecord(). For table reads and exports.
     */
    public function query(SalesPeriod $period): Builder
    {
        $query = DB::query()
            ->fromSub($this->salesByStore->query($period), 'store_sales')
            ->groupBy('region_id', 'region_name')
            ->select('region_id', 'region_name')
            ->selectRaw('count(*) as store_count')
            ->selectRaw('count(*) filter (where status = ?) as connected_store_count', [StoreStatus::Connected->value])
            ->selectRaw('count(*) filter (where is_late) as late_store_count')
            ->selectRaw('bool_or(has_baseline) as has_baseline')
            ->selectRaw('min(baseline) as baseline')
            ->selectRaw('min(baseline_day_count) as baseline_day_count');

        foreach (NetSales::TOTALS as $column) {
            $query->selectRaw("sum({$column})::bigint as {$column}");
        }

        return $query->orderByDesc('net_sales')->orderBy('region_name');
    }
}
