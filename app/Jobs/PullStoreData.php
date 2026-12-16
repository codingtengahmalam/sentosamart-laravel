<?php

namespace App\Jobs;

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Models\Store;
use App\Monitoring\Actions\PullFromStoreSystem;
use App\Monitoring\Reads\PullBatchProgress;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * One Pull of one Store and kind at a Reference Time, on the queue. The Pull holds a lock per
 * Store and kind; while another Pull of the same Store and kind holds it, this job goes back
 * on the queue and tries again shortly, instead of running at the same time. In a batch, it
 * tags its recorded Pull with the batch id, and remembers a Skipped or Locked outcome (which
 * records no Pull) for the batch's progress (Reads\PullBatchProgress).
 */
class PullStoreData implements ShouldQueue
{
    use Batchable, Queueable;

    /** Seconds before a job that found the lock taken tries again. */
    public const int RETRY_DELAY = 15;

    /** An unexpected exception fails the job at once; Store System failures are recorded Pulls, not exceptions. */
    public int $maxExceptions = 1;

    public function __construct(
        public Store $store,
        public PullKind $kind,
        public CarbonImmutable $referenceTime,
    ) {}

    public function handle(): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $result = PullFromStoreSystem::for($this->kind)->handle($this->store, $this->referenceTime);

        if ($this->batchId !== null) {
            if ($result->pull !== null) {
                $result->pull->forceFill(['batch_id' => $this->batchId])->save();
            } else {
                PullBatchProgress::rememberUnrecorded($this->batchId, $result);
            }
        }

        if ($result->outcome === PullOutcome::Locked) {
            $this->release(self::RETRY_DELAY);
        }
    }

    /**
     * Keep retrying a locked Pull for at most the lock's lifetime.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addSeconds((int) config('monitoring.pulls.lock_seconds'));
    }
}
