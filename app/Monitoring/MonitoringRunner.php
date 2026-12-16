<?php

namespace App\Monitoring;

use App\Enums\MonitoringMode;
use App\Enums\PullKind;
use App\Models\Store;
use App\Monitoring\Actions\CheckLateStores;
use App\Monitoring\Actions\DispatchPullBatch;
use App\Monitoring\Actions\PullFromStoreSystem;
use App\Monitoring\Actions\RunDueScheduledReports;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The one way to start a monitoring Action by name, shared by `monitoring:run` (and so the
 * live scheduler) and Kontrol demo, so both record the same results. A run is for one Store
 * or every active Store, at the current time or, in demo mode only, at a chosen Reference
 * Time (ADR 0005). Pulls may run here or be queued as a job batch. New Actions register in
 * actions().
 */
class MonitoringRunner
{
    public function __construct(
        private readonly DispatchPullBatch $dispatchPullBatch,
        private readonly CheckLateStores $checkLateStores,
        private readonly RunDueScheduledReports $runDueScheduledReports,
    ) {}

    /**
     * The names of every Action this runs, e.g. "pull-sales".
     *
     * @return list<string>
     */
    public function actionNames(): array
    {
        return array_keys($this->actions());
    }

    public function has(string $action): bool
    {
        return array_key_exists($action, $this->actions());
    }

    /**
     * Runs an Action by name.
     *
     * @param  CarbonImmutable|null  $referenceTime  A chosen Reference Time (demo mode only); null for the current time.
     * @param  Store|null  $store  One Store; null for every active Store.
     * @param  bool  $queue  Dispatch a Pull as a job batch instead of running it here (other Actions run here).
     *
     * @throws ValidationException when a Reference Time is chosen in live mode.
     * @throws InvalidArgumentException for an unknown Action.
     */
    public function run(string $action, ?CarbonImmutable $referenceTime = null, ?Store $store = null, bool $queue = false): MonitoringRun
    {
        $actions = $this->actions();

        if (! isset($actions[$action])) {
            throw new InvalidArgumentException("Unknown monitoring Action [{$action}].");
        }

        return $actions[$action]($this->referenceTime($referenceTime), $store, $queue);
    }

    /**
     * Every Action by name. Each receives the Reference Time, the one Store asked for (null for
     * every active Store) and whether to queue it. The due Scheduled Reports always cover every
     * Scheduled Report, and their deliveries are always queued.
     *
     * @return array<string, Closure(CarbonImmutable, ?Store, bool): MonitoringRun>
     */
    protected function actions(): array
    {
        return [
            'pull-sales' => fn (CarbonImmutable $referenceTime, ?Store $store, bool $queue): MonitoringRun => $this->pull('pull-sales', PullKind::Sales, $referenceTime, $store, $queue),
            'pull-stock' => fn (CarbonImmutable $referenceTime, ?Store $store, bool $queue): MonitoringRun => $this->pull('pull-stock', PullKind::Stock, $referenceTime, $store, $queue),
            'pull-members' => fn (CarbonImmutable $referenceTime, ?Store $store, bool $queue): MonitoringRun => $this->pull('pull-members', PullKind::Members, $referenceTime, $store, $queue),
            'check-late' => fn (CarbonImmutable $referenceTime, ?Store $store, bool $queue): MonitoringRun => new MonitoringRun(
                'check-late',
                $referenceTime,
                $this->checkLateStores->handle($referenceTime, $store),
            ),
            'send-due-reports' => fn (CarbonImmutable $referenceTime, ?Store $store, bool $queue): MonitoringRun => new MonitoringRun(
                'send-due-reports',
                $referenceTime,
                $this->runDueScheduledReports->handle($referenceTime),
            ),
        ];
    }

    private function pull(string $action, PullKind $kind, CarbonImmutable $referenceTime, ?Store $store, bool $queue): MonitoringRun
    {
        if ($queue) {
            return new MonitoringRun($action, $referenceTime, batch: $this->dispatchPullBatch->handle($kind, $referenceTime, $store));
        }

        $stores = $store !== null ? collect([$store]) : Store::query()->active()->orderBy('code')->get();
        $pull = PullFromStoreSystem::for($kind);

        return new MonitoringRun(
            $action,
            $referenceTime,
            $stores->map(fn (Store $pulled) => $pull->handle($pulled, $referenceTime))->values()->all(),
        );
    }

    /**
     * Now, or the chosen Reference Time in demo mode.
     *
     * @throws ValidationException
     */
    private function referenceTime(?CarbonImmutable $requested): CarbonImmutable
    {
        if ($requested === null) {
            return CarbonImmutable::now(BusinessDay::TIMEZONE);
        }

        if (! MonitoringMode::current()->allowsCustomReferenceTime()) {
            throw ValidationException::withMessages([
                'referenceTime' => 'Waktu acuan hanya bisa dipilih di mode demo. Mode live selalu memakai waktu sekarang.',
            ]);
        }

        return $requested->setTimezone(BusinessDay::TIMEZONE);
    }
}
