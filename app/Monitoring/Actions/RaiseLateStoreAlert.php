<?php

namespace App\Monitoring\Actions;

use App\Enums\AlertKind;
use App\Enums\PullOutcome;
use App\Models\Alert;
use App\Models\LatePeriod;
use App\Monitoring\Reads\AlertRecipients;
use Carbon\CarbonImmutable;

/**
 * Raises the one Late Store Alert of a Late Period ("Data telat"), to every active BI Lead,
 * showing since when the Store's data is missing, how many Pulls failed since then and the
 * last failure's error.
 */
class RaiseLateStoreAlert
{
    public function __construct(
        private readonly RaiseAlert $raiseAlert,
        private readonly AlertRecipients $alertRecipients,
    ) {}

    public function handle(LatePeriod $period): ?Alert
    {
        $store = $period->store;
        $startedAt = CarbonImmutable::instance($period->started_at);
        $lastSuccessAt = $period->last_success_at === null ? null : CarbonImmutable::instance($period->last_success_at);
        $since = $lastSuccessAt ?? ($store->connected_at === null ? $startedAt : CarbonImmutable::instance($store->connected_at));

        $failures = $store->pulls()
            ->where('outcome', PullOutcome::Failed)
            ->where('reference_time', '>', $since)
            ->where('reference_time', '<=', $startedAt)
            ->orderByDesc('reference_time')
            ->orderByDesc('id');

        return $this->raiseAlert->handle(
            AlertKind::LateStore,
            "late:{$period->id}",
            $store,
            $startedAt,
            $this->alertRecipients->biLeads(),
            [
                'since' => $since->toIso8601String(),
                'lastSuccessAt' => $lastSuccessAt?->toIso8601String(),
                'failedAttempts' => (clone $failures)->count(),
                'cause' => (clone $failures)->value('error'),
            ],
            ['late_period_id' => $period->id],
        );
    }
}
