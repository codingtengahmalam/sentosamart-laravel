<?php

namespace App\Monitoring\Actions;

use App\Enums\StoreStatus;
use App\Models\LatePeriod;
use App\Models\Store;
use App\Monitoring\Rules\LateStore;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The late-store check at a Reference Time, for every connected Store (or one Store): each
 * Late Store (Rules\LateStore) without an open Late Period opens one, starting at the
 * Reference Time, and raises its one Late Store Alert to every BI Lead. A Store that is
 * already Late opens nothing and sends nothing. Not Connected and Deactivated Stores are
 * never checked. The live scheduler runs it every 5 minutes; Kontrol demo and
 * `monitoring:run check-late` run it by hand.
 *
 * A successful Pull closes a Late Period (CloseCaughtUpLatePeriod); this check only closes
 * one a Pull left open although the Store is no longer Late.
 */
class CheckLateStores
{
    public function __construct(
        private readonly RaiseLateStoreAlert $raiseLateStoreAlert,
        private readonly CloseCaughtUpLatePeriod $closeCaughtUpLatePeriod,
    ) {}

    /**
     * @param  Store|null  $only  Check this Store only (default: every connected Store).
     * @return list<LateCheckResult> One per connected Store checked, by code.
     */
    public function handle(CarbonImmutable $referenceTime, ?Store $only = null): array
    {
        $stores = Store::query()
            ->where('status', StoreStatus::Connected)
            ->when($only !== null, fn ($query) => $query->whereKey($only->id))
            ->orderBy('code')
            ->get();

        $results = [];

        foreach ($stores as $store) {
            $late = LateStore::isLateAt($store, $referenceTime);
            $opened = null;

            if ($late) {
                $opened = $this->open($store, $referenceTime);
            } else {
                $this->closeCaughtUpLatePeriod->handle($store, $referenceTime);
            }

            $results[] = new LateCheckResult($store, $late, $opened, LateStore::oldestLastSuccessfulPull($store));
        }

        return $results;
    }

    /**
     * Opens the Store's Late Period with its Alert, unless one is open. The Alert is emailed
     * once both are saved.
     */
    private function open(Store $store, CarbonImmutable $referenceTime): ?LatePeriod
    {
        if ($store->latePeriods()->open()->exists()) {
            return null;
        }

        return DB::transaction(function () use ($store, $referenceTime): ?LatePeriod {
            $period = LatePeriod::query()->createOrFirst(
                ['store_id' => $store->id, 'ended_at' => null],
                ['started_at' => $referenceTime, 'last_success_at' => LateStore::oldestLastSuccessfulPull($store)],
            );

            if (! $period->wasRecentlyCreated) {
                return null;
            }

            $this->raiseLateStoreAlert->handle($period->setRelation('store', $store));

            return $period;
        });
    }
}
