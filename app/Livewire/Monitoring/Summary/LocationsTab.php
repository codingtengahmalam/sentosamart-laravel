<?php

namespace App\Livewire\Monitoring\Summary;

use App\Livewire\Concerns\OffersExports;
use App\Livewire\Concerns\PaginatesRows;
use App\Services\Reads\RegionSalesRow;
use App\Services\Reads\SalesByRegion;
use App\Services\Reads\SalesByStore;
use App\Services\Reads\SalesPeriod;
use App\Services\Reads\StoreSalesRow;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;

/**
 * Ringkasan's "Wilayah & toko" tab: today's Net Sales by Region (or by Store once a Region is chosen)
 * against the weekday average, and the Stores of the location with their Late markers, paged and
 * exportable.
 */
class LocationsTab extends SummaryTab
{
    use OffersExports, PaginatesRows;

    public function render(): View
    {
        $referenceTime = CarbonImmutable::now();

        try {
            $figures = $this->figures($referenceTime);
        } catch (QueryException $exception) {
            report($exception);
            $figures = null;
        }

        return view('livewire.monitoring.summary.locations-tab', [
            'referenceTime' => $referenceTime,
            'figures' => $figures,
        ]);
    }

    /**
     * @return array{regions: list<RegionSalesRow>, stores: list<StoreSalesRow>}
     */
    private function figures(CarbonImmutable $referenceTime): array
    {
        $today = SalesPeriod::today($referenceTime);

        return [
            'regions' => $this->regionId === null ? app(SalesByRegion::class)->handle($today) : [],
            'stores' => app(SalesByStore::class)->handle($today, $this->regionId),
        ];
    }
}
