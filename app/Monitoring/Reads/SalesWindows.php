<?php

namespace App\Monitoring\Reads;

use Carbon\CarbonImmutable;

/**
 * The Stores a sales read covers and the sale lines it sums for each: its "current" window
 * (the period) and its "base" windows (the weekday baseline days or the previous period).
 * Built by NetSales::windows(), summed by NetSales::totals().
 */
final readonly class SalesWindows
{
    public const string CURRENT = 'current';

    public const string BASE = 'base';

    /**
     * @param  list<int>  $storeIds  Every Store the read covers.
     * @param  list<int>  $comparableStoreIds  The Stores that have a baseline; comparisons cover only these.
     * @param  int  $baselineDayCount  Divide base sums by this for one baseline period: 4 weekdays, or 1 previous period.
     * @param  list<array{storeId: int, kind: string, from: string, to: string, upTo: CarbonImmutable|null, comparable: bool}>  $windows  Sale lines of the Business Days from..to, up to `upTo` when set.
     */
    public function __construct(
        public SalesPeriod $period,
        public array $storeIds,
        public array $comparableStoreIds,
        public int $baselineDayCount,
        public array $windows,
    ) {}
}
