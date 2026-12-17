<?php

namespace App\Enums;

/**
 * How a Pull of one Store ended. Only Success and Failed are recorded as Pulls: a Skipped
 * Pull (a Deactivated Store) and a Locked one (another Pull of the same Store and kind is
 * running) never read the Store System.
 */
enum PullOutcome: string
{
    case Success = 'success';
    case Failed = 'failed';
    case Skipped = 'skipped';
    case Locked = 'locked';
}
