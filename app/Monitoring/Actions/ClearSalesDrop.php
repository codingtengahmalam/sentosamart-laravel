<?php

namespace App\Monitoring\Actions;

use App\Models\Store;
use App\Monitoring\Simulator\Simulator;

/**
 * Resets the simulator scenario "sales drop": the Store's simulated Store System makes its
 * usual transactions again. The Kontrol demo caller checks the `use-control-page` ability.
 */
class ClearSalesDrop
{
    public function __construct(private readonly Simulator $simulator) {}

    public function handle(Store $store): void
    {
        $this->simulator->scenarios()->clearSalesDrop($store->code);
    }
}
