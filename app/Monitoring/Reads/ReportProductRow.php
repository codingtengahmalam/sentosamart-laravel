<?php

namespace App\Monitoring\Reads;

/**
 * One product of a Report's best or slowest list, over the range across the Coverage.
 */
final readonly class ReportProductRow
{
    /**
     * @param  int  $netSales  Whole Rupiah; zero for a carried product that sold nothing.
     * @param  int  $quantity  Units sold; returns and voids come off.
     */
    public function __construct(
        public int $productId,
        public string $code,
        public string $name,
        public int $netSales,
        public int $quantity,
    ) {}
}
