<?php

namespace App\Monitoring\Simulator;

use App\Monitoring\StoreSystem\StoreSystem;
use App\Monitoring\StoreSystem\StoreSystemException;
use Carbon\CarbonImmutable;

/**
 * One Store's simulated Store System. Answers the contract the way a real Store System would,
 * including refusing a wrong access token and failing while it is "not responding".
 */
class SimulatedStoreSystem implements StoreSystem
{
    public function __construct(
        private readonly string $storeCode,
        private readonly string $accessToken,
        private readonly string $expectedAccessToken,
        private readonly SalesGenerator $sales,
        private readonly StockGenerator $stock,
        private readonly MemberRoster $members,
        private readonly SimulatorScenarios $scenarios,
    ) {}

    public function salesLines(CarbonImmutable $since, CarbonImmutable $asOf, ?CarbonImmutable $until = null): array
    {
        $this->authorize();

        return $this->sales->salesBetween($this->storeCode, $since, $until ?? $asOf, $asOf, $this->scenarios->salesDrop($this->storeCode));
    }

    public function dailyTotals(string $from, string $to, CarbonImmutable $asOf): array
    {
        $this->authorize();

        return $this->sales->dailyTotals($this->storeCode, $from, $to, $asOf, $this->scenarios->salesDrop($this->storeCode));
    }

    public function stock(CarbonImmutable $asOf): array
    {
        $this->authorize();

        return $this->stock->stockAt($this->storeCode, $asOf, $this->scenarios->outOfStockProductCodes($this->storeCode));
    }

    public function members(?CarbonImmutable $since, CarbonImmutable $asOf): array
    {
        $this->authorize();

        return $this->members->membersBetween($this->storeCode, $since, $asOf);
    }

    /**
     * @throws StoreSystemException
     */
    private function authorize(): void
    {
        if ($this->scenarios->isNotResponding($this->storeCode)) {
            throw new StoreSystemException('Sistem toko tidak merespons', 503);
        }

        if (! hash_equals($this->expectedAccessToken, $this->accessToken)) {
            throw new StoreSystemException('Token akses ditolak', 401);
        }
    }
}
