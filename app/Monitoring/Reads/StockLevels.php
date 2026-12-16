<?php

namespace App\Monitoring\Reads;

use App\Enums\PullKind;
use App\Models\CarriedProduct;
use App\Models\StockBatch;
use App\Models\Stockout;
use App\Models\Store;

/**
 * Stock levels per Store: the current Batches added up per Carried Product, with each Store's
 * last stock Pull time, for every active Store or those of one Region or one Store. A product
 * the Store never carried isn't listed, so it is never Out of Stock.
 */
class StockLevels
{
    /**
     * @return list<StoreStockLevels> By Store code.
     */
    public function handle(?int $regionId = null, ?int $storeId = null): array
    {
        $stores = Store::query()
            ->active()
            ->when($regionId, fn ($query) => $query->where('region_id', $regionId))
            ->when($storeId, fn ($query) => $query->whereKey($storeId))
            ->with('region')
            ->orderBy('code')
            ->get();
        $storeIds = $stores->modelKeys();

        $carried = CarriedProduct::query()
            ->whereIn('store_id', $storeIds)
            ->with('product')
            ->get()
            ->groupBy('store_id');

        $batches = StockBatch::query()
            ->whereIn('store_id', $storeIds)
            ->groupBy('store_id', 'product_id')
            ->selectRaw('store_id, product_id, sum(quantity) as quantity, count(*) as batch_count, min(expiry_date) as nearest_expiry')
            ->toBase()
            ->get()
            ->keyBy(fn (object $row): string => "{$row->store_id}|{$row->product_id}");

        $outOfStock = Stockout::query()
            ->open()
            ->whereIn('store_id', $storeIds)
            ->get(['store_id', 'product_id'])
            ->mapWithKeys(fn (Stockout $stockout): array => ["{$stockout->store_id}|{$stockout->product_id}" => true]);

        return $stores->map(function (Store $store) use ($carried, $batches, $outOfStock): StoreStockLevels {
            $rows = $carried->get($store->id, collect())
                ->map(function (CarriedProduct $carriedProduct) use ($store, $batches, $outOfStock): StockLevelRow {
                    $key = "{$store->id}|{$carriedProduct->product_id}";
                    $batch = $batches->get($key);

                    return new StockLevelRow(
                        $carriedProduct->product_id,
                        $carriedProduct->product->code,
                        $carriedProduct->product->name,
                        $carriedProduct->product->category,
                        (int) ($batch->quantity ?? 0),
                        (int) ($batch->batch_count ?? 0),
                        $batch?->nearest_expiry === null ? null : (string) $batch->nearest_expiry,
                        $outOfStock->has($key),
                    );
                })
                ->sort(fn (StockLevelRow $a, StockLevelRow $b): int => [$b->outOfStock, $a->productName, $a->productCode] <=> [$a->outOfStock, $b->productName, $b->productCode])
                ->values()
                ->all();

            return new StoreStockLevels($store, $store->lastSuccessfulPullAt(PullKind::Stock), $rows);
        })->all();
    }
}
