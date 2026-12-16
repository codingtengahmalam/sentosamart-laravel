<?php

namespace App\Monitoring\Reads;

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
        return NetSales::linesBetween($from, $to, $upTo)
            ->where('sale_lines.store_id', $store->id)
            ->groupBy('sale_lines.business_day')
            ->orderBy('sale_lines.business_day')
            ->select('sale_lines.business_day')
            ->selectRaw(NetSales::sum().' as net_sales')
            ->get()
            ->mapWithKeys(fn (object $day): array => [(string) $day->business_day => (int) $day->net_sales])
            ->all();
    }
}
