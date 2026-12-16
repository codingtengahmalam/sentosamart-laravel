<?php

namespace App\Monitoring\Reads;

use App\Enums\StoreStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Stores compared side by side over a period (every Store, or one Region's): Net Sales,
 * transactions, Member Share, the change against the baseline, the last sales Pull and the
 * Late marker. A live period leaves Deactivated Stores out and shows Not Connected Stores with
 * zero; a past period keeps the Deactivated Stores that sold in it or in its baseline. No user
 * filter (ADR 0007). Ported from sentosamart-next (lib/monitoring/sales.ts, salesByStore).
 */
class SalesByStore
{
    public function __construct(
        private readonly NetSales $netSales,
        private readonly LateStores $lateStores,
    ) {}

    /**
     * @return list<StoreSalesRow> By Net Sales, largest first, then Store code.
     */
    public function handle(SalesPeriod $period, ?int $regionId = null, ?int $storeId = null): array
    {
        return $this->query($period, $regionId, $storeId)
            ->get()
            ->map(fn (object $record): StoreSalesRow => StoreSalesRow::fromRecord($record))
            ->all();
    }

    /**
     * One record per Store, by Net Sales (largest first) then Store code: `store_id`,
     * `store_code`, `store_name`, `region_id`, `region_name`, `status`, `last_sales_pull_at`,
     * `is_late`, `has_baseline`, `baseline`, `baseline_day_count` and the NetSales::totals()
     * sums. Map each with StoreSalesRow::fromRecord(). For table reads and exports.
     */
    public function query(SalesPeriod $period, ?int $regionId = null, ?int $storeId = null): Builder
    {
        $windows = $this->netSales->windows($period, $regionId, $storeId);
        $sums = NetSales::totals($windows, ['store_id' => 'sale_lines.store_id']);

        $query = DB::table('stores')
            ->join('regions', 'regions.id', '=', 'stores.region_id')
            ->leftJoinSub($sums, 'sums', 'sums.store_id', '=', 'stores.id')
            ->whereIn('stores.id', $windows->storeIds)
            ->where(fn (Builder $query) => $query
                ->where('stores.status', '!=', StoreStatus::Deactivated->value)
                ->orWhere('sums.line_count', '>', 0))
            ->select([
                'stores.id as store_id', 'stores.code as store_code', 'stores.name as store_name',
                'regions.id as region_id', 'regions.name as region_name',
                'stores.status', 'stores.last_sales_pull_at',
            ])
            ->selectRaw('stores.id = any(?::bigint[]) as is_late', [NetSales::idArray($this->lateStores->currentIds($period->referenceTime))])
            ->selectRaw('(stores.id = any(?::bigint[]) and stores.status != ?) as has_baseline', [
                NetSales::idArray($windows->comparableStoreIds), StoreStatus::NotConnected->value,
            ])
            ->selectRaw('?::text as baseline', [$period->baseline()->value])
            ->selectRaw('?::int as baseline_day_count', [$windows->baselineDayCount]);

        foreach (NetSales::TOTALS as $column) {
            $query->selectRaw("coalesce(sums.{$column}, 0) as {$column}");
        }

        return $query->orderByDesc('net_sales')->orderBy('stores.code');
    }
}
