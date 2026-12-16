<?php

namespace App\Monitoring\Actions;

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;

/**
 * An Admin deactivates a closed Store. From then on it is never pulled, sends no Alerts, is
 * left out of the connected percentage and of live reads (Store::active()), but its Pulls,
 * sales and other history stay for Reports.
 */
class DeactivateStore
{
    /**
     * @param  CarbonImmutable  $deactivatedAt  The Reference Time of the Admin's decision.
     */
    public function handle(User $admin, Store $store, CarbonImmutable $deactivatedAt): Store
    {
        Gate::forUser($admin)->authorize('manage-locations');

        Store::query()
            ->whereKey($store->id)
            ->where('status', '!=', StoreStatus::Deactivated)
            ->update(['status' => StoreStatus::Deactivated, 'deactivated_at' => $deactivatedAt]);

        return $store->refresh();
    }
}
