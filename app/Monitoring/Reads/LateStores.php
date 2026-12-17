<?php

namespace App\Monitoring\Reads;

use App\Enums\StoreStatus;
use App\Models\LatePeriod;
use App\Models\Store;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Late Stores and their Late Periods, for the Late markers on dashboards, the data status
 * page and Reports. No user filter (ADR 0007).
 */
class LateStores
{
    /**
     * The ids of the Stores that are Late at an instant: connected Stores with a Late Period
     * that started by then and had not ended. A set for marking rows, in id order.
     *
     * @return list<int>
     */
    public function currentIds(CarbonImmutable $at): array
    {
        return $this->lateAt($at)
            ->orderBy('store_id')
            ->pluck('store_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * The ids of the Stores that are Late at an instant with data missing from before another
     * one: their Late Period's oldest last successful Pull (or its start, when a kind was never
     * pulled) came before it. A Report counts these as incomplete. In id order.
     *
     * @return list<int>
     */
    public function currentIdsMissingDataBefore(CarbonImmutable $at, CarbonImmutable $before): array
    {
        return $this->lateAt($at)
            ->whereRaw('coalesce(last_success_at, started_at) < ?', [$before])
            ->orderBy('store_id')
            ->pluck('store_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Whether the Store is Late at an instant.
     */
    public function isLate(Store $store, CarbonImmutable $at): bool
    {
        return $this->lateAt($at)->where('store_id', $store->id)->exists();
    }

    /**
     * Every Late Period that overlaps the range [from, to), with its Store, by start then
     * Store: those that started before `to` and had not ended by `from`. Deactivated Stores
     * keep their history here.
     *
     * @return Collection<int, LatePeriod>
     */
    public function overlapping(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->overlappingQuery($from, $to)
            ->with('store')
            ->orderBy('started_at')
            ->orderBy('store_id')
            ->get();
    }

    /**
     * The Late Periods overlapping the range [from, to), for callers that narrow them further
     * (e.g. to one Region or Store).
     *
     * @return Builder<LatePeriod>
     */
    public function overlappingQuery(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return LatePeriod::query()
            ->where('started_at', '<', $to)
            ->where(fn (Builder $query) => $query->whereNull('ended_at')->orWhere('ended_at', '>', $from));
    }

    /**
     * @return Builder<LatePeriod>
     */
    private function lateAt(CarbonImmutable $at): Builder
    {
        return LatePeriod::query()
            ->where('started_at', '<=', $at)
            ->where(fn (Builder $query) => $query->whereNull('ended_at')->orWhere('ended_at', '>', $at))
            ->whereHas('store', fn (Builder $query) => $query->where('status', StoreStatus::Connected));
    }
}
