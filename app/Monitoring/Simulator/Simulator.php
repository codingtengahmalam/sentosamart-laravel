<?php

namespace App\Monitoring\Simulator;

use App\Monitoring\StoreSystem\StoreSystem;

/**
 * The simulated Store System of every Store code (ADR 0003), generated from a per-Store seed
 * and the requested time, with the demo scenarios applied. Served over HTTP at
 * /api/sim/stores/{code}/... while `monitoring.simulator.enabled` is on, and called
 * in-process by tests. Accepts only `monitoring.simulator.access_token`.
 */
class Simulator
{
    private readonly SalesGenerator $sales;

    private readonly StockGenerator $stock;

    private readonly MemberRoster $members;

    /**
     * @param  float  $scale  Multiplies the number of transactions a day (1 is about 200).
     */
    public function __construct(
        private readonly SimulatorScenarios $scenarios,
        private readonly string $accessToken,
        float $scale = 1.0,
    ) {
        $catalog = new SimulatedCatalog;
        $this->members = new MemberRoster;
        $this->sales = new SalesGenerator($catalog, $this->members, $scale);
        $this->stock = new StockGenerator($this->sales, $catalog);
    }

    /**
     * The Store System of one Store, called with an access token it will check.
     */
    public function storeSystem(string $storeCode, string $accessToken): StoreSystem
    {
        return new SimulatedStoreSystem(
            $storeCode,
            $accessToken,
            $this->accessToken,
            $this->sales,
            $this->stock,
            $this->members,
            $this->scenarios,
        );
    }

    public function scenarios(): SimulatorScenarios
    {
        return $this->scenarios;
    }
}
