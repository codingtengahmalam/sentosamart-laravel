<?php

namespace App\Monitoring\Reads;

use App\Enums\PullKind;
use App\Enums\StoreStatus;
use App\Models\Store;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

        $rows = $this->query($regionId, $storeId)
            ->get()
            ->map(fn (object $record): StockLevelRow => StockLevelRow::fromRecord($record))
            ->groupBy('storeId');

        return $stores
            ->map(fn (Store $store): StoreStockLevels => new StoreStockLevels(
                $store,
                $store->lastSuccessfulPullAt(PullKind::Stock),
                $rows->get($store->id, new Collection)->values()->all(),
            ))
            ->all();
    }

    /**
     * One record per active Store and Carried Product, by Store code, then Out of Stock first,
     * then product name and code: `store_id`, `store_code`, `store_name`, `region_name`,
     * `last_stock_pull_at`, `product_id`, `product_code`, `product_name`, `category`,
     * `quantity`, `batch_count`, `nearest_expiry` and `out_of_stock`. Map each with
     * StockLevelRow::fromRecord(). For table reads and exports.
     */
    public function query(?int $regionId = null, ?int $storeId = null): Builder
    {
        $batches = DB::table('stock_batches')
            ->groupBy('store_id', 'product_id')
            ->selectRaw('store_id, product_id, sum(quantity) as quantity, count(*) as batch_count, min(expiry_date) as nearest_expiry');

        return DB::table('carried_products')
            ->join('stores', 'stores.id', '=', 'carried_products.store_id')
            ->join('regions', 'regions.id', '=', 'stores.region_id')
            ->join('products', 'products.id', '=', 'carried_products.product_id')
            ->leftJoinSub($batches, 'batches', fn (JoinClause $join) => $join
                ->on('batches.store_id', '=', 'carried_products.store_id')
                ->on('batches.product_id', '=', 'carried_products.product_id'))
            ->where('stores.status', '!=', StoreStatus::Deactivated->value)
            ->when($regionId, fn (Builder $query) => $query->where('stores.region_id', $regionId))
            ->when($storeId, fn (Builder $query) => $query->where('stores.id', $storeId))
            ->select([
                'stores.id as store_id', 'stores.code as store_code', 'stores.name as store_name',
                'regions.name as region_name', 'stores.last_stock_pull_at',
                'products.id as product_id', 'products.code as product_code', 'products.name as product_name',
                'products.category',
            ])
            ->selectRaw('coalesce(batches.quantity, 0) as quantity')
            ->selectRaw('coalesce(batches.batch_count, 0) as batch_count')
            ->selectRaw('batches.nearest_expiry')
            ->selectRaw('exists (select 1 from stockouts where stockouts.store_id = carried_products.store_id and stockouts.product_id = carried_products.product_id and stockouts.ended_at is null) as out_of_stock')
            ->orderBy('stores.code')
            ->orderByDesc('out_of_stock')
            ->orderByRaw('products.name collate "C"')
            ->orderBy('products.code');
    }
}
