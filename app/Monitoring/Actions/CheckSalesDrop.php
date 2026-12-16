<?php

namespace App\Monitoring\Actions;

use App\Enums\SalesDropOutcome;
use App\Models\SalesDropEvaluation;
use App\Models\Store;
use App\Monitoring\Reads\LateStores;
use App\Monitoring\Reads\NetSales;
use App\Monitoring\Reads\WeekdayBaseline;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\Rules\SalesDrop;
use Carbon\CarbonImmutable;

/**
 * The Sales Drop check of one Store at a Reference Time, run at the end of each of its
 * successful sales Pulls (PullSales::afterSuccess, inside the Pull's transaction). Rules in
 * Rules\SalesDrop. Nothing is evaluated or recorded:
 * - before 10:00 WIB;
 * - when the Store was already evaluated this Business Day (at most once per day);
 * - while the Store is Late at the Reference Time, so it is evaluated by a later Pull that
 *   day once it caught up;
 * - with fewer than 4 baseline days.
 *
 * Otherwise the evaluation is recorded with its figures, and a Drop raises the Store's one
 * Sales Drop Alert of the day to the Regional Managers of its Region.
 */
class CheckSalesDrop
{
    public function __construct(
        private readonly LateStores $lateStores,
        private readonly WeekdayBaseline $weekdayBaseline,
        private readonly RaiseSalesDropAlert $raiseSalesDropAlert,
    ) {}

    /**
     * @return SalesDropEvaluation|null The evaluation recorded, or null when none was.
     */
    public function handle(Store $store, CarbonImmutable $referenceTime): ?SalesDropEvaluation
    {
        $secondsIntoDay = BusinessDay::secondsIntoDay($referenceTime);
        $today = BusinessDay::of($referenceTime);

        if (! SalesDrop::isEvaluatedAt($secondsIntoDay)
            || $this->wasEvaluated($store, $today)
            || $this->lateStores->isLate($store, $referenceTime)) {
            return null;
        }

        $baselineDays = $this->weekdayBaseline->forStores([$store->id], $today)[$store->id] ?? null;

        if ($baselineDays === null) {
            return null;
        }

        $netSales = $this->netSalesUpTo($store, [$today, ...$baselineDays], $secondsIntoDay);
        $todayNetSales = $netSales[$today] ?? 0;
        $baselineTotal = array_sum(array_map(fn (string $day): int => $netSales[$day] ?? 0, $baselineDays));
        $dayCount = count($baselineDays);
        $isDrop = SalesDrop::isDrop($todayNetSales, $baselineTotal, $dayCount);

        $evaluation = SalesDropEvaluation::query()->createOrFirst(
            ['store_id' => $store->id, 'business_day' => $today],
            [
                'evaluated_at' => $referenceTime,
                'net_sales' => $todayNetSales,
                'baseline_average' => (int) round($baselineTotal / $dayCount),
                'ratio' => $baselineTotal > 0 ? round($todayNetSales * $dayCount / $baselineTotal, 4) : null,
                'baseline_days' => $baselineDays,
                'outcome' => $isDrop ? SalesDropOutcome::Drop : SalesDropOutcome::NoDrop,
            ],
        );

        if (! $evaluation->wasRecentlyCreated) {
            return null;
        }

        if ($isDrop) {
            $this->raiseSalesDropAlert->handle($store, $evaluation, $baselineTotal);
        }

        return $evaluation;
    }

    private function wasEvaluated(Store $store, string $today): bool
    {
        return SalesDropEvaluation::query()
            ->where('store_id', $store->id)
            ->where('business_day', $today)
            ->exists();
    }

    /**
     * The Store's Net Sales on each of the days from 00:00 WIB up to and including the same
     * time of day, in whole Rupiah, by Business Day. Returns and voids come off.
     *
     * @param  list<string>  $days
     * @return array<string, int>
     */
    private function netSalesUpTo(Store $store, array $days, int $secondsIntoDay): array
    {
        return NetSales::linesUpToTimeOfDay($days, $secondsIntoDay)
            ->where('sale_lines.store_id', $store->id)
            ->groupBy('sale_lines.business_day')
            ->select('sale_lines.business_day')
            ->selectRaw(NetSales::sum().' as net_sales')
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) $row->business_day => (int) $row->net_sales])
            ->all();
    }
}
