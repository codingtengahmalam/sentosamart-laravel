<?php

namespace App\Monitoring\Actions;

use App\Models\Store;
use App\Monitoring\Simulator\Simulator;

/**
 * Clears every simulator scenario of one Store at once: it responds again, its products are
 * back in stock and its sales are usual. The Kontrol demo caller checks the
 * `use-control-page` ability.
 */
class ResetSimulatorScenarios
{
    public function __construct(private readonly Simulator $simulator) {}

    public function handle(Store $store): void
    {
        $this->simulator->scenarios()->resetStore($store->code);
    }
}
