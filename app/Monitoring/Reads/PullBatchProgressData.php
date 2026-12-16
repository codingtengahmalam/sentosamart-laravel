<?php

namespace App\Monitoring\Reads;

use App\Enums\PullKind;
use Carbon\CarbonImmutable;

/**
 * The progress of one Pull job batch (one job per Store) and each Store's result so far.
 */
final readonly class PullBatchProgressData
{
    /**
     * @param  int  $processedJobs  Jobs finished, successfully or not.
     * @param  bool  $done  Every job has finished, or the batch was cancelled.
     * @param  bool  $waitingForWorker  Nothing has run yet: no queue worker has picked up a job.
     * @param  list<PullBatchRow>  $rows  One per Store, by code.
     */
    public function __construct(
        public string $id,
        public PullKind $kind,
        public CarbonImmutable $referenceTime,
        public int $totalJobs,
        public int $processedJobs,
        public int $failedJobs,
        public bool $done,
        public bool $waitingForWorker,
        public array $rows,
    ) {}

    /**
     * The share of jobs finished, 0–100.
     */
    public function percent(): int
    {
        return $this->totalJobs === 0 ? 100 : intdiv($this->processedJobs * 100, $this->totalJobs);
    }
}
