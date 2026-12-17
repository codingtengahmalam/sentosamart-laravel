<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Monitoring\Actions\DueReportResult;
use App\Monitoring\Actions\LateCheckResult;
use App\Monitoring\Actions\PullResult;
use App\Monitoring\MonitoringRun;
use App\Monitoring\MonitoringRunner;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * A thin caller of MonitoringRunner, the same path Kontrol demo takes: an Action for one Store
 * or every active Store, at the current time or, in demo mode only, at a chosen Reference
 * Time (ADR 0005). The scheduler runs it in live mode. New Actions register in
 * MonitoringRunner::actions().
 */
#[Signature('monitoring:run
    {action : The Action to run, e.g. pull-sales, pull-stock, pull-members, check-late or send-due-reports}
    {--store= : Run for this Store code only (default: every active Store)}
    {--at= : Reference Time in WIB, e.g. "2026-12-15 10:00" (demo mode only; default: now)}
    {--queue : Dispatch a job batch of Pulls instead of running here (Pulls only)}')]
#[Description('Run a monitoring Action, e.g. a sales Pull, for one Store or every active Store')]
class RunMonitoringAction extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(MonitoringRunner $runner): int
    {
        $name = (string) $this->argument('action');

        if (! $runner->has($name)) {
            $this->components->error("Unknown action [{$name}]. Available: ".implode(', ', $runner->actionNames()).'.');

            return self::INVALID;
        }

        $at = $this->option('at');
        $referenceTime = null;

        if ($at !== null) {
            try {
                $referenceTime = CarbonImmutable::parse((string) $at, BusinessDay::TIMEZONE);
            } catch (Throwable) {
                $this->components->error("Invalid Reference Time [{$at}].");

                return self::INVALID;
            }
        }

        $store = null;
        if ($this->option('store') !== null) {
            $store = Store::query()->where('code', $this->option('store'))->first();

            if ($store === null) {
                $this->components->error("Unknown Store [{$this->option('store')}].");

                return self::INVALID;
            }
        }

        try {
            $run = $runner->run($name, $referenceTime, $store, (bool) $this->option('queue'));
        } catch (ValidationException) {
            $this->components->error('A custom Reference Time (--at) is only allowed in demo mode; live mode runs at the current time.');

            return self::INVALID;
        }

        $this->show($run);

        return $run->failed() ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Shows the dispatched batch, or each Store's result. A new Action with its own results
     * adds its table here.
     */
    private function show(MonitoringRun $run): void
    {
        $at = $run->referenceTime->toIso8601String();

        if ($run->batch !== null) {
            $this->components->info("Dispatched {$run->batch->totalJobs} {$run->action} job(s) at {$at} (batch {$run->batch->id}).");

            return;
        }

        if ($run->action === 'check-late') {
            $this->components->info('Checked '.count($run->results)." connected Store(s) for Late Stores at {$at}.");
            $this->table(['Store', 'Status', 'Oldest last successful Pull', 'Note'], array_map(fn (LateCheckResult $result): array => [
                $result->store->code,
                $result->late ? 'late' : 'on time',
                $result->oldestLastSuccessfulPull?->toIso8601String() ?? 'incomplete',
                $result->opened !== null ? 'Late Period opened, Alert raised' : '',
            ], $run->results));

            return;
        }

        if ($run->action === 'send-due-reports') {
            $this->components->info('Ran '.count($run->results)." due Scheduled Report(s) at {$at}.");
            $this->table(['Scheduled Report', 'Period', 'Recipients', 'Note'], array_map(fn (DueReportResult $result): array => [
                $result->delivery->report_name,
                $result->delivery->period_from.' to '.$result->delivery->period_to,
                count($result->delivery->recipients),
                $result->skipped ? 'Already delivered for this period, skipped' : 'Report Delivery queued',
            ], $run->results));

            return;
        }

        $this->components->info("Ran {$run->action} at {$at} for ".count($run->results).' Store(s).');
        $this->table(['Store', 'Outcome', 'Records', 'Note'], array_map(fn (PullResult $result): array => [
            $result->store->code,
            $result->outcome->value,
            $result->recordCount,
            $result->error ?? ($result->becameConnected ? 'Now connected' : ''),
        ], $run->results));
    }
}
