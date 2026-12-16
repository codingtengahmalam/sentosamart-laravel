<?php

namespace App\Console\Commands;

use App\Enums\MonitoringMode;
use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Models\Store;
use App\Monitoring\Actions\CheckLateStores;
use App\Monitoring\Actions\DispatchPullBatch;
use App\Monitoring\Actions\PullFromStoreSystem;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * A thin caller of the monitoring Actions, for one Store or every active Store, at the current
 * time or, in demo mode only, at a chosen Reference Time (ADR 0005). The scheduler runs it in
 * live mode. Later Actions register in actions().
 */
#[Signature('monitoring:run
    {action : The Action to run: pull-sales, pull-stock, pull-members or check-late}
    {--store= : Run for this Store code only (default: every active Store)}
    {--at= : Reference Time in WIB, e.g. "2026-12-15 10:00" (demo mode only; default: now)}
    {--queue : Dispatch a job batch of Pulls instead of running here (Pulls only)}')]
#[Description('Run a monitoring Action, e.g. a sales Pull, for one Store or every active Store')]
class RunMonitoringAction extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $actions = $this->actions();
        $name = (string) $this->argument('action');

        if (! isset($actions[$name])) {
            $this->components->error("Unknown action [{$name}]. Available: ".implode(', ', array_keys($actions)).'.');

            return self::INVALID;
        }

        $referenceTime = $this->referenceTime();

        if ($referenceTime === null) {
            return self::INVALID;
        }

        $store = null;
        if ($this->option('store') !== null) {
            $store = Store::query()->where('code', $this->option('store'))->first();

            if ($store === null) {
                $this->components->error("Unknown Store [{$this->option('store')}].");

                return self::INVALID;
            }
        }

        return $actions[$name]($referenceTime, $store);
    }

    /**
     * Every Action this command runs, by name. Each receives the Reference Time and the one
     * Store asked for (null for every active Store), and returns the exit code.
     *
     * @return array<string, Closure(CarbonImmutable, ?Store): int>
     */
    protected function actions(): array
    {
        return [
            'pull-sales' => fn (CarbonImmutable $referenceTime, ?Store $store): int => $this->pull(PullKind::Sales, $referenceTime, $store),
            'pull-stock' => fn (CarbonImmutable $referenceTime, ?Store $store): int => $this->pull(PullKind::Stock, $referenceTime, $store),
            'pull-members' => fn (CarbonImmutable $referenceTime, ?Store $store): int => $this->pull(PullKind::Members, $referenceTime, $store),
            'check-late' => fn (CarbonImmutable $referenceTime, ?Store $store): int => $this->checkLate($referenceTime, $store),
        ];
    }

    /**
     * Runs a Pull of a kind per Store here, showing each Store's result, or dispatches it as a
     * job batch with --queue.
     */
    private function pull(PullKind $kind, CarbonImmutable $referenceTime, ?Store $store): int
    {
        if ($this->option('queue')) {
            $batch = app(DispatchPullBatch::class)->handle($kind, $referenceTime, $store);
            $this->components->info("Dispatched {$batch->totalJobs} {$kind->value} Pull job(s) at {$referenceTime->toIso8601String()} (batch {$batch->id}).");

            return self::SUCCESS;
        }

        $stores = $store !== null ? collect([$store]) : Store::query()->active()->orderBy('code')->get();
        $action = PullFromStoreSystem::for($kind);
        $this->components->info("Pulling {$kind->value} at {$referenceTime->toIso8601String()} for {$stores->count()} Store(s).");

        $rows = [];
        $failed = false;
        foreach ($stores as $pulledStore) {
            $result = $action->handle($pulledStore, $referenceTime);
            $failed = $failed || $result->outcome === PullOutcome::Failed;
            $rows[] = [$pulledStore->code, $result->outcome->value, $result->recordCount, $result->error ?? ($result->becameConnected ? 'Now connected' : '')];
        }

        $this->table(['Store', 'Outcome', 'Records', 'Note'], $rows);

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Runs the late-store check here, showing each connected Store checked.
     */
    private function checkLate(CarbonImmutable $referenceTime, ?Store $store): int
    {
        $results = app(CheckLateStores::class)->handle($referenceTime, $store);
        $this->components->info('Checked '.count($results)." connected Store(s) for Late Stores at {$referenceTime->toIso8601String()}.");

        $rows = [];
        foreach ($results as $result) {
            $rows[] = [
                $result->store->code,
                $result->late ? 'late' : 'on time',
                $result->oldestLastSuccessfulPull?->toIso8601String() ?? 'incomplete',
                $result->opened !== null ? 'Late Period opened, Alert raised' : '',
            ];
        }

        $this->table(['Store', 'Status', 'Oldest last successful Pull', 'Note'], $rows);

        return self::SUCCESS;
    }

    /**
     * Now, or the --at Reference Time (WIB) in demo mode. Null after an error.
     */
    private function referenceTime(): ?CarbonImmutable
    {
        $at = $this->option('at');

        if ($at === null) {
            return CarbonImmutable::now(BusinessDay::TIMEZONE);
        }

        if (! MonitoringMode::current()->allowsCustomReferenceTime()) {
            $this->components->error('A custom Reference Time (--at) is only allowed in demo mode; live mode runs at the current time.');

            return null;
        }

        try {
            return CarbonImmutable::parse((string) $at, BusinessDay::TIMEZONE);
        } catch (Throwable) {
            $this->components->error("Invalid Reference Time [{$at}].");

            return null;
        }
    }
}
