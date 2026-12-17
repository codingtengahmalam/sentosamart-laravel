<?php

namespace App\Monitoring\Actions;

use App\Models\Store;
use App\Monitoring\Simulator\Simulator;

/**
 * Simulator scenario "a product goes out of stock": the Store's simulated Store System reports
 * no stock for the product until the scenario is cleared, so the next stock Pull opens a
 * Stockout and its Alert (when the Store carries the product). The Kontrol demo caller checks
 * the `use-control-page` ability.
 */
class ForceOutOfStock
{
    public function __construct(private readonly Simulator $simulator) {}

    public function handle(Store $store, string $productCode): void
    {
        $this->simulator->scenarios()->forceOutOfStock($store->code, $productCode);
    }
}
