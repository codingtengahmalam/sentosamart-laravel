<?php

namespace App\Monitoring\Rules;

use App\Enums\Role;
use App\Models\User;

/**
 * What the sales dashboards (Ringkasan, Penjualan) show first for a user, as their location
 * filters: a Regional Manager opens on their Assigned Region, a Store Manager on their
 * Assigned Store (inside its Region), everyone else on all Regions. Only a default: the
 * screens apply it when the URL names no location, and every user can navigate anywhere
 * (ADR 0007).
 */
final class DefaultMonitoringFilter
{
    /**
     * @return array{region: int|null, store: int|null} The same names as the screens' and exports' query filters.
     */
    public static function for(User $user): array
    {
        return match ($user->role) {
            Role::RegionalManager => ['region' => $user->assigned_region_id, 'store' => null],
            Role::StoreManager => $user->assignedStore === null
                ? ['region' => null, 'store' => null]
                : ['region' => $user->assignedStore->region_id, 'store' => $user->assignedStore->id],
            default => ['region' => null, 'store' => null],
        };
    }
}
