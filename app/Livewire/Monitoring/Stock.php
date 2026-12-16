<?php

namespace App\Livewire\Monitoring;

use App\Enums\StoreStatus;
use App\Livewire\Concerns\FiltersByLocation;
use App\Models\Store;
use App\Monitoring\Reads\ExpiringBatchRow;
use App\Monitoring\Reads\ExpiringSoon;
use App\Monitoring\Reads\LateStores;
use App\Monitoring\Reads\StockLevels;
use App\Monitoring\Reads\StockoutsPerMonth;
use App\Monitoring\Reads\StockoutsPerMonthData;
use App\Monitoring\Reads\StoreStockLevels;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\Rules\LateStore;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Stok (design screen 02): the KPI tiles, then three tabs: stock levels per Store with each
 * Store's last stock Pull (StockLevels), the Expiring Soon Batches (ExpiringSoon) and the
 * Stockouts per Region or per Store per month (StockoutsPerMonth). The tab, the location and
 * the months live in the URL with the export filter names (`region`, `store`, `from_month`,
 * `to_month`, `per`). Every figure comes from the #20 stock reads; this page only counts and
 * formats their rows.
 */
class Stock extends Component
{
    use FiltersByLocation;

    /** The tabs, by their name in the URL. */
    public const array TABS = [
        'level' => 'Level stok',
        'kedaluwarsa' => 'Kedaluwarsa dalam 7 hari',
        'per-bulan' => 'Kejadian stockout per bulan',
    ];

    /** The rows of the Stockouts per month table, by their `per` filter value. */
    public const array PER = ['wilayah' => 'Per wilayah', 'toko' => 'Per toko'];

    /** Months shown by default in the Stockouts per month tab, the current one included. */
    private const int DEFAULT_MONTHS = 4;

    /** Months offered in the month filters, the current one included. */
    private const int SELECTABLE_MONTHS = 24;

    #[Url(history: true, except: 'level')]
    public string $tab = 'level';

    /** The first month of the Stockouts per month tab (Y-m), or '' for the default. */
    #[Url(as: 'from_month', history: true, except: '')]
    public string $fromMonth = '';

    /** The last month of the Stockouts per month tab (Y-m), or '' for the current one. */
    #[Url(as: 'to_month', history: true, except: '')]
    public string $toMonth = '';

    #[Url(history: true, except: 'wilayah')]
    public string $per = 'wilayah';

    public function mount(): void
    {
        $this->applyDefaultLocation();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'level';
        }

        if (! array_key_exists($this->per, self::PER)) {
            $this->per = 'wilayah';
        }

        $months = array_keys($this->selectableMonths());

        if (! in_array($this->fromMonth, ['', ...$months], true) || ! in_array($this->toMonth, ['', ...$months], true)) {
            $this->fromMonth = '';
            $this->toMonth = '';
        }

        [$from, $to] = $this->monthRange();

