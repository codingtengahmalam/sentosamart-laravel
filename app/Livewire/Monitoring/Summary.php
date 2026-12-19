<?php

namespace App\Livewire\Monitoring;

use App\Livewire\Concerns\FiltersByLocation;
use App\Services\Reads\SalesFigures;
use App\Services\Reads\SalesPeriod;
use App\Services\Reads\SalesSummary;
use App\Services\Reads\SalesSummaryData;
use App\Services\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Ringkasan (design screen 00), the post-login home: today's KPI tiles with the last 7 days and the
 * late-data alert, then the details in tabs, one context each (TABS): Net Sales per hour, the
 * comparison by Region or Store with the Stores table, the best-selling products, and the latest
 * Alerts. Each tab is its own component (Summary\*Tab) and reads only its own figures, so only the
 * open tab's reads run. The tab is kept in the URL (`tab`), beside the location.
 */
class Summary extends Component
{
    use FiltersByLocation;

    /** The tabs, by their name in the URL, each rendered by the component of the same name in Summary\. */
    public const array TABS = [
        'hourly' => 'Per jam',
        'locations' => 'Wilayah & toko',
        'products' => 'Produk terlaris',
        'alerts' => 'Alert terbaru',
    ];

    /** The tab Ringkasan opens on, left out of the URL. */
    public const string DEFAULT_TAB = 'hourly';

    /** Days before today in the KPI tiles' sparklines. */
    private const int SPARKLINE_PAST_DAYS = 6;

    #[Url(history: true, except: self::DEFAULT_TAB)]
    public string $tab = self::DEFAULT_TAB;

    public function mount(): void
    {
        $this->applyDefaultLocation();
        $this->keepValidTab();
    }

    public function updatedTab(): void
    {
        $this->keepValidTab();
    }

    protected function pageRoute(): string
    {
        return 'dashboard';
    }

    /**
     * The drill-down links keep the open tab.
     *
     * @return array<string, string>
     */
    protected function otherFilters(): array
    {
        return $this->tab === self::DEFAULT_TAB ? [] : ['tab' => $this->tab];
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

    private function keepValidTab(): void
    {
        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = self::DEFAULT_TAB;
        }
    }

    /**
     * The reads above the tabs, for today at the Reference Time.
     *
     * @return array{summary: SalesSummaryData, days: array<string, SalesFigures>}|array{summary: SalesSummaryData}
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
        ];
    }
}
