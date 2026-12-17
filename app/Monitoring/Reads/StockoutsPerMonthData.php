<?php

namespace App\Monitoring\Reads;

/**
 * Stockouts per Region and per Store for a range of months.
 */
final readonly class StockoutsPerMonthData
{
    /**
     * @param  list<string>  $months  Y-m, oldest first.
     * @param  list<StockoutCountRow>  $regions  Most Stockouts first, then by name.
     * @param  list<StockoutCountRow>  $stores  Most Stockouts first, then by code.
     */
    public function __construct(
        public array $months,
        public array $regions,
        public array $stores,
    ) {}
}
