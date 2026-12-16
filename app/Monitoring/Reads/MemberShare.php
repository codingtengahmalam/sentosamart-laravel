<?php

namespace App\Monitoring\Reads;

use App\Enums\StoreStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Member Share (glossary): the Net Sales of Member Sales (lines with a member card, at any
 * Store; a Member's returns count against it) ÷ Net Sales, per Store, per Region and
 * nationally, over a range of WIB Business Days. Covers every active Store or those of one
 * Region or one Store; the national figure always covers every active Store. Ported from
 * sentosamart-next (lib/monitoring/members.ts, memberShare).
 */
class MemberShare
{
    /**
     * @param  string  $from  First Business Day (Y-m-d).
     * @param  string  $to  Last Business Day (Y-m-d), included.
     */
    public function handle(string $from, string $to, ?int $regionId = null, ?int $storeId = null): MemberShareData
    {
        $all = $this->query($from, $to)->get();
        $selected = $all
            ->when($regionId, fn (Collection $rows) => $rows->where('region_id', $regionId))
            ->when($storeId, fn (Collection $rows) => $rows->where('store_id', $storeId));

        $stores = $selected
            ->map(fn (object $row): MemberShareRow => self::row(
                (int) $row->store_id, $row->store_code, $row->store_name, $row->region_name,
                (int) $row->net_sales, (int) $row->member_sales,
            ))
            ->values()
            ->all();

        $regions = $selected
            ->groupBy('region_id')
            ->map(fn (Collection $rows): MemberShareRow => self::row(
                (int) $rows->first()->region_id, null, $rows->first()->region_name, null,
                $rows->sum(fn (object $row): int => (int) $row->net_sales),
                $rows->sum(fn (object $row): int => (int) $row->member_sales),
            ))
            ->sortBy('name')
            ->values()
            ->all();

        $nationalNetSales = $all->sum(fn (object $row): int => (int) $row->net_sales);
        $nationalMemberSales = $all->sum(fn (object $row): int => (int) $row->member_sales);

        return new MemberShareData(
            self::share($nationalMemberSales, $nationalNetSales),
            $nationalNetSales,
            $nationalMemberSales,
            $regions,
            $stores,
        );
    }

    /**
     * One row per Store, by Store code: `store_id`, `store_code`, `store_name`, `region_id`,
     * `region_name`, `net_sales`, `member_sales` and `member_share` (null without Net Sales).
     * For table reads and exports.
     */
    public function query(string $from, string $to, ?int $regionId = null, ?int $storeId = null): Builder
    {
        $sales = DB::table('sale_lines')
            ->whereBetween('sale_lines.business_day', [$from, $to])
            ->groupBy('sale_lines.store_id')
            ->select('sale_lines.store_id')
            ->selectRaw('sum(sale_lines.net_amount) as net_sales')
            ->selectRaw('coalesce(sum(sale_lines.net_amount) filter (where sale_lines.member_card_no is not null), 0) as member_sales');

        return DB::table('stores')
            ->join('regions', 'regions.id', '=', 'stores.region_id')
            ->leftJoinSub($sales, 'sales', 'sales.store_id', '=', 'stores.id')
            ->where('stores.status', '!=', StoreStatus::Deactivated->value)
            ->when($regionId, fn (Builder $query) => $query->where('stores.region_id', $regionId))
            ->when($storeId, fn (Builder $query) => $query->where('stores.id', $storeId))
            ->orderBy('stores.code')
            ->select([
                'stores.id as store_id', 'stores.code as store_code', 'stores.name as store_name',
                'regions.id as region_id', 'regions.name as region_name',
            ])
            ->selectRaw('coalesce(sales.net_sales, 0) as net_sales')
            ->selectRaw('coalesce(sales.member_sales, 0) as member_sales')
            ->selectRaw('sales.member_sales::numeric / nullif(sales.net_sales, 0) as member_share');
    }

    private static function row(int $id, ?string $code, string $name, ?string $regionName, int $netSales, int $memberSales): MemberShareRow
    {
        return new MemberShareRow($id, $code, $name, $regionName, $netSales, $memberSales, self::share($memberSales, $netSales));
    }

    private static function share(int $memberSales, int $netSales): ?float
    {
        return $netSales === 0 ? null : $memberSales / $netSales;
    }
}
