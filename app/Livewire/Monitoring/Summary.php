<?php

namespace App\Livewire\Monitoring;

use App\Livewire\Concerns\FiltersSalesByLocation;
use App\Monitoring\Reads\HourlySalesRow;
use App\Monitoring\Reads\ProductSalesRow;
use App\Monitoring\Reads\RegionSalesRow;
use App\Monitoring\Reads\SalesByHour;
use App\Monitoring\Reads\SalesByProduct;
use App\Monitoring\Reads\SalesByRegion;
use App\Monitoring\Reads\SalesByStore;
use App\Monitoring\Reads\SalesFigures;
use App\Monitoring\Reads\SalesPeriod;
use App\Monitoring\Reads\SalesSummary;
use App\Monitoring\Reads\SalesSummaryData;
use App\Monitoring\Reads\StoreSalesRow;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Livewire\Component;

/**
 * Ringkasan (design screen 00), the post-login home: today's KPI tiles with the last 7 days,
 * Net Sales per hour against the weekday average, the comparison by Region (or by Store once
 * a Region is chosen) with the Late markers, and the best-selling products. Every figure comes
 * from the #24 sales reads at the current time; this page only formats them.
 */
class Summary extends Component
{
    use FiltersSalesByLocation;

    /** Days before today in the KPI tiles' sparklines. */
    private const int SPARKLINE_PAST_DAYS = 6;

    public function mount(): void
    {
        $this->applyDefaultLocation();
    }

    protected function pageRoute(): string
    {
        return 'dashboard';
    }

    public function render(): View
    {
        $referenceTime = CarbonImmutable::now();

        try {
            $figures = $this->figures($referenceTime);
        } catch (QueryException $exception) {
            report($exception);
            $figures = null;
        }

        return view('livewire.monitoring.summary', [
            'referenceTime' => $referenceTime,
            'figures' => $figures,
        ])
            ->title('Ringkasan')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Monitoring'],
                    ['label' => 'Ringkasan'],
                ],
            ]);
    }

    /**
     * The reads behind the page, for today at the Reference Time.
     *
     * @return array{
     *     summary: SalesSummaryData,
     *     days: array<string, SalesFigures>,
     *     hours: list<HourlySalesRow>,
     *     regions: list<RegionSalesRow>,
     *     stores: list<StoreSalesRow>,
     *     products: list<ProductSalesRow>,
     * }|array{summary: SalesSummaryData}
     */
    private function figures(CarbonImmutable $referenceTime): array
    {
        $today = SalesPeriod::today($referenceTime);
        $summary = app(SalesSummary::class)->handle($today, $this->regionId(), $this->storeId());

        if ($summary->connectedStoreCount === 0) {
            return ['summary' => $summary];
        }

        $days = [];

        foreach (range(self::SPARKLINE_PAST_DAYS, 1) as $daysAgo) {
            $day = BusinessDay::addDays($today->today, -$daysAgo);
            $days[$day] = app(SalesSummary::class)->handle(SalesPeriod::between($day, $day, $referenceTime), $this->regionId(), $this->storeId())->figures;
        }

        $days[$today->today] = $summary->figures;

        return [
            'summary' => $summary,
            'days' => $days,
            'hours' => app(SalesByHour::class)->handle($referenceTime, $this->regionId(), $this->storeId()),
            'regions' => $this->regionId() === null ? app(SalesByRegion::class)->handle($today) : [],
            'stores' => app(SalesByStore::class)->handle($today, $this->regionId()),
            'products' => app(SalesByProduct::class)->handle($today, $this->regionId(), $this->storeId(), limit: 5),
        ];
    }
}
