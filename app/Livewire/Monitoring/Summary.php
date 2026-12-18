<?php

namespace App\Livewire\Monitoring;

use App\Livewire\Concerns\FiltersByLocation;
use App\Livewire\Concerns\PaginatesRows;
use App\Services\Reads\AlertHistory;
use App\Services\Reads\AlertHistoryRow;
use App\Services\Reads\HourlySalesRow;
use App\Services\Reads\ProductSalesRow;
use App\Services\Reads\RegionSalesRow;
use App\Services\Reads\SalesByHour;
use App\Services\Reads\SalesByProduct;
use App\Services\Reads\SalesByRegion;
use App\Services\Reads\SalesByStore;
use App\Services\Reads\SalesFigures;
use App\Services\Reads\SalesPeriod;
use App\Services\Reads\SalesSummary;
use App\Services\Reads\SalesSummaryData;
use App\Services\Reads\StoreSalesRow;
use App\Services\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Livewire\Component;

/**
 * Ringkasan (design screen 00), the post-login home: today's KPI tiles with the last 7 days,
 * Net Sales per hour against the weekday average, the comparison by Region (or by Store once
 * a Region is chosen) with the Late markers, the best-selling products and the latest Alerts
 * of every Store (AlertHistory). Every figure comes from the #24 sales reads at the current
 * time; this page only formats them.
 */
class Summary extends Component
{
    use FiltersByLocation, PaginatesRows;

    /** Days before today in the KPI tiles' sparklines. */
    private const int SPARKLINE_PAST_DAYS = 6;

    /** Alerts in the "Alert terbaru" card. */
    private const int LATEST_ALERTS = 5;

    /** Business Days, today included, the "Alert terbaru" card looks back over. */
    public const int LATEST_ALERT_DAYS = 7;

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
     *     alerts: list<AlertHistoryRow>,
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
            'alerts' => app(AlertHistory::class)
                ->paginate(BusinessDay::addDays($today->today, 1 - self::LATEST_ALERT_DAYS), $today->today, perPage: self::LATEST_ALERTS)
                ->items(),
        ];
    }
}
