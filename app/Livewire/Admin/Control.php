<?php

namespace App\Livewire\Admin;

use App\Enums\MonitoringMode;
use App\Livewire\Concerns\PaginatesRows;
use App\Models\CarriedProduct;
use App\Models\Product;
use App\Models\SimulatorScenario;
use App\Models\Store;
use App\Services\Actions\ClearOutOfStock;
use App\Services\Actions\ClearSalesDrop;
use App\Services\Actions\DueReportResult;
use App\Services\Actions\ForceOutOfStock;
use App\Services\Actions\LateCheckResult;
use App\Services\Actions\PullResult;
use App\Services\Actions\ResetSimulatorScenarios;
use App\Services\Actions\SetSalesDrop;
use App\Services\Actions\StartResponding;
use App\Services\Actions\StopResponding;
use App\Services\MonitoringRun;
use App\Services\MonitoringRunner;
use App\Services\Reads\PullBatchProgress;
use App\Services\Reads\PullBatchProgressData;
use App\Services\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Data source (ADR 0005, which calls it Kontrol demo): the Admin runs the sales, stock and Member Pulls, the late-store
 * check and the due Scheduled Reports through MonitoringRunner, the same path as `monitoring:run`, for one Store (run here,
 * shown at once) or every active Store (a job batch whose progress the page polls). In demo
 * mode a Reference Time may be chosen; live mode runs at the current time only. While the
 * simulator is on, the simulator scenarios are set and cleared here too. Every action checks
 * `use-control-page`: the scenario Actions take no actor.
 */
class Control extends Component
{
    use PaginatesRows;

    /** The Actions started from this page, with their Indonesian labels. */
    public const array ACTIONS = [
        'pull-sales' => 'Tarik penjualan',
        'pull-stock' => 'Tarik stok',
        'pull-members' => 'Tarik member',
        'check-late' => 'Cek toko telat',
        'send-due-reports' => 'Kirim laporan terjadwal yang jatuh tempo',
    ];

    /** The Actions that always cover everything and run here, whatever Store is chosen. */
    private const array RUN_FOR_ALL = ['check-late', 'send-due-reports'];

    /** How far the "sales drop" scenario lowers a Store's transactions, in percent. */
    public const array SALES_DROP_PERCENTS = [30, 40, 60, 100];

    private const string INPUT_FORMAT = 'Y-m-d\TH:i';

    /** The Reference Time in WIB (datetime-local); ignored in live mode. */
    public string $referenceTime = '';

    /** One Store's id, or '' for every active Store. */
    public string $storeId = '';

    /** The job batch of the last all-Stores Pull, polled for progress. */
    #[Locked]
    public ?string $batchId = null;

    /**
     * The last run done here (one Store, or the late-store check).
     *
     * @var array{action: string, referenceTime: string, pulls: list<array{store: string, code: string, outcome: string, recordCount: int, note: string|null}>, lateChecks: list<array{store: string, code: string, late: bool, oldestLastSuccessfulPull: string|null, opened: bool}>, reports: list<array{id: int, name: string, from: string, to: string, recipients: int, skipped: bool}>}|null
     */
    #[Locked]
    public ?array $lastRun = null;

    public string $scenarioStoreId = '';

    public string $scenarioProductCode = '';

    public int $salesDropPercent = 40;

    public function mount(): void
    {
        $this->authorize('use-control-page');

        $this->referenceTime = CarbonImmutable::now(BusinessDay::TIMEZONE)->format(self::INPUT_FORMAT);
        $this->scenarioStoreId = (string) ($this->stores->first()->id ?? '');
    }

    #[Computed]
    public function mode(): MonitoringMode
    {
        return MonitoringMode::current();
    }

    #[Computed]
    public function simulatorEnabled(): bool
    {
        return (bool) config('monitoring.simulator.enabled');
    }

    /**
     * @return Collection<int, Store>
     */
    #[Computed]
    public function stores(): Collection
    {
        return Store::query()->active()->orderBy('code')->get(['id', 'code', 'name', 'status']);
    }

    #[Computed]
    public function batchProgress(): ?PullBatchProgressData
    {
        return $this->batchId === null ? null : app(PullBatchProgress::class)->handle($this->batchId);
    }

    /**
     * The products the scenario Store carries, for "produk habis".
     *
     * @return Collection<int, CarriedProduct>
     */
    #[Computed]
    public function scenarioProducts(): Collection
    {
        if ($this->scenarioStoreId === '') {
            return new Collection;
        }

        return CarriedProduct::query()
            ->where('store_id', (int) $this->scenarioStoreId)
            ->join('products', 'products.id', '=', 'carried_products.product_id')
            ->orderBy('products.name')
            ->get(['carried_products.*', 'products.code as product_code', 'products.name as product_name']);
    }

