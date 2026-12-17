<?php

namespace App\Monitoring\Simulator;

use App\Models\SimulatorScenario;

/**
 * The demo scenarios of the simulated Store Systems, stored per Store code until cleared, so
 * the HTTP routes, queue workers and in-process calls all see the same state:
 * - "not responding": every request fails until it responds again;
 * - products forced Out of Stock: their Batches report nothing until cleared;
 * - a sales drop: on one Business Day the Store makes only a share of its usual transactions.
 */
class SimulatorScenarios
{
    /**
     * The Store System stops responding: every request fails until it responds again.
     */
    public function stopResponding(string $storeCode): void
    {
        $this->update($storeCode, ['not_responding' => true]);
    }

    public function respondAgain(string $storeCode): void
    {
        $this->update($storeCode, ['not_responding' => false]);
    }

    public function isNotResponding(string $storeCode): bool
    {
        return (bool) $this->find($storeCode)?->not_responding;
    }

    /**
     * Forces a product Out of Stock at a Store: its Batches report nothing until cleared.
     */
    public function forceOutOfStock(string $storeCode, string $productCode): void
    {
        $codes = $this->outOfStockProductCodes($storeCode);

        if (! in_array($productCode, $codes, true)) {
            $codes[] = $productCode;
            sort($codes, SORT_STRING);
        }

        $this->update($storeCode, ['out_of_stock_product_codes' => $codes]);
    }

    /**
     * Clears it: the product is back to its usual stock (a restock).
     */
    public function clearOutOfStock(string $storeCode, string $productCode): void
    {
        $codes = array_values(array_diff($this->outOfStockProductCodes($storeCode), [$productCode]));

        $this->update($storeCode, ['out_of_stock_product_codes' => $codes]);
    }

    /**
     * @return list<string>
     */
    public function outOfStockProductCodes(string $storeCode): array
    {
        return $this->find($storeCode)->out_of_stock_product_codes ?? [];
    }

    /**
     * On one Business Day the Store makes only `$multiplier` (0–1) of its usual transactions.
     */
    public function dropSales(string $storeCode, string $businessDay, float $multiplier): void
    {
        $this->update($storeCode, [
            'sales_drop_business_day' => $businessDay,
            'sales_drop_multiplier' => min(1, max(0, $multiplier)),
        ]);
    }

    public function clearSalesDrop(string $storeCode): void
    {
        $this->update($storeCode, ['sales_drop_business_day' => null, 'sales_drop_multiplier' => null]);
    }

    /**
     * @return array{businessDay: string, multiplier: float}|null
     */
    public function salesDrop(string $storeCode): ?array
    {
        $scenario = $this->find($storeCode);

        if ($scenario?->sales_drop_business_day === null || $scenario->sales_drop_multiplier === null) {
            return null;
        }

        return ['businessDay' => $scenario->sales_drop_business_day, 'multiplier' => (float) $scenario->sales_drop_multiplier];
    }

    /**
     * Clears every scenario of one Store.
     */
    public function resetStore(string $storeCode): void
    {
        SimulatorScenario::query()->where('store_code', $storeCode)->delete();
    }

    /**
     * Clears every scenario of every Store.
     */
    public function reset(): void
    {
        SimulatorScenario::query()->delete();
    }

    private function find(string $storeCode): ?SimulatorScenario
    {
        return SimulatorScenario::query()->where('store_code', $storeCode)->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function update(string $storeCode, array $attributes): void
    {
        SimulatorScenario::query()->updateOrCreate(['store_code' => $storeCode], $attributes);
    }
}
