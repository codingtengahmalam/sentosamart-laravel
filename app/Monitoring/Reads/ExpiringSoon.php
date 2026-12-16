<?php

namespace App\Monitoring\Reads;

use App\Enums\StoreStatus;
use App\Monitoring\Rules\BusinessDay;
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
        return DB::table('stock_batches')
            ->join('stores', 'stores.id', '=', 'stock_batches.store_id')
            ->join('regions', 'regions.id', '=', 'stores.region_id')
            ->join('products', 'products.id', '=', 'stock_batches.product_id')
            ->where('stores.status', '!=', StoreStatus::Deactivated)
            ->when($regionId, fn ($query) => $query->where('stores.region_id', $regionId))
            ->when($storeId, fn ($query) => $query->where('stores.id', $storeId))
            ->where('stock_batches.quantity', '>', 0)
            ->whereBetween('stock_batches.expiry_date', [$businessDay, BusinessDay::addDays($businessDay, self::DAYS)])
            ->orderBy('stock_batches.expiry_date')
            ->orderBy('stores.code')
            ->orderBy('products.code')
            ->orderBy('stock_batches.batch_no')
            ->get([
                'stores.id as store_id', 'stores.code as store_code', 'stores.name as store_name',
                'regions.name as region_name', 'products.id as product_id', 'products.code as product_code',
                'products.name as product_name', 'stock_batches.batch_no', 'stock_batches.quantity',
                'stock_batches.expiry_date',
            ])
            ->map(fn (object $row): ExpiringBatchRow => new ExpiringBatchRow(
                (int) $row->store_id,
                $row->store_code,
                $row->store_name,
                $row->region_name,
                (int) $row->product_id,
                $row->product_code,
                $row->product_name,
                $row->batch_no,
                (int) $row->quantity,
                (string) $row->expiry_date,
                BusinessDay::daysBetween($businessDay, (string) $row->expiry_date),
            ))
            ->all();
    }
}
