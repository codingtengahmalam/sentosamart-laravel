<?php

namespace App\Monitoring\Reads;

use App\Models\Store;
use Carbon\CarbonImmutable;

/**
 * A Store's current stock per Carried Product, with its last successful stock Pull time.
 */
final readonly class StoreStockLevels
{
    /**
     * @param  Store  $store  With its Region.
     * @param  CarbonImmutable|null  $lastStockPullAt  Null before its first successful stock Pull.
     * @param  list<StockLevelRow>  $rows  Every Carried Product: Out of Stock first, then by name.
     */
    public function __construct(
        public Store $store,
        public ?CarbonImmutable $lastStockPullAt,
        public array $rows,
    ) {}
}
