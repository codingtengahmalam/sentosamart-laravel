<?php

namespace App\Monitoring\Reads;

/**
 * The Member Share of one Region or one Store over a range of Business Days.
 */
final readonly class MemberShareRow
{
    /**
     * @param  string|null  $code  The Store code; null for a Region.
     * @param  string|null  $regionName  The Store's Region; null for a Region.
     * @param  int  $netSales  Whole Rupiah.
     * @param  int  $memberSales  Net Sales of Member Sales, whole Rupiah.
     * @param  float|null  $share  Member Sales ÷ Net Sales; null without Net Sales.
     */
    public function __construct(
        public int $id,
        public ?string $code,
        public string $name,
        public ?string $regionName,
        public int $netSales,
        public int $memberSales,
        public ?float $share,
    ) {}
}
