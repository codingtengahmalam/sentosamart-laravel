<?php

namespace App\Monitoring\Rules;

use App\Enums\MemberStatus;
use App\Enums\SaleLineType;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Last Activity and Member status as of a Business Day (glossary, ADR 0004). The Store System
 * does not send a Member's last purchase, so it is derived here, at read time:
 * - last purchase: the latest Business Day of the Member's Member Sales at any Store, up to
 *   that day (returns and voids are not purchases);
 * - Last Activity: the later of the last purchase and the join date;
 * - New Member: joined at most 30 Business Days before that day, counted apart;
 * - of the others, Active Member: Last Activity at most 60 days before it; Inactive Member:
 *   more than 60 days before it.
 *
 * Ported from sentosamart-next (lib/monitoring/members.ts).
 */
final class MemberActivity
{
    /** A Member who joined within this many days is a New Member. */
    public const int NEW_MEMBER_DAYS = 30;

    /** A Member whose Last Activity is within this many days is Active; older is Inactive. */
    public const int ACTIVE_MEMBER_DAYS = 60;

    /**
     * Every Member who had joined by `$asOfDay`, as table `members` with all its columns plus
     * `last_purchase` (Y-m-d or null), `last_activity` (Y-m-d), `days_since_activity` (Business
     * Days from Last Activity to `$asOfDay`) and `status` (a MemberStatus value). Callers filter,
     * join, group and order it further.
     *
     * @param  string  $asOfDay  The Business Day (Y-m-d) the figures stand on: "today".
     */
    public static function query(string $asOfDay): Builder
    {
        $lastPurchase = DB::table('sale_lines')
            ->selectRaw('max(sale_lines.business_day)')
            ->whereColumn('sale_lines.member_card_no', 'members.card_no')
            ->where('sale_lines.type', SaleLineType::Sale->value)
            ->where('sale_lines.business_day', '<=', $asOfDay);

        $withLastPurchase = DB::table('members')
            ->select('members.*')
            ->selectSub($lastPurchase, 'last_purchase')
            ->where('members.join_date', '<=', $asOfDay);

        $withStatus = DB::query()
            ->fromSub($withLastPurchase, 'members')
            ->select('members.*')
            ->selectRaw('greatest(members.join_date, members.last_purchase) as last_activity')
            ->selectRaw('(?::date - greatest(members.join_date, members.last_purchase)) as days_since_activity', [$asOfDay])
            ->selectRaw(
                'case when members.join_date >= ?::date then ?::text when greatest(members.join_date, members.last_purchase) >= ?::date then ?::text else ?::text end as status',
                [
                    BusinessDay::addDays($asOfDay, -self::NEW_MEMBER_DAYS), MemberStatus::New->value,
                    BusinessDay::addDays($asOfDay, -self::ACTIVE_MEMBER_DAYS), MemberStatus::Active->value,
                    MemberStatus::Inactive->value,
                ],
            );

        return DB::query()->fromSub($withStatus, 'members');
    }
}
