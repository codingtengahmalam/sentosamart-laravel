<?php

namespace App\Monitoring\Reads;

use App\Enums\ProductCategory;

/**
 * One Carried Product's current stock at a Store: its Batches added up.
 */
final readonly class StockLevelRow
{
    /**
     * @param  int  $quantity  Total across the product's current Batches.
     * @param  int  $batchCount  Current Batches with stock.
     * @param  string|null  $nearestExpiry  The soonest expiry date of those Batches (Y-m-d), null without stock.
     * @param  bool  $outOfStock  The product has an open Stockout.
     */
    public function __construct(
        public int $productId,
        public string $productCode,
        public string $productName,
        public ProductCategory $category,
        public int $quantity,
        public int $batchCount,
        public ?string $nearestExpiry,
        public bool $outOfStock,
    ) {}
}
