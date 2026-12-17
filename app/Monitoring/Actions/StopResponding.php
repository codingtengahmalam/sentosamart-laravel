<?php

namespace App\Monitoring\Actions;

use App\Models\Store;
use App\Monitoring\Simulator\Simulator;

/**
 * Simulator scenario "stop responding": every request to the Store's simulated Store System
 * fails until it responds again, so its Pulls fail and, 2 hours after its oldest last
 * successful Pull, the late-store check makes it a Late Store. The Kontrol demo caller
 * checks the `use-control-page` ability.
 */
class StopResponding
{
    public function __construct(private readonly Simulator $simulator) {}

    public function handle(Store $store): void
    {
        $this->simulator->scenarios()->stopResponding($store->code);
    }
}
