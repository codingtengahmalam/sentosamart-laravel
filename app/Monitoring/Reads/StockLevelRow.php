<?php

namespace App\Monitoring\Reads;

use App\Enums\ProductCategory;
use Carbon\CarbonImmutable;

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
     * @param  CarbonImmutable|null  $lastStockPullAt  The Store's last successful stock Pull ("Stok diperbarui").
     */
    public function __construct(
        public int $storeId,
        public string $storeCode,
        public string $storeName,
        public string $regionName,
        public int $productId,
        public string $productCode,
        public string $productName,
        public ProductCategory $category,
        public int $quantity,
        public int $batchCount,
        public ?string $nearestExpiry,
        public bool $outOfStock,
        public ?CarbonImmutable $lastStockPullAt,
    ) {}

    /**
     * From a record of StockLevels::query(), e.g. while exporting.
     */
    public static function fromRecord(object $record): self
    {
        return new self(
            (int) $record->store_id,
            $record->store_code,
            $record->store_name,
            $record->region_name,
            (int) $record->product_id,
            $record->product_code,
            $record->product_name,
            ProductCategory::from($record->category),
            (int) $record->quantity,
            (int) $record->batch_count,
            $record->nearest_expiry === null ? null : (string) $record->nearest_expiry,
            (bool) $record->out_of_stock,
            $record->last_stock_pull_at === null ? null : CarbonImmutable::parse($record->last_stock_pull_at),
        );
    }
}
