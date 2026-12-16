<?php

namespace App\Monitoring\Reads;

use App\Models\SaleLine;
use App\Models\Store;
use Carbon\CarbonImmutable;

/**
 * A Store's Net Sales per Business Day, from its pulled sale lines.
 */
class DailyNetSales
{
    /**
     * @param  string  $from  First Business Day (Y-m-d).
     * @param  string  $to  Last Business Day (Y-m-d).
     * @param  CarbonImmutable|null  $upTo  Count only lines sold up to this instant.
     * @return array<string, int> Net Sales in whole Rupiah by Business Day, for the days that have sales, in day order.
     */
    public function handle(Store $store, string $from, string $to, ?CarbonImmutable $upTo = null): array
    {
        return SaleLine::query()
            ->where('store_id', $store->id)
            ->whereBetween('business_day', [$from, $to])
            ->when($upTo, fn ($query) => $query->where('sold_at', '<=', $upTo))
            ->groupBy('business_day')
            ->orderBy('business_day')
            ->selectRaw('business_day, sum(net_amount) as net_sales')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $day): array => [(string) $day->business_day => (int) $day->net_sales])
            ->all();
    }
}
