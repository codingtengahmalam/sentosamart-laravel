<?php

namespace App\Monitoring\Actions;

use App\Models\Store;
use App\Monitoring\Simulator\Simulator;

/**
 * Resets the simulator scenario "a product goes out of stock": the product is restocked to its
 * usual level, so the next stock Pull closes its Stockout. The Kontrol demo caller checks the
 * `use-control-page` ability.
 */
class ClearOutOfStock
{
    public function __construct(private readonly Simulator $simulator) {}

    public function handle(Store $store, string $productCode): void
    {
        $this->simulator->scenarios()->clearOutOfStock($store->code, $productCode);
    }
}
