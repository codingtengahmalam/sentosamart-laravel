<?php

namespace App\Monitoring\Reads;

use App\Enums\MemberStatus;
use App\Enums\StoreStatus;
use App\Monitoring\Rules\MemberActivity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;

/**
 * The Inactive Member list on a Business Day (MemberActivity): Members of every active Home
 * Store, or of one Region or one Store, whose Last Activity is more than 60 days ago, most
 * recently active first. A search matches part of the name (any case), of the card number, or
 * of the phone number's digits (so "0857-2210" finds "0857 2210 6684").
 */
class InactiveMembers
{
    /**
     * One page of the list.
     *
     * @param  string  $asOfDay  "Today" (Y-m-d): the Business Day the windows count back from.
     * @return LengthAwarePaginator<int, InactiveMemberRow>
     */
    public function paginate(
        string $asOfDay,
        ?int $regionId = null,
        ?int $storeId = null,
        ?string $search = null,
        int $perPage = 25,
        int $page = 1,
    ): LengthAwarePaginator {
        return $this->query($asOfDay, $regionId, $storeId, $search)
            ->paginate($perPage, page: $page)
            ->through(fn (object $row): InactiveMemberRow => self::toRow($row));
    }

    /**
     * Every matching Inactive Member, most recently active first, then by name and card number:
     * `card_no`, `name`, `phone`, `home_store_id`, `home_store_code`, `home_store_name`,
     * `region_name`, `join_date`, `last_purchase`, `last_activity` and `days_inactive`. For
     * table reads and exports (chunk or lazy it; it can be long).
     */
    public function query(string $asOfDay, ?int $regionId = null, ?int $storeId = null, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        $digits = preg_replace('/\D/', '', $search);

        return MemberActivity::query($asOfDay)
            ->join('stores', 'stores.id', '=', 'members.home_store_id')
            ->join('regions', 'regions.id', '=', 'stores.region_id')
            ->where('members.status', MemberStatus::Inactive->value)
            ->where('stores.status', '!=', StoreStatus::Deactivated->value)
            ->when($regionId, fn (Builder $query) => $query->where('stores.region_id', $regionId))
            ->when($storeId, fn (Builder $query) => $query->where('stores.id', $storeId))
            ->when($search !== '', function (Builder $query) use ($search, $digits): void {
                $pattern = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function (Builder $matches) use ($pattern, $digits): void {
                    $matches->where('members.name', 'ilike', $pattern)
                        ->orWhere('members.card_no', 'ilike', $pattern)
                        ->when($digits !== '', fn (Builder $query) => $query->orWhereRaw(
                            "regexp_replace(members.phone, '\\D', '', 'g') like ?",
                            ["%{$digits}%"],
                        ));
                });
            })
            ->orderByDesc('members.last_activity')
            ->orderBy('members.name')
            ->orderBy('members.card_no')
            ->select([
                'members.card_no', 'members.name', 'members.phone', 'members.home_store_id',
                'stores.code as home_store_code', 'stores.name as home_store_name', 'regions.name as region_name',
                'members.join_date', 'members.last_purchase', 'members.last_activity',
                'members.days_since_activity as days_inactive',
            ]);
    }

    private static function toRow(object $row): InactiveMemberRow
    {
        return new InactiveMemberRow(
            $row->card_no,
            $row->name,
            $row->phone,
            (int) $row->home_store_id,
            $row->home_store_code,
            $row->home_store_name,
            $row->region_name,
            (string) $row->join_date,
            $row->last_purchase === null ? null : (string) $row->last_purchase,
            (string) $row->last_activity,
            (int) $row->days_inactive,
        );
    }
}
