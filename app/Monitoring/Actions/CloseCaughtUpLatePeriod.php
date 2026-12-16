<?php

namespace App\Monitoring\Actions;

use App\Models\LatePeriod;
use App\Models\Store;
use App\Monitoring\Rules\LateStore;
use Carbon\CarbonImmutable;

/**
 * Closes a Store's open Late Period at the Reference Time once the Store is no longer Late:
 * every kind's last successful Pull is within 2 hours of it again. Every successful Pull
 * runs it, inside its transaction. A Reference Time before the Late Period started leaves it
 * open. Sends no email (no recovery email).
 */
class CloseCaughtUpLatePeriod
{
    /**
     * @return bool Whether a Late Period was closed.
     */
    public function handle(Store $store, CarbonImmutable $referenceTime): bool
    {
        $current = Store::query()->findOrFail($store->id);

        if (LateStore::isLateAt($current, $referenceTime)) {
            return false;
        }

        return LatePeriod::query()
            ->where('store_id', $store->id)
            ->open()
            ->where('started_at', '<=', $referenceTime)
            ->update(['ended_at' => $referenceTime]) > 0;
    }
}
