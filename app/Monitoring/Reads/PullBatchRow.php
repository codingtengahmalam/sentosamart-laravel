<?php

namespace App\Monitoring\Reads;

use App\Enums\PullOutcome;
use App\Models\Store;

/**
 * One Store of a Pull job batch: its outcome so far, from the Pull it recorded (Success or
 * Failed, with the error) or the worker's Skipped or Locked outcome; null while it waits.
 */
final readonly class PullBatchRow
{
    /**
     * @param  PullOutcome|null  $outcome  Null while waiting for the worker. Locked means the job tries again shortly.
     * @param  string|null  $error  The error of a failed Pull, or why it was skipped or locked.
     */
    public function __construct(
        public Store $store,
        public ?PullOutcome $outcome,
        public int $recordCount = 0,
        public ?string $error = null,
    ) {}
}
