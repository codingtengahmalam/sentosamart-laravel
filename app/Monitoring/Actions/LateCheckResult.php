<?php

namespace App\Monitoring\Actions;

use App\Models\LatePeriod;
use App\Models\Store;
use Carbon\CarbonImmutable;

/**
 * What the late-store check found for one connected Store: whether it is Late, the Late
 * Period this check opened (with its Alert), and its oldest last successful Pull.
 */
final readonly class LateCheckResult
{
    /**
     * @param  LatePeriod|null  $opened  The Late Period this check opened; null when none was opened (not Late, or already Late).
     * @param  CarbonImmutable|null  $oldestLastSuccessfulPull  Null when a kind was never pulled.
     */
    public function __construct(
        public Store $store,
        public bool $late,
        public ?LatePeriod $opened,
        public ?CarbonImmutable $oldestLastSuccessfulPull,
    ) {}
}
