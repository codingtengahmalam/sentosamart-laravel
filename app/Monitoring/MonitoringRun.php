<?php

namespace App\Monitoring;

use App\Enums\PullOutcome;
use App\Monitoring\Actions\DueReportResult;
use App\Monitoring\Actions\LateCheckResult;
use App\Monitoring\Actions\PullResult;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Batch;

/**
 * What one run of a monitoring Action started by MonitoringRunner did: the results of a run
 * done here, one per Store, or the job batch of a queued run (whose Pulls are recorded as the
 * queue worker gets to them).
 */
final readonly class MonitoringRun
{
    /**
     * @param  list<PullResult|LateCheckResult|DueReportResult>  $results  One per Store run here (one per due Scheduled Report for `send-due-reports`); empty for a queued run.
     */
    public function __construct(
        public string $action,
        public CarbonImmutable $referenceTime,
        public array $results = [],
        public ?Batch $batch = null,
    ) {}

    /**
     * Whether a Pull run here failed.
     */
    public function failed(): bool
    {
        foreach ($this->results as $result) {
            if ($result instanceof PullResult && $result->outcome === PullOutcome::Failed) {
                return true;
            }
        }

        return false;
    }
}
