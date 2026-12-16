<?php

namespace App\Monitoring\Actions;

use App\Enums\SalesDropOutcome;
use App\Models\LatePeriod;
use App\Models\SaleLine;
use App\Models\SalesDropEvaluation;
use App\Models\Store;
use App\Monitoring\Reads\LateStores;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\Rules\SalesDrop;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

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

        $baselineDays = SalesDrop::baselineDays($today, $this->firstSalesDay($store), $this->lateDays($store, $today));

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
     * The Business Day of the Store's first sale line we hold, or null when there is none.
     */
    private function firstSalesDay(Store $store): ?string
    {
        $day = SaleLine::query()->where('store_id', $store->id)->min('business_day');

        return $day === null ? null : (string) $day;
    }

    /**
     * The candidate baseline days of the Store that a Late Period overlapped.
     *
     * @return list<string>
     */
    private function lateDays(Store $store, string $today): array
    {
        $candidates = SalesDrop::candidateDays($today);
        $periods = $this->lateStores
            ->overlappingQuery(BusinessDay::start(end($candidates)), BusinessDay::start($today))
            ->where('store_id', $store->id)
            ->get(['started_at', 'ended_at']);

        return array_values(array_filter($candidates, function (string $day) use ($periods): bool {
            $start = BusinessDay::start($day);
            $end = BusinessDay::start(BusinessDay::addDays($day, 1));

            return $periods->contains(fn (LatePeriod $period): bool => $period->started_at->lessThan($end)
                && ($period->ended_at === null || $period->ended_at->greaterThan($start)));
        }));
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
        return SaleLine::query()
            ->where('store_id', $store->id)
            ->whereIn('business_day', $days)
            ->where(function (Builder $query) use ($days, $secondsIntoDay): void {
                foreach ($days as $day) {
                    $start = BusinessDay::start($day);
                    $query->orWhereBetween('sold_at', [$start, $start->addSeconds($secondsIntoDay)]);
                }
            })
            ->groupBy('business_day')
            ->selectRaw('business_day, sum(net_amount) as net_sales')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) $row->business_day => (int) $row->net_sales])
            ->all();
    }
}