    /**
     * The scenarios set on each Store's simulated Store System, by Store code.
     *
     * @return list<array{store: Store, notResponding: bool, outOfStock: list<array{code: string, name: string}>, salesDrop: array{businessDay: string, percent: int}|null}>
     */
    #[Computed]
    public function activeScenarios(): array
    {
        $stores = Store::query()->orderBy('code')->get(['id', 'code', 'name'])->keyBy('code');
        $productNames = Product::query()->pluck('name', 'code');

        return SimulatorScenario::query()
            ->orderBy('store_code')
            ->get()
            ->filter(fn (SimulatorScenario $scenario): bool => $stores->has($scenario->store_code)
                && ($scenario->not_responding || $scenario->out_of_stock_product_codes !== [] || $scenario->sales_drop_business_day !== null))
            ->map(fn (SimulatorScenario $scenario): array => [
                'store' => $stores[$scenario->store_code],
                'notResponding' => $scenario->not_responding,
                'outOfStock' => array_map(
                    fn (string $code): array => ['code' => $code, 'name' => $productNames[$code] ?? $code],
                    $scenario->out_of_stock_product_codes,
                ),
                'salesDrop' => $scenario->sales_drop_business_day === null ? null : [
                    'businessDay' => $scenario->sales_drop_business_day,
                    'percent' => (int) round((1 - (float) $scenario->sales_drop_multiplier) * 100),
                ],
            ])
            ->values()
            ->all();
    }

    public function useCurrentTime(): void
    {
        $this->authorize('use-control-page');

        $this->referenceTime = CarbonImmutable::now(BusinessDay::TIMEZONE)->format(self::INPUT_FORMAT);
        $this->resetErrorBag('referenceTime');
    }

    /**
     * Runs an Action through MonitoringRunner: a Pull of every active Store as a job batch,
     * anything else here. The late-store check always covers every connected Store.
     */
    public function run(string $action, MonitoringRunner $runner): void
    {
        $this->authorize('use-control-page');

        if (! array_key_exists($action, self::ACTIONS)) {
            abort(404);
        }

        $this->validate(
            ['storeId' => ['nullable', Rule::in($this->stores->pluck('id')->map(fn (int $id): string => (string) $id)->all())]],
            attributes: ['storeId' => 'toko'],
        );

        $runsForAll = in_array($action, self::RUN_FOR_ALL, true);
        $store = $runsForAll || $this->storeId === ''
            ? null
            : $this->stores->firstWhere('id', (int) $this->storeId);

        $run = $runner->run($action, $this->chosenReferenceTime(), $store, queue: $store === null && ! $runsForAll);

        $this->batchId = $run->batch?->id;
        $this->lastRun = $run->batch === null ? $this->summarize($run) : null;
        unset($this->batchProgress, $this->stores);

        Flux::toast(
            variant: $run->failed() ? 'warning' : 'success',
            text: $run->batch !== null
                ? self::ACTIONS[$action].': '.$run->batch->totalJobs.' toko masuk antrean.'
                : self::ACTIONS[$action].' selesai.',
        );
    }

    public function forceOutOfStock(ForceOutOfStock $forceOutOfStock): void
    {
        $this->authorizeScenarios();

        $this->validate([
            'scenarioStoreId' => ['required', Rule::exists('stores', 'id')],
            'scenarioProductCode' => ['required', Rule::in($this->scenarioProducts->pluck('product_code')->all())],
        ], attributes: ['scenarioStoreId' => 'toko', 'scenarioProductCode' => 'produk']);

        $store = Store::query()->findOrFail((int) $this->scenarioStoreId);
        $forceOutOfStock->handle($store, $this->scenarioProductCode);
        unset($this->activeScenarios);

        Flux::toast(variant: 'success', text: "Stok produk dikosongkan di {$store->name}. Tarik stok untuk membuka stockout.");
    }

    public function clearOutOfStock(int $storeId, string $productCode, ClearOutOfStock $clearOutOfStock): void
    {
        $this->authorizeScenarios();

        $clearOutOfStock->handle(Store::query()->findOrFail($storeId), $productCode);
        unset($this->activeScenarios);
    }

    public function setSalesDrop(SetSalesDrop $setSalesDrop): void
    {
        $this->authorizeScenarios();

        $this->validate([
            'scenarioStoreId' => ['required', Rule::exists('stores', 'id')],
            'salesDropPercent' => ['required', Rule::in(self::SALES_DROP_PERCENTS)],
        ], attributes: ['scenarioStoreId' => 'toko', 'salesDropPercent' => 'penurunan']);

        $store = Store::query()->findOrFail((int) $this->scenarioStoreId);
        $businessDay = BusinessDay::of($this->chosenReferenceTime() ?? CarbonImmutable::now(BusinessDay::TIMEZONE));
        $setSalesDrop->handle($store, $businessDay, 1 - $this->salesDropPercent / 100);
        unset($this->activeScenarios);

        Flux::toast(variant: 'success', text: "Penjualan {$store->name} turun {$this->salesDropPercent}% pada hari waktu acuan.");
    }

