<?php

namespace App\Monitoring\Reads;

use App\Enums\StoreStatus;
use App\Monitoring\Rules\BusinessDay;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Expiring Soon: the current Batches with stock whose expiry date falls within 7 days of a
 * Business Day (that day included), at every active Store or those of one Region or one
 * Store, soonest first.
 */
class ExpiringSoon
{
    /** Glossary: a Batch is Expiring Soon when it expires within the next 7 days. */
    public const int DAYS = 7;

    /**
     * @param  string  $businessDay  "Today" (Y-m-d): the Reference Time's or the current Business Day.
     * @return list<ExpiringBatchRow>
     */
    public function handle(string $businessDay, ?int $regionId = null, ?int $storeId = null): array
    {
        return $this->query($businessDay, $regionId, $storeId)
            ->get()
            ->map(fn (object $record): ExpiringBatchRow => ExpiringBatchRow::fromRecord($record, $businessDay))
            ->all();
    }

    /**
     * One record per Expiring Soon Batch, soonest first, then by Store code, product code and
     * Batch number: `store_id`, `store_code`, `store_name`, `region_name`, `product_id`,
     * `product_code`, `product_name`, `batch_no`, `quantity` and `expiry_date`. Map each with
     * ExpiringBatchRow::fromRecord(). For table reads and exports.
     */
    public function query(string $businessDay, ?int $regionId = null, ?int $storeId = null): Builder
    {
        return DB::table('stock_batches')
            ->join('stores', 'stores.id', '=', 'stock_batches.store_id')
            ->join('regions', 'regions.id', '=', 'stores.region_id')
            ->join('products', 'products.id', '=', 'stock_batches.product_id')
            ->where('stores.status', '!=', StoreStatus::Deactivated)
            ->when($regionId, fn (Builder $query) => $query->where('stores.region_id', $regionId))
            ->when($storeId, fn (Builder $query) => $query->where('stores.id', $storeId))
            ->where('stock_batches.quantity', '>', 0)
            ->whereBetween('stock_batches.expiry_date', [$businessDay, BusinessDay::addDays($businessDay, self::DAYS)])
            ->orderBy('stock_batches.expiry_date')
            ->orderBy('stores.code')
            ->orderBy('products.code')
            ->orderBy('stock_batches.batch_no')
            ->orderBy('stock_batches.id')
            ->select([
                'stores.id as store_id', 'stores.code as store_code', 'stores.name as store_name',
                'regions.name as region_name', 'products.id as product_id', 'products.code as product_code',
                'products.name as product_name', 'stock_batches.batch_no', 'stock_batches.quantity',
                'stock_batches.expiry_date',
            ]);
    }
}
