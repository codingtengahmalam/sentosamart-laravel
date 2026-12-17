<?php

namespace App\Monitoring\Actions;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Records a user's last visit, so weekly-active BI users can be counted. It writes at most
 * once per 5 minutes per user and never moves the last visit back.
 */
class RecordUserVisit
{
    public const int MINUTES_BETWEEN_RECORDS = 5;

    public function handle(User $user, CarbonImmutable $visitedAt): void
    {
        $lastVisitedAt = $user->last_visited_at;

        if ($lastVisitedAt !== null && $lastVisitedAt->greaterThan($visitedAt->subMinutes(self::MINUTES_BETWEEN_RECORDS))) {
            return;
        }

        User::withoutTimestamps(fn () => $user->forceFill(['last_visited_at' => $visitedAt])->save());
    }
}
