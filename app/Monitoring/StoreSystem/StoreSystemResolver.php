<?php

namespace App\Monitoring\StoreSystem;

use App\Models\Store;
use App\Monitoring\Simulator\Simulator;
use InvalidArgumentException;

/**
 * Opens a Store's Store System, by `monitoring.store_system.driver`:
 * - "http" (production): its Store System address and access token, over HTTP;
 * - "simulator" (tests): this app's simulator, in-process, for the Store's code and access
 *   token, so a wrong token or a Store that stopped responding fails exactly as over HTTP.
 */
class StoreSystemResolver
{
    public function __construct(private readonly Simulator $simulator) {}

    public function for(Store $store): StoreSystem
    {
        return match (config('monitoring.store_system.driver')) {
            'http' => new HttpStoreSystem(
                $store->store_system_url,
                $store->access_token,
                (int) config('monitoring.store_system.timeout'),
            ),
            'simulator' => $this->simulator->storeSystem($store->code, $store->access_token),
            default => throw new InvalidArgumentException('Unknown Store System driver ['.config('monitoring.store_system.driver').'].'),
        };
    }
}
