<?php

namespace App\Monitoring\Reads;

use App\Models\SaleLine;
use App\Models\Store;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;

/**
 * Units of one product a Store sold today up to an instant, and on an average same weekday.
 * Returns and voids carry negative quantities, so they come off. Ported from sentosamart-next
 * (lib/monitoring/units-sold.ts).
 */
class UnitsSold
{
    /** The weekday average looks at this many previous same weekdays (whole days). */
    private const int SAME_WEEKDAYS = 4;

    /**
     * @return array{today: int, weekdayAverage: int|null} `weekdayAverage` is null while the Store's pulled sales don't reach back 4 weeks.
     */
    public function handle(Store $store, int $productId, CarbonImmutable $at): array
    {
        $today = BusinessDay::of($at);
        $weekdays = array_map(
            fn (int $week): string => BusinessDay::addDays($today, -7 * $week),
            range(1, self::SAME_WEEKDAYS),
        );
        $firstDay = SaleLine::query()->where('store_id', $store->id)->min('business_day');
        $hasHistory = $firstDay !== null && (string) $firstDay <= end($weekdays);

        $unitsByDay = SaleLine::query()
            ->where('store_id', $store->id)
            ->where('product_id', $productId)
            ->whereIn('business_day', [$today, ...$weekdays])
            ->where('sold_at', '<=', $at)
            ->groupBy('business_day')
            ->selectRaw('business_day, sum(quantity) as units')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $day): array => [(string) $day->business_day => (int) $day->units]);

        return [
            'today' => $unitsByDay->get($today, 0),
            'weekdayAverage' => $hasHistory
                ? (int) round($unitsByDay->except([$today])->sum() / self::SAME_WEEKDAYS)
                : null,
        ];
    }
}