        if ($from > $to) {
            $this->fromMonth = '';
            $this->toMonth = '';
        }
    }

    protected function pageRoute(): string
    {
        return 'stock.index';
    }

    /**
     * @return array<string, string>
     */
    protected function otherFilters(): array
    {
        return array_filter([
            'tab' => $this->tab === 'level' ? '' : $this->tab,
            'from_month' => $this->fromMonth,
            'to_month' => $this->toMonth,
            'per' => $this->per === 'wilayah' ? '' : $this->per,
        ], fn (string $value): bool => $value !== '');
    }

    /**
     * A new Region shows all its Stores.
     */
    public function updatedRegion(): void
    {
        $this->store = null;
    }

    /**
     * A chosen Store brings its Region; "every Store" keeps the Region.
     */
    public function updatedStore(): void
    {
        $store = $this->selectedStore;

        if ($store === null) {
            $this->store = null;

            return;
        }

        $this->region = (string) $store->region_id;
    }

    /**
     * The month range stays in order: a first month after the last moves the last.
     */
    public function updatedFromMonth(): void
    {
        [$from, $to] = $this->monthRange();

        if ($from > $to) {
            $this->toMonth = $from;
        }
    }

    /**
     * The month range stays in order: a last month before the first moves the first.
     */
    public function updatedToMonth(): void
    {
        [$from, $to] = $this->monthRange();

        if ($from > $to) {
            $this->fromMonth = $to;
        }
    }

    public function updatedTab(): void
    {
        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'level';
        }
    }

    public function updatedPer(): void
    {
        if (! array_key_exists($this->per, self::PER)) {
            $this->per = 'wilayah';
        }
    }

    /**
     * The months of the Stockouts per month tab (Y-m), the default being the last
     * DEFAULT_MONTHS up to the current one.
     *
     * @return array{0: string, 1: string}
     */
    public function monthRange(): array
    {
        $current = substr(BusinessDay::of(CarbonImmutable::now()), 0, 7);
        $to = $this->toMonth === '' ? $current : $this->toMonth;
        $from = $this->fromMonth === '' ? self::addMonths($to, 1 - self::DEFAULT_MONTHS) : $this->fromMonth;

        return [$from, $to];
    }

    /**
     * The months the filters offer, newest first, with their labels ("Des 2026").
     *
     * @return array<string, string>
     */
    public function selectableMonths(): array
    {
        $current = substr(BusinessDay::of(CarbonImmutable::now()), 0, 7);

        return collect(range(0, self::SELECTABLE_MONTHS - 1))
            ->map(fn (int $monthsAgo): string => self::addMonths($current, -$monthsAgo))
            ->mapWithKeys(fn (string $month): array => [$month => self::monthLabel($month)])
            ->all();
    }

    /**
     * "Des 2026" for 2026-12.
     */
    public static function monthLabel(string $month): string
    {
        return Format::month(BusinessDay::start("{$month}-01"));
    }

    /**
     * The Stores the Store filter offers: the active ones, of the chosen Region if any.
     *
     * @return Collection<int, Store>
     */
    public function filterStores(): Collection
    {
        return $this->stores
            ->filter(fn (Store $store): bool => $store->status !== StoreStatus::Deactivated)
            ->when($this->regionId() !== null, fn (Collection $stores) => $stores->where('region_id', $this->regionId()))
            ->values()
            ->toBase();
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

        return view('livewire.monitoring.stock', [
            'referenceTime' => $referenceTime,
            'today' => BusinessDay::of($referenceTime),
            'figures' => $figures,
        ])
            ->title('Stok')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Monitoring'],
                    ['label' => 'Stok'],
                ],
            ]);
    }

    /**
     * The reads behind the page at the Reference Time, and the KPI tiles counted from their rows.
     *
     * @return array{
     *     levels: list<StoreStockLevels>,
     *     expiring: list<ExpiringBatchRow>,
     *     recentStockouts: StockoutsPerMonthData,
     *     perMonth: StockoutsPerMonthData|null,
     *     lateStoreIds: list<int>,
     *     overview: array{
     *         storeCount: int,
     *         currentStoreCount: int,
     *         neverPulledStoreCount: int,
     *         oldestNotCurrentPullAt: CarbonImmutable|null,
     *         latestPullAt: CarbonImmutable|null,
     *         outOfStockProducts: int,
     *         outOfStockStores: int,
     *         expiringBatches: int,
     *         expiringUnits: int,
     *         expiringStores: int,
     *     },
     * }
     */
    private function figures(CarbonImmutable $referenceTime): array
    {
        $today = BusinessDay::of($referenceTime);
        $currentMonth = substr($today, 0, 7);
        [$fromMonth, $toMonth] = $this->monthRange();

        $levels = app(StockLevels::class)->handle($this->regionId(), $this->storeId());
        $expiring = app(ExpiringSoon::class)->handle($today, $this->regionId(), $this->storeId());
        $recentStockouts = app(StockoutsPerMonth::class)->handle(self::addMonths($currentMonth, -1), $currentMonth, $this->regionId(), $this->storeId());
        $perMonth = $this->tab === 'per-bulan'
            ? app(StockoutsPerMonth::class)->handle($fromMonth, $toMonth, $this->regionId(), $this->storeId())
            : null;

        $pulls = collect($levels)->map(fn (StoreStockLevels $store): ?CarbonImmutable => $store->lastStockPullAt)->filter();
        $notCurrent = $pulls->filter(fn (CarbonImmutable $at): bool => $at->addSeconds(LateStore::LATE_AFTER_SECONDS)->lessThan($referenceTime));
        $outOfStock = collect($levels)->flatMap(fn (StoreStockLevels $store): array => $store->rows)->where('outOfStock', true);

        return [
            'levels' => $levels,
            'expiring' => $expiring,
            'recentStockouts' => $recentStockouts,
            'perMonth' => $perMonth,
            'lateStoreIds' => app(LateStores::class)->currentIds($referenceTime),
            'overview' => [
                'storeCount' => count($levels),
                'currentStoreCount' => $pulls->count() - $notCurrent->count(),
                'neverPulledStoreCount' => count($levels) - $pulls->count(),
                'oldestNotCurrentPullAt' => $notCurrent->min(),
                'latestPullAt' => $pulls->max(),
                'outOfStockProducts' => $outOfStock->count(),
                'outOfStockStores' => $outOfStock->pluck('storeId')->unique()->count(),
                'expiringBatches' => count($expiring),
                'expiringUnits' => collect($expiring)->sum('quantity'),
                'expiringStores' => collect($expiring)->pluck('storeId')->unique()->count(),
            ],
        ];
    }

    /**
     * A month (Y-m) some months later, or earlier when negative.
     */
    private static function addMonths(string $month, int $months): string
    {
        return substr(BusinessDay::addMonths("{$month}-01", $months), 0, 7);
    }
}
