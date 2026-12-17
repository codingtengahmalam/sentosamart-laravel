<?php

namespace App\Monitoring\Actions;

use App\Models\Store;
use App\Monitoring\Simulator\Simulator;

/**
 * Simulator scenario "sales drop": on one Business Day the Store's simulated Store System makes
 * only `$multiplier` (0–1, e.g. 0.6 for a 40% drop) of its usual transactions, so a sales Pull
 * from 10:00 WIB that day finds a Sales Drop and raises its Alert. It stays until cleared. The
 * Kontrol demo caller checks the `use-control-page` ability and passes the Reference Time's
 * Business Day.
 */
class SetSalesDrop
{
    public function __construct(private readonly Simulator $simulator) {}

    public function handle(Store $store, string $businessDay, float $multiplier): void
    {
        $this->simulator->scenarios()->dropSales($store->code, $businessDay, $multiplier);
    }
}
