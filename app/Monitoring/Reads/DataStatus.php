<?php

namespace App\Monitoring\Reads;

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Enums\StoreDataStatus;
use App\Enums\StoreStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * "Status data toko": every Store with its last successful Pull of sales, stock and Members,
 * its data status at an instant (StoreDataStatus: Late from LateStores, Not Connected,
 * Deactivated, otherwise on time) and the latest failed Pull that came after the last success
 * of its kind, with its error. Late Stores first (longest Late first), then new, on time and
 * Deactivated Stores, each by Region and name. No user filter (ADR 0007).
 * Ported from sentosamart-next (lib/monitoring/late.ts, listDataStatus), with Deactivated
 * Stores and the last error added.
 */
class DataStatus
{
    public function __construct(private LateStores $lateStores) {}

    /**
     * Every Store, or those of one status, at an instant.
     *
     * @return list<DataStatusRow>
     */
    public function handle(CarbonImmutable $at, ?StoreDataStatus $status = null): array
    {
        return $this->query($at, $status)
            ->get()
            ->map(fn (object $record): DataStatusRow => DataStatusRow::fromRecord($record))
            ->all();
    }

    /**
     * The Stores at an instant, of one status or all, in the page's order: `store_id`,
     * `store_code`, `store_name`, `region_id`, `region_name`, `store_status`, `data_status`
     * (a StoreDataStatus value), `last_sales_pull_at`, `last_stock_pull_at`,
     * `last_members_pull_at`, `added_at`, `deactivated_at`, `late_since`,
     * `last_failed_pull_at`, `last_failed_pull_kind` and `last_error`. Map each with
     * DataStatusRow::fromRecord(). For table reads and exports.
     */
    public function query(CarbonImmutable $at, ?StoreDataStatus $status = null): Builder
    {
        $lateIds = $this->lateStores->currentIds($at);
        $dataStatus = $this->dataStatusExpression();

        return DB::table('stores')
            ->join('regions', 'regions.id', '=', 'stores.region_id')
            ->leftJoin('late_periods', function (JoinClause $join) use ($at, $lateIds): void {
                $join->on('late_periods.store_id', '=', 'stores.id')
                    ->where('late_periods.started_at', '<=', $at)
                    ->where(fn ($query) => $query->whereNull('late_periods.ended_at')->orWhere('late_periods.ended_at', '>', $at))
                    ->whereIn('late_periods.store_id', $lateIds);
            })
            ->leftJoinLateral($this->lastFailure(), 'last_failure')
            ->when($status, fn (Builder $query) => $query->whereRaw("{$dataStatus} = ?", [$status->value]))
            ->select([
                'stores.id as store_id', 'stores.code as store_code', 'stores.name as store_name',
                'regions.id as region_id', 'regions.name as region_name', 'stores.status as store_status',
                'stores.last_sales_pull_at', 'stores.last_stock_pull_at', 'stores.last_members_pull_at',
                'stores.created_at as added_at', 'stores.deactivated_at',
                'late_periods.started_at as late_since',
                'last_failure.reference_time as last_failed_pull_at',
                'last_failure.kind as last_failed_pull_kind',
                'last_failure.error as last_error',
            ])
            ->selectRaw("{$dataStatus} as data_status")
            ->orderByRaw('case '.$dataStatus.' when ? then 0 when ? then 1 when ? then 2 else 3 end', [
                StoreDataStatus::Late->value, StoreDataStatus::NotConnected->value, StoreDataStatus::OnTime->value,
            ])
            ->orderBy('late_periods.started_at')
            ->orderBy('regions.name')
            ->orderBy('stores.name')
            ->orderBy('stores.id');
    }

    /**
     * The StoreDataStatus value of a row, in SQL.
     */
    private function dataStatusExpression(): string
    {
        $pdo = DB::connection()->getPdo();

        return sprintf(
            '(case when stores.status = %s then %s when stores.status = %s then %s when late_periods.id is not null then %s else %s end)',
            $pdo->quote(StoreStatus::Deactivated->value),
            $pdo->quote(StoreDataStatus::Deactivated->value),
            $pdo->quote(StoreStatus::NotConnected->value),
            $pdo->quote(StoreDataStatus::NotConnected->value),
            $pdo->quote(StoreDataStatus::Late->value),
            $pdo->quote(StoreDataStatus::OnTime->value),
        );
    }

    /**
     * The Store's latest failed Pull that came after the last successful Pull of its kind.
     */
    private function lastFailure(): Builder
    {
        $lastSuccess = collect(PullKind::cases())
            ->map(fn (PullKind $kind): string => "when '{$kind->value}' then stores.{$kind->lastSuccessfulPullColumn()}")
            ->implode(' ');

        return DB::table('pulls')
            ->select(['pulls.reference_time', 'pulls.kind', 'pulls.error'])
            ->whereColumn('pulls.store_id', 'stores.id')
            ->where('pulls.outcome', PullOutcome::Failed->value)
            ->whereRaw("pulls.reference_time > coalesce(case pulls.kind {$lastSuccess} end, '-infinity'::timestamptz)")
            ->orderByDesc('pulls.reference_time')
            ->orderByDesc('pulls.id')
            ->limit(1);
    }
}
