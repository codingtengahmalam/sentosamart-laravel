<?php

namespace App\Enums;

/**
 * How the app runs its Actions (ADR 0005). In live mode the scheduler runs them at the
 * current time and hand-started runs may only use the current time. In demo mode the
 * scheduler is off and a run started by hand may pick any Reference Time.
 */
enum MonitoringMode: string
{
    case Live = 'live';
    case Demo = 'demo';

    /**
     * The mode set by `monitoring.mode`.
     */
    public static function current(): self
    {
        return self::from((string) config('monitoring.mode'));
    }

    /**
     * Whether a run may use a Reference Time other than the current time.
     */
    public function allowsCustomReferenceTime(): bool
    {
        return $this === self::Demo;
    }
}
