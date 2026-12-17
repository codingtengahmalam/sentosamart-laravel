<?php

namespace App\Monitoring\Actions;

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Models\Pull;
use App\Models\Store;
use Carbon\CarbonImmutable;

/**
 * What one Pull of one Store did: its outcome, the records received, the error of a failed
 * Pull or the reason a Pull was skipped, and the recorded Pull (none when skipped or locked).
 */
final readonly class PullResult
{
    /**
     * @param  int  $recordCount  Records received from the Store System.
     * @param  bool  $firstPull  The Store had no successful Pull of this kind before.
     * @param  bool  $becameConnected  This Pull turned a Not Connected Store into a connected one.
     */
    public function __construct(
        public Store $store,
        public PullKind $kind,
        public CarbonImmutable $referenceTime,
        public PullOutcome $outcome,
        public int $recordCount = 0,
        public ?string $error = null,
        public bool $firstPull = false,
        public bool $becameConnected = false,
        public ?Pull $pull = null,
    ) {}
}
