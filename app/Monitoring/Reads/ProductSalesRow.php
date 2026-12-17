<?php

namespace App\Monitoring\Reads;

use App\Enums\ProductCategory;
use Carbon\CarbonImmutable;

/**
 * One product's sales over a period at a Store, in a Region or nationally: a row of "Produk di
 * <Store>" and "Produk terlaris".
 */
final readonly class ProductSalesRow
{
    /**
     * @param  int  $quantity  Units sold ("Terjual"); returns and voids come off.
     * @param  SalesFigures  $figures  Transactions count those with a sale line of the product.
     * @param  SalesComparison|null  $comparison  Null when no Store of the read has a baseline.
     * @param  int|null  $currentStock  "Stok sekarang" for one Store: its current Batches added up; null when the read covers several Stores or the Store doesn't carry the product.
     * @param  CarbonImmutable|null  $outOfStockSince  For one Store: when its open Stockout of the product started ("0, habis 23.12").
     */
    public function __construct(
        public int $productId,
        public string $code,
        public string $name,
        public ProductCategory $category,
        public int $quantity,
        public SalesFigures $figures,
        public ?SalesComparison $comparison,
        public ?int $currentStock,
        public ?CarbonImmutable $outOfStockSince,
    ) {}

    /**
     * From a record of SalesByProduct::query(), e.g. while exporting.
     */
    public static function fromRecord(object $record): self
    {
        return new self(
            (int) $record->product_id,
            $record->product_code,
            $record->product_name,
            ProductCategory::from($record->category),
            (int) $record->quantity,
            SalesFigures::fromRecord($record),
            $record->has_baseline ? SalesComparison::fromRecord($record) : null,
            $record->current_stock === null ? null : (int) $record->current_stock,
            $record->out_of_stock_since === null ? null : CarbonImmutable::parse($record->out_of_stock_since),
        );
    }
}
