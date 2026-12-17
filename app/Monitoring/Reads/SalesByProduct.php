<?php

namespace App\Monitoring\Reads;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * The products sold over a period nationally, in one Region or at one Store: the last level of
 * the drill-down Region > Store > product. A product that sold nothing and returned nothing in
 * the period is left out. For one Store, each row also carries its current stock. No user
 * filter (ADR 0007). Ported from sentosamart-next (lib/monitoring/sales.ts, salesByProduct).
 */
class SalesByProduct
{
    public function __construct(private readonly NetSales $netSales) {}

    /**
     * @param  int|null  $limit  The first rows only (e.g. 5 for "Produk terlaris").
     * @return list<ProductSalesRow> By Net Sales, largest first, then product code.
     */
    public function handle(SalesPeriod $period, ?int $regionId = null, ?int $storeId = null, ?int $limit = null): array
    {
        return $this->query($period, $regionId, $storeId)
            ->when($limit, fn (Builder $query) => $query->limit($limit))
            ->get()
            ->map(fn (object $record): ProductSalesRow => ProductSalesRow::fromRecord($record))
            ->all();
    }

    /**
     * One record per product sold, by Net Sales (largest first) then code: `product_id`,
     * `product_code`, `product_name`, `category`, `has_baseline`, `baseline`,
     * `baseline_day_count`, `current_stock`, `out_of_stock_since` and the NetSales::totals()
     * sums. Map each with ProductSalesRow::fromRecord(). For table reads and exports.
     */
    public function query(SalesPeriod $period, ?int $regionId = null, ?int $storeId = null): Builder
    {
        $windows = $this->netSales->windows($period, $regionId, $storeId);

        $query = DB::query()
            ->fromSub(NetSales::totals($windows, ['product_id' => 'sale_lines.product_id']), 'sums')
            ->join('products', 'products.id', '=', 'sums.product_id')
            ->where(fn (Builder $query) => $query->where('sums.net_sales', '!=', 0)->orWhere('sums.quantity', '!=', 0))
            ->select([
                'products.id as product_id', 'products.code as product_code', 'products.name as product_name',
                'products.category',
            ])
            ->selectRaw('?::boolean as has_baseline', [$windows->comparableStoreIds !== [] ? 'true' : 'false'])
            ->selectRaw('?::text as baseline', [$period->baseline()->value])
            ->selectRaw('?::int as baseline_day_count', [$windows->baselineDayCount])
            ->addSelect(array_map(fn (string $column): string => "sums.{$column}", NetSales::TOTALS));

        if ($storeId === null) {
            $query->selectRaw('null::bigint as current_stock, null::timestamptz as out_of_stock_since');
        } else {
            $query
                ->leftJoin('carried_products', fn (JoinClause $join) => $join
                    ->on('carried_products.product_id', '=', 'products.id')
                    ->where('carried_products.store_id', $storeId))
                ->leftJoinSub(
                    DB::table('stock_batches')->where('store_id', $storeId)->groupBy('product_id')->selectRaw('product_id, sum(quantity) as quantity'),
                    'stock',
                    'stock.product_id',
                    '=',
                    'products.id',
                )
                ->leftJoin('stockouts', fn (JoinClause $join) => $join
                    ->on('stockouts.product_id', '=', 'products.id')
                    ->where('stockouts.store_id', $storeId)
                    ->whereNull('stockouts.ended_at'))
                ->selectRaw('case when carried_products.id is null then null else coalesce(stock.quantity, 0) end as current_stock')
                ->addSelect('stockouts.started_at as out_of_stock_since');
        }

        return $query->orderByDesc('sums.net_sales')->orderBy('products.code');
    }
}
