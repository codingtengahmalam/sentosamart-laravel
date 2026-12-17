<?php

namespace App\Monitoring\Reads;

use App\Models\Region;
use Illuminate\Support\Collection;

/**
 * The figures of the Admin home: how many Stores are connected, and which Regions'
 * Stockout and Sales Drop Alerts reach nobody by email.
 */
final readonly class AdminOverviewData
{
    /**
     * @param  int  $activeStores  Stores that are not Deactivated: connected plus Not Connected.
     * @param  float  $connectedPercentage  Connected ÷ active Stores × 100, 0 when there are no active Stores.
     * @param  int  $activeUsers  Users who are not disabled.
     * @param  Collection<int, Region>  $regionsWithoutRegionalManager  By name.
     */
    public function __construct(
        public int $activeStores,
        public int $connectedStores,
        public int $notConnectedStores,
        public int $deactivatedStores,
        public float $connectedPercentage,
        public int $regionCount,
        public int $activeUsers,
        public Collection $regionsWithoutRegionalManager,
    ) {}
}
