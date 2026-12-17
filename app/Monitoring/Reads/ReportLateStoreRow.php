<?php

namespace App\Monitoring\Reads;

/**
 * One row of a Report's "Toko dengan data telat": a Store with Late Periods overlapping the
 * range.
 */
final readonly class ReportLateStoreRow
{
    /**
     * @param  int  $latePeriods  "Kali telat": its Late Periods overlapping the range.
     */
    public function __construct(
        public int $storeId,
        public string $code,
        public string $name,
        public string $regionName,
        public int $latePeriods,
    ) {}
}
