<?php

namespace App\Monitoring\Rules;

use App\Enums\PullKind;
use App\Enums\StoreStatus;
use App\Models\Store;
use Carbon\CarbonImmutable;

/**
 * When a Store is a Late Store (glossary): a connected Store whose oldest last successful
 * Pull across sales, stock and Members is more than 2 hours before the Reference Time.
 * - Not Connected and Deactivated Stores are never Late.
 * - A kind never pulled successfully counts from the moment the Store connected (its first
 *   successful Pull of any kind), so a newly connected Store has 2 hours to complete its
 *   other Pulls.
 * - A quiet Store is not Late: a successful Pull with no records still counts.
 *
 * Ported from sentosamart-next (lib/monitoring/late.ts).
 */
final class LateStore
{
    /** A Store is Late when its oldest last successful Pull is more than this before the Reference Time. */
    public const int LATE_AFTER_SECONDS = 2 * 3600;

    /**
     * Whether the Store is Late at the Reference Time, from its last successful Pulls as loaded.
     */
    public static function isLateAt(Store $store, CarbonImmutable $referenceTime): bool
    {
        if ($store->status !== StoreStatus::Connected) {
            return false;
        }

        $oldest = self::oldestCountedPull($store);

        return $oldest === null
            || $oldest->addSeconds(self::LATE_AFTER_SECONDS)->lessThan($referenceTime);
    }

    /**
     * The oldest last successful Pull across kinds, or null when a kind was never pulled.
     */
    public static function oldestLastSuccessfulPull(Store $store): ?CarbonImmutable
    {
        $oldest = null;

        foreach (PullKind::cases() as $kind) {
            $at = $store->lastSuccessfulPullAt($kind);

            if ($at === null) {
                return null;
            }

            $oldest = $oldest === null || $at->lessThan($oldest) ? $at : $oldest;
        }

        return $oldest;
    }

    /**
     * The oldest last successful Pull across kinds, a kind never pulled counting from the
     * moment the Store connected; null when the Store never connected.
     */
    private static function oldestCountedPull(Store $store): ?CarbonImmutable
    {
        $connectedAt = $store->connected_at === null ? null : CarbonImmutable::instance($store->connected_at);
        $oldest = null;

        foreach (PullKind::cases() as $kind) {
            $at = $store->lastSuccessfulPullAt($kind) ?? $connectedAt;

            if ($at === null) {
                return null;
            }

            $oldest = $oldest === null || $at->lessThan($oldest) ? $at : $oldest;
        }

        return $oldest;
    }
}
