<?php

namespace App\Monitoring\Reads;

use App\Enums\AlertKind;
use App\Monitoring\Rules\BusinessDay;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The Alert history: the Alerts raised over a range of Business Days, of one kind or all,
 * newest first, with their Store, recipients and whether their condition has recovered.
 * Every Store's, Deactivated ones included (their history stays). No user filter (ADR 0007).
 * Ported from sentosamart-next (lib/monitoring/alert-history.ts, listAlerts).
 */
class AlertHistory
{
    /**
     * One page of the history.
     *
     * @param  string  $from  First Business Day (Y-m-d).
     * @param  string  $to  Last Business Day (Y-m-d), included.
     * @return LengthAwarePaginator<int, AlertHistoryRow>
     */
    public function paginate(string $from, string $to, ?AlertKind $kind = null, int $perPage = 50, int $page = 1): LengthAwarePaginator
    {
        return $this->query($from, $to, $kind)
            ->paginate($perPage, page: $page)
            ->through(fn (object $record): AlertHistoryRow => AlertHistoryRow::fromRecord($record));
    }

    /**
     * Every Alert raised from the start of `$from` to the end of `$to` (WIB), newest first:
     * `alert_id`, `kind`, `occurred_at`, `store_id`, `store_code`, `store_name`,
     * `region_name`, `product_name`, `recipients` (names, ", "-separated, failed sends marked
     * "(gagal)"), `recovered` (null for Sales Drop), `late_since` and `details`. Map each with
     * AlertHistoryRow::fromRecord(). For table reads and exports.
     */
    public function query(string $from, string $to, ?AlertKind $kind = null): Builder
    {
        $recipients = DB::table('alert_recipients')
            ->join('users', 'users.id', '=', 'alert_recipients.user_id')
            ->whereColumn('alert_recipients.alert_id', 'alerts.id')
            ->selectRaw("coalesce(string_agg(users.name || case when alert_recipients.error is null then '' else ' (gagal)' end, ', ' order by users.name), '')");

        return DB::table('alerts')
            ->join('stores', 'stores.id', '=', 'alerts.store_id')
            ->join('regions', 'regions.id', '=', 'stores.region_id')
            ->leftJoin('products', 'products.id', '=', 'alerts.product_id')
            ->leftJoin('stockouts', 'stockouts.id', '=', 'alerts.stockout_id')
            ->leftJoin('late_periods', 'late_periods.id', '=', 'alerts.late_period_id')
            ->where('alerts.occurred_at', '>=', BusinessDay::start($from))
            ->where('alerts.occurred_at', '<', BusinessDay::start(BusinessDay::addDays($to, 1)))
            ->when($kind, fn (Builder $query) => $query->where('alerts.kind', $kind->value))
            ->select([
                'alerts.id as alert_id', 'alerts.kind', 'alerts.occurred_at', 'alerts.details',
                'stores.id as store_id', 'stores.code as store_code', 'stores.name as store_name',
                'regions.name as region_name', 'products.name as product_name',
                'late_periods.last_success_at as late_since',
            ])
            ->selectSub($recipients, 'recipients')
            ->selectRaw('case alerts.kind when ? then stockouts.ended_at is not null when ? then late_periods.ended_at is not null end as recovered', [
                AlertKind::Stockout->value, AlertKind::LateStore->value,
            ])
            ->orderByDesc('alerts.occurred_at')
            ->orderByDesc('alerts.id');
    }
}
