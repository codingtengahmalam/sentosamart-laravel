<?php

namespace App\Monitoring\Reads;

use App\Enums\MemberStatus;
use App\Enums\StoreStatus;
use App\Monitoring\Rules\MemberActivity;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * New, Active and Inactive Members per Home Store on a Business Day (MemberActivity), for
 * every active Store or those of one Region or one Store. A Store without Members counts zero.
 */
class MembersByHomeStore
{
    /**
     * @param  string  $asOfDay  "Today" (Y-m-d): the Business Day the windows count back from.
     */
    public function handle(string $asOfDay, ?int $regionId = null, ?int $storeId = null): MembersByHomeStoreData
    {
        $rows = $this->query($asOfDay, $regionId, $storeId)
            ->get()
            ->map(fn (object $row): HomeStoreMembersRow => new HomeStoreMembersRow(
                (int) $row->store_id,
                $row->store_code,
                $row->store_name,
                (int) $row->region_id,
                $row->region_name,
                (int) $row->new_members,
                (int) $row->active_members,
                (int) $row->inactive_members,
                (int) $row->total_members,
            ));

        return new MembersByHomeStoreData($rows->all(), new MemberCounts(
            $rows->sum('newMembers'),
            $rows->sum('active'),
            $rows->sum('inactive'),
            $rows->sum('total'),
        ));
    }

    /**
     * One row per Store, by Store code: `store_id`, `store_code`, `store_name`, `region_id`,
     * `region_name`, `new_members`, `active_members`, `inactive_members` and `total_members`.
     * For table reads and exports.
     */
    public function query(string $asOfDay, ?int $regionId = null, ?int $storeId = null): Builder
    {
        $counts = MemberActivity::query($asOfDay)
            ->groupBy('members.home_store_id')
            ->select('members.home_store_id')
            ->selectRaw('count(*) filter (where members.status = ?) as new_members', [MemberStatus::New->value])
            ->selectRaw('count(*) filter (where members.status = ?) as active_members', [MemberStatus::Active->value])
            ->selectRaw('count(*) filter (where members.status = ?) as inactive_members', [MemberStatus::Inactive->value])
            ->selectRaw('count(*) as total_members');

        return DB::table('stores')
            ->join('regions', 'regions.id', '=', 'stores.region_id')
            ->leftJoinSub($counts, 'counts', 'counts.home_store_id', '=', 'stores.id')
            ->where('stores.status', '!=', StoreStatus::Deactivated->value)
            ->when($regionId, fn (Builder $query) => $query->where('stores.region_id', $regionId))
            ->when($storeId, fn (Builder $query) => $query->where('stores.id', $storeId))
            ->orderBy('stores.code')
            ->select([
                'stores.id as store_id', 'stores.code as store_code', 'stores.name as store_name',
                'regions.id as region_id', 'regions.name as region_name',
            ])
            ->selectRaw('coalesce(counts.new_members, 0) as new_members')
            ->selectRaw('coalesce(counts.active_members, 0) as active_members')
            ->selectRaw('coalesce(counts.inactive_members, 0) as inactive_members')
            ->selectRaw('coalesce(counts.total_members, 0) as total_members');
    }
}
