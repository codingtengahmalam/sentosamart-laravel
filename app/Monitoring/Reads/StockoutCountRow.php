<?php

namespace App\Monitoring\Reads;

/**
 * The Stockouts of one Region or one Store per month, counted in the month each starts.
 */
final readonly class StockoutCountRow
{
    /**
     * @param  string|null  $code  The Store code; null for a Region.
     * @param  string|null  $regionName  The Store's Region; null for a Region.
     * @param  array<string, int>  $counts  Stockouts by month (Y-m), every month asked for.
     */
    public function __construct(
        public int $id,
        public ?string $code,
        public string $name,
        public ?string $regionName,
        public array $counts,
        public int $total,
    ) {}
}
