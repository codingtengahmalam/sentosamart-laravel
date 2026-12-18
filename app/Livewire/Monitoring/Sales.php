<?php

namespace App\Livewire\Monitoring;

use App\Livewire\Concerns\FiltersByLocation;
use App\Livewire\Concerns\FiltersByPeriod;
use App\Livewire\Concerns\PaginatesRows;
use App\Services\Reads\ProductSalesRow;
use App\Services\Reads\RegionSalesRow;
use App\Services\Reads\SalesByProduct;
use App\Services\Reads\SalesByRegion;
use App\Services\Reads\SalesByStore;
use App\Services\Reads\SalesPeriod;
use App\Services\Reads\SalesSummary;
use App\Services\Reads\SalesSummaryData;
use App\Services\Reads\StoreSalesRow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Livewire\Component;

/**
 * Penjualan (design screen 01): a period (today, 7 or 30 days, or chosen dates), its KPI
 * tiles, the grouped bar chart against the baseline (today against the weekday average, any
 * other period against the previous one), and the drill-down Region › Store › product. The
 * period and the location live in the URL with the export filter names (`from`, `to`,
 * `region`, `store`). Every figure comes from the #24 sales reads; this page only formats them.
 */
class Sales extends Component
{
    use FiltersByLocation;
    use FiltersByPeriod;
    use PaginatesRows;

    public function mount(): void
    {
        $this->applyDefaultLocation();
        $this->applyPeriodFromUrl();
    }

    protected function pageRoute(): string
    {
        return 'sales.index';
    }

    /**
     * @return array<string, string>
     */
    protected function otherFilters(): array
    {
        return $this->periodFilters();
    }

    public function render(): View
    {
        $period = $this->period();

        try {
            $figures = $this->figures($period);
        } catch (QueryException $exception) {
            report($exception);
            $figures = null;
        }

        return view('livewire.monitoring.sales', [
            'period' => $period,
            'figures' => $figures,
        ])
            ->title('Penjualan')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Monitoring'],
                    ['label' => 'Penjualan'],
                ],
            ]);
    }

    /**
     * The reads behind the page: the KPI tiles, the chart's rows (Regions nationally, else the
     * Region's Stores) and the drill-down table's rows (Regions, a Region's Stores, or a
     * Store's products).
     *
     * @return array{
     *     summary: SalesSummaryData,
     *     chart: list<RegionSalesRow|StoreSalesRow>,
     *     products: list<ProductSalesRow>,
     * }|array{summary: SalesSummaryData}
     */
    private function figures(SalesPeriod $period): array
    {
        $summary = app(SalesSummary::class)->handle($period, $this->regionId(), $this->storeId());

        if ($summary->connectedStoreCount === 0 && $summary->figures->netSales === 0) {
            return ['summary' => $summary];
        }

        return [
            'summary' => $summary,
            'chart' => $this->regionId() === null
                ? app(SalesByRegion::class)->handle($period)
                : app(SalesByStore::class)->handle($period, $this->regionId()),
            'products' => $this->storeId() === null ? [] : app(SalesByProduct::class)->handle($period, $this->regionId(), $this->storeId()),
        ];
    }
}
