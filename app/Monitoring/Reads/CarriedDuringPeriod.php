<?php

namespace App\Monitoring\Reads;

use App\Monitoring\Rules\BusinessDay;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The products carried during a range of Business Days at some of a set of Stores: in stock
 * on a stock Pull during the range, in stock on the last stock Pull before it (so on the shelf
 * when the range began), or sold during it. A Report's slowest products are chosen from these,
 * so a product that sold nothing still counts. Ported from sentosamart-next
 * (lib/monitoring/reports.ts, carriedInRange).
 */
class CarriedDuringPeriod
{
    /**
     * One record per product: `product_id`. Only a Carried Product can have been in stock, so
     * the stock observations are looked up per Carried Product, along the index.
     *
     * @param  list<int>  $storeIds
     * @param  string  $from  First Business Day (Y-m-d).
     * @param  string  $to  Last Business Day (Y-m-d), included.
     */
    public function query(array $storeIds, string $from, string $to): Builder
    {
        $start = BusinessDay::start($from);
        $end = BusinessDay::start(BusinessDay::addDays($to, 1));
        $observations = fn (): Builder => DB::table('stock_observations')
            ->whereColumn('stock_observations.store_id', 'carried_products.store_id')
            ->whereColumn('stock_observations.product_id', 'carried_products.product_id');

        $inStock = DB::table('carried_products')
            ->select('carried_products.product_id')
            ->whereIn('carried_products.store_id', $storeIds)
            ->where('carried_products.first_carried_at', '<', $end)
            ->where(fn (Builder $query) => $query
                ->whereExists($observations()
                    ->where('stock_observations.observed_at', '>=', $start)
                    ->where('stock_observations.observed_at', '<', $end)
                    ->where('stock_observations.quantity', '>', 0))
                ->orWhere(
                    $observations()
                        ->select('stock_observations.quantity')
                        ->where('stock_observations.observed_at', '<', $start)
                        ->orderByDesc('stock_observations.observed_at')
                        ->limit(1),
                    '>',
                    0,
                ));

        $sold = NetSales::linesBetween($from, $to)
            ->select('sale_lines.product_id')
            ->whereIn('sale_lines.store_id', $storeIds);

        return $inStock->union($sold);
    }
}
