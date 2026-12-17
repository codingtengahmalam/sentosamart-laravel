<?php

namespace App\Monitoring\Reads;

/**
 * Net Sales in one WIB hour of today, with the weekday average line.
 */
final readonly class HourlySalesRow
{
    /**
     * @param  int  $hour  0–23, WIB.
     * @param  int  $netSales  Today, whole Rupiah.
     * @param  int|null  $weekdayAverage  The same hour on an average baseline day (whole days, so hours after the Reference Time have a marker too), whole Rupiah; null when no Store has a baseline.
     */
    public function __construct(
        public int $hour,
        public int $netSales,
        public ?int $weekdayAverage,
    ) {}
}
