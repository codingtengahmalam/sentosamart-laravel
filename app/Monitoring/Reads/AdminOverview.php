<?php

namespace App\Monitoring\Reads;

use App\Enums\Role;
use App\Enums\StoreStatus;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;

/**
 * The Admin home: the share of active Stores that are connected (the "100% of Stores
 * connected" target, with Not Connected Stores counting against it and Deactivated Stores
 * left out), the Regions with no active Regional Manager, and a few counts.
 */
class AdminOverview
{
    public function handle(): AdminOverviewData
    {
        /** @var array<string, int> $storesByStatus */
        $storesByStatus = Store::query()
            ->toBase()
            ->groupBy('status')
            ->selectRaw('status, count(*) as total')
            ->pluck('total', 'status')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();

        $connected = $storesByStatus[StoreStatus::Connected->value] ?? 0;
        $notConnected = $storesByStatus[StoreStatus::NotConnected->value] ?? 0;
        $active = $connected + $notConnected;

        return new AdminOverviewData(
            activeStores: $active,
            connectedStores: $connected,
            notConnectedStores: $notConnected,
            deactivatedStores: $storesByStatus[StoreStatus::Deactivated->value] ?? 0,
            connectedPercentage: $active === 0 ? 0.0 : $connected / $active * 100,
            regionCount: Region::query()->count(),
            activeUsers: User::query()->whereNull('disabled_at')->count(),
            regionsWithoutRegionalManager: Region::query()
                ->whereNotExists(fn ($query) => $query
                    ->from('users')
                    ->whereColumn('users.assigned_region_id', 'regions.id')
                    ->where('users.role', Role::RegionalManager)
                    ->whereNull('users.disabled_at'))
                ->orderBy('name')
                ->get(),
        );
    }
}
