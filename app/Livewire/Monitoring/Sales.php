<?php

namespace App\Livewire\Monitoring;

use App\Livewire\Concerns\FiltersSalesByLocation;
use App\Monitoring\Reads\ProductSalesRow;
use App\Monitoring\Reads\RegionSalesRow;
use App\Monitoring\Reads\SalesByProduct;
use App\Monitoring\Reads\SalesByRegion;
use App\Monitoring\Reads\SalesByStore;
use App\Monitoring\Reads\SalesPeriod;
use App\Monitoring\Reads\SalesSummary;
use App\Monitoring\Reads\SalesSummaryData;
use App\Monitoring\Reads\StoreSalesRow;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Url;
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
    use FiltersSalesByLocation;

    /** The period presets, by their number of days. */
    public const array PRESETS = [1 => 'Hari ini', 7 => '7 hari', 30 => '30 hari'];

    /** The first Business Day (Y-m-d), or '' for today. */
    #[Url(history: true, except: '')]
    public string $from = '';

    /** The last Business Day (Y-m-d), or '' for today. */
    #[Url(history: true, except: '')]
    public string $to = '';

    /** Whether the chosen-dates form is open. */
    public bool $choosingDates = false;

    public string $customFrom = '';

    public string $customTo = '';

    public function mount(): void
    {
        $this->applyDefaultLocation();

        if (! $this->isValidRange($this->from, $this->to)) {
            $this->from = '';
            $this->to = '';
        }

        $this->choosingDates = $this->preset() === null;
        $this->customFrom = $this->period()->from;
        $this->customTo = $this->period()->to;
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
        return array_filter(['from' => $this->from, 'to' => $this->to], fn (string $day): bool => $day !== '');
    }

    /**
     * Shows a preset: the last `$days` Business Days up to today.
     */
    public function choosePreset(int $days): void
    {
        if (! array_key_exists($days, self::PRESETS)) {
            return;
        }

        $today = BusinessDay::of(CarbonImmutable::now());
        $this->from = $days === 1 ? '' : BusinessDay::addDays($today, 1 - $days);
        $this->to = $days === 1 ? '' : $today;
        $this->choosingDates = false;
        $this->customFrom = $this->period()->from;
        $this->customTo = $this->period()->to;
        $this->resetValidation();
    }

    public function chooseDates(): void
    {
        $this->choosingDates = true;
    }

    /**
     * Shows the chosen Business Days, both included, up to today.
     */
    public function applyDates(): void
    {
        $today = BusinessDay::of(CarbonImmutable::now());

        $this->validate([
            'customFrom' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'customTo' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today, 'after_or_equal:customFrom'],
        ], [
            'required' => ':Attribute wajib diisi.',
            'date_format' => ':Attribute harus berupa tanggal.',
            'customFrom.before_or_equal' => 'Tanggal awal tidak boleh setelah hari ini.',
            'customTo.before_or_equal' => 'Tanggal akhir tidak boleh setelah hari ini.',
            'customTo.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ], [
            'customFrom' => 'tanggal awal',
            'customTo' => 'tanggal akhir',
        ]);

        $this->from = $this->customFrom;
        $this->to = $this->customTo;
    }

    /**
     * The period shown: the chosen Business Days, or today.
     */
    public function period(): SalesPeriod
    {
        $now = CarbonImmutable::now();

        return $this->from === '' || $this->to === ''
            ? SalesPeriod::today($now)
            : SalesPeriod::between($this->from, $this->to, $now);
    }

    /**
     * The preset the period matches (its number of days), or null for chosen dates.
     */
    public function preset(): ?int
    {
        $period = $this->period();

        if ($period->isToday()) {
            return 1;
        }

        return $period->isLive() && array_key_exists($period->dayCount(), self::PRESETS) ? $period->dayCount() : null;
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

    private function isValidRange(string $from, string $to): bool
    {
        if ($from === '' && $to === '') {
            return true;
        }

        return BusinessDay::isValid($from) && BusinessDay::isValid($to) && $from <= $to;
    }
}
