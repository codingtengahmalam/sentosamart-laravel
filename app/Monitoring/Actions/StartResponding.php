<?php

namespace App\Monitoring\Actions;

use App\Models\Store;
use App\Monitoring\Simulator\Simulator;

/**
 * Resets the simulator scenario "stop responding": the Store's simulated Store System
 * responds again, so its next successful Pulls close its Late Period. The Kontrol demo
 * caller checks the `use-control-page` ability.
 */
class StartResponding
{
    public function __construct(private readonly Simulator $simulator) {}

    public function handle(Store $store): void
    {
        $this->simulator->scenarios()->respondAgain($store->code);
    }
}