    public function clearSalesDrop(int $storeId, ClearSalesDrop $clearSalesDrop): void
    {
        $this->authorizeScenarios();

        $clearSalesDrop->handle(Store::query()->findOrFail($storeId));
        unset($this->activeScenarios);
    }

    public function stopResponding(StopResponding $stopResponding): void
    {
        $this->authorizeScenarios();

        $this->validate(['scenarioStoreId' => ['required', Rule::exists('stores', 'id')]], attributes: ['scenarioStoreId' => 'toko']);

        $store = Store::query()->findOrFail((int) $this->scenarioStoreId);
        $stopResponding->handle($store);
        unset($this->activeScenarios);

        Flux::toast(variant: 'success', text: "Sistem toko {$store->name} berhenti merespons.");
    }

    public function startResponding(int $storeId, StartResponding $startResponding): void
    {
        $this->authorizeScenarios();

        $startResponding->handle(Store::query()->findOrFail($storeId));
        unset($this->activeScenarios);
    }

    public function resetScenarios(int $storeId, ResetSimulatorScenarios $resetSimulatorScenarios): void
    {
        $this->authorizeScenarios();

        $store = Store::query()->findOrFail($storeId);
        $resetSimulatorScenarios->handle($store);
        unset($this->activeScenarios);

        Flux::toast(variant: 'success', text: "Semua skenario {$store->name} dihapus.");
    }

    public function updatedScenarioStoreId(): void
    {
        $this->scenarioProductCode = '';
        unset($this->scenarioProducts);
    }

    public function render(): View
    {
        return view('livewire.admin.control')
            ->title('Data source')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Back office', 'href' => route('admin.home')],
                    ['label' => 'Data source'],
                ],
            ]);
    }

    /**
     * The chosen Reference Time in demo mode; null (the current time) in live mode. The runner
     * refuses a chosen one in live mode too.
     */
    private function chosenReferenceTime(): ?CarbonImmutable
    {
        if (! $this->mode->allowsCustomReferenceTime()) {
            return null;
        }

        $this->validate(
            ['referenceTime' => ['required', 'date_format:'.self::INPUT_FORMAT]],
            attributes: ['referenceTime' => 'waktu acuan'],
        );

        return CarbonImmutable::createFromFormat(self::INPUT_FORMAT, $this->referenceTime, BusinessDay::TIMEZONE)->startOfMinute();
    }

    private function authorizeScenarios(): void
    {
        $this->authorize('use-control-page');

        if (! $this->simulatorEnabled) {
            abort(404);
        }
    }

    /**
     * The results of a run done here, as plain rows the page keeps between requests.
     *
     * @return array{action: string, referenceTime: string, pulls: list<array{store: string, code: string, outcome: string, recordCount: int, note: string|null}>, lateChecks: list<array{store: string, code: string, late: bool, oldestLastSuccessfulPull: string|null, opened: bool}>, reports: list<array{id: int, name: string, from: string, to: string, recipients: int, skipped: bool}>}
     */
    private function summarize(MonitoringRun $run): array
    {
        $pulls = [];
        $lateChecks = [];
        $reports = [];

        foreach ($run->results as $result) {
            if ($result instanceof PullResult) {
                $pulls[] = [
                    'store' => $result->store->name,
                    'code' => $result->store->code,
                    'outcome' => $result->outcome->value,
                    'recordCount' => $result->recordCount,
                    'note' => $result->error ?? ($result->becameConnected ? 'Toko kini terhubung, wilayahnya terkunci' : null),
                ];
            } elseif ($result instanceof LateCheckResult) {
                $lateChecks[] = [
                    'store' => $result->store->name,
                    'code' => $result->store->code,
                    'late' => $result->late,
                    'oldestLastSuccessfulPull' => $result->oldestLastSuccessfulPull?->toIso8601String(),
                    'opened' => $result->opened !== null,
                ];
            } elseif ($result instanceof DueReportResult) {
                $reports[] = [
                    'id' => $result->delivery->id,
                    'name' => $result->delivery->report_name,
                    'from' => $result->delivery->period_from,
                    'to' => $result->delivery->period_to,
                    'recipients' => count($result->delivery->recipients),
                    'skipped' => $result->skipped,
                ];
            }
        }

        return [
            'action' => $run->action,
            'referenceTime' => $run->referenceTime->toIso8601String(),
            'pulls' => $pulls,
            'lateChecks' => $lateChecks,
            'reports' => $reports,
        ];
    }
}
