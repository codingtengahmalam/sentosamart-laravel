<?php

namespace App\Monitoring\Reads;

use App\Models\LatePeriod;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\Rules\SalesDrop;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The weekday baseline of Stores for a Business Day (Rules\SalesDrop::baselineDays): the 4 most
 * recent same weekdays within 8 weeks for which we hold the Store's sales and that no Late
 * Period overlapped. Shared by the Sales Drop check and the "vs rata-rata" sales figures.
 */
class WeekdayBaseline
{
    public function __construct(private readonly LateStores $lateStores) {}

    /**
     * @param  list<int>  $storeIds
     * @return array<int, list<string>> The baseline days by Store id, most recent first; Stores with fewer than 4 qualifying days are left out.
     */
    public function forStores(array $storeIds, string $today): array
    {
        if ($storeIds === []) {
            return [];
        }

        $lateDays = $this->lateDays($storeIds, $today);
        $baselines = [];

        foreach ($this->firstSalesDays($storeIds) as $storeId => $firstSalesDay) {
            $days = SalesDrop::baselineDays($today, $firstSalesDay, $lateDays[$storeId] ?? []);

            if ($days !== null) {
                $baselines[$storeId] = $days;
            }
        }

        return $baselines;
    }

    /**
     * The Business Day of each Store's first sale line we hold, null without one. One index
     * lookup per Store.
     *
     * @param  list<int>  $storeIds
     * @return array<int, string|null>
     */
    private function firstSalesDays(array $storeIds): array
    {
        return DB::table('stores')
            ->whereIn('id', $storeIds)
            ->select('id')
            ->selectSub(
                DB::table('sale_lines')->whereColumn('sale_lines.store_id', 'stores.id')->selectRaw('min(business_day)'),
                'first_sales_day',
            )
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                (int) $row->id => $row->first_sales_day === null ? null : (string) $row->first_sales_day,
            ])
            ->all();
    }

    /**
     * The candidate baseline days of each Store that a Late Period overlapped.
     *
     * @param  list<int>  $storeIds
     * @return array<int, list<string>>
     */
    private function lateDays(array $storeIds, string $today): array
    {
        $candidates = SalesDrop::candidateDays($today);

        return $this->lateStores
            ->overlappingQuery(BusinessDay::start(end($candidates)), BusinessDay::start($today))
            ->whereIn('store_id', $storeIds)
            ->get(['store_id', 'started_at', 'ended_at'])
            ->groupBy('store_id')
            ->map(fn (Collection $periods): array => array_values(array_filter($candidates, function (string $day) use ($periods): bool {
                $start = BusinessDay::start($day);
                $end = BusinessDay::start(BusinessDay::addDays($day, 1));

                return $periods->contains(fn (LatePeriod $period): bool => $period->started_at->lessThan($end)
                    && ($period->ended_at === null || $period->ended_at->greaterThan($start)));
            })))
            ->all();
    }
}
