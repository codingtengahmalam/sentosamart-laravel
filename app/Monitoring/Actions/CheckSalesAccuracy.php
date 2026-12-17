<?php

namespace App\Monitoring\Actions;

use App\Models\Store;
use App\Monitoring\Reads\DailyNetSales;
use App\Monitoring\StoreSystem\StoreSystemException;
use App\Monitoring\StoreSystem\StoreSystemResolver;
use Carbon\CarbonImmutable;

/**
 * Compares our Net Sales per Business Day with the Store System's own daily total, at a
 * Reference Time (spec #15: at least 99.5%). A day's match is 1 when both are equal and drops
 * with the relative difference.
 */
class CheckSalesAccuracy
{
    public function __construct(
        private readonly StoreSystemResolver $storeSystems,
        private readonly DailyNetSales $dailyNetSales,
    ) {}

    /**
     * @param  string  $from  First Business Day (Y-m-d).
     * @param  string  $to  Last Business Day (Y-m-d).
     * @return array{days: list<array{business_day: string, ours: int, store_system: int, match: float}>, lowest_match: float}
     *
     * @throws StoreSystemException
     */
    public function handle(Store $store, string $from, string $to, CarbonImmutable $referenceTime): array
    {
        $theirs = $this->storeSystems->for($store)->dailyTotals($from, $to, $referenceTime);
        $ours = $this->dailyNetSales->handle($store, $from, $to, $referenceTime);

        $days = [];
        foreach ($theirs as $day) {
            $our = $ours[$day->businessDay] ?? 0;
            $match = $day->netSales === 0
                ? ($our === 0 ? 1.0 : 0.0)
                : max(0.0, 1.0 - abs($our - $day->netSales) / abs($day->netSales));

            $days[] = ['business_day' => $day->businessDay, 'ours' => $our, 'store_system' => $day->netSales, 'match' => $match];
        }

        return [
            'days' => $days,
            'lowest_match' => array_reduce($days, fn (float $lowest, array $day): float => min($lowest, $day['match']), 1.0),
        ];
    }
}
