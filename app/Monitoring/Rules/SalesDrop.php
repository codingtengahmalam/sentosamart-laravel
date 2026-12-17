<?php

namespace App\Monitoring\Rules;

/**
 * When a Store has a Sales Drop (glossary): its Net Sales so far today are at least 20% below
 * the average up to the same time of day on its weekday baseline.
 * - Evaluated only from 10:00 WIB.
 * - The baseline is the 4 most recent same weekdays, looking back at most 8 weeks, for which
 *   we hold the Store's sales (on or after its first sale line's Business Day) and that no
 *   Late Period overlapped. With fewer than 4 there is no evaluation.
 * - The comparison is exact in whole Rupiah: today × 100 × days ≤ baseline total × 80.
 *
 * Ported from sentosamart-next (lib/monitoring/sales-drop.ts, lib/monitoring/sales.ts).
 */
final class SalesDrop
{
    /** Sales Drop is evaluated from this WIB time of day (10:00). */
    public const int FROM_SECONDS_INTO_DAY = 10 * 3600;

    /** Net Sales at least this many percent below the baseline average is a Sales Drop. */
    public const int THRESHOLD_PERCENT = 20;

    /** The baseline averages this many same weekdays… */
    public const int BASELINE_DAYS = 4;

    /** …among the same weekdays of this many weeks before today. */
    public const int BASELINE_WEEKS = 8;

    /**
     * Whether the time of day is late enough to evaluate.
     */
    public static function isEvaluatedAt(int $secondsIntoDay): bool
    {
        return $secondsIntoDay >= self::FROM_SECONDS_INTO_DAY;
    }

    /**
     * The same weekdays a baseline may use, most recent first: 1 to 8 weeks before today.
     *
     * @return list<string>
     */
    public static function candidateDays(string $today): array
    {
        return array_map(
            fn (int $week): string => BusinessDay::addDays($today, -7 * $week),
            range(1, self::BASELINE_WEEKS),
        );
    }

    /**
     * The baseline days of a Store for today: the 4 most recent candidate days on or after its
     * first sales day and without a Late Period. Null with fewer than 4.
     *
     * @param  string|null  $firstSalesDay  The Business Day of the Store's first sale line; null when it has none.
     * @param  list<string>  $lateDays  Business Days a Late Period overlapped.
     * @return list<string>|null
     */
    public static function baselineDays(string $today, ?string $firstSalesDay, array $lateDays): ?array
    {
        if ($firstSalesDay === null) {
            return null;
        }

        $days = array_values(array_filter(
            self::candidateDays($today),
            fn (string $day): bool => $day >= $firstSalesDay && ! in_array($day, $lateDays, true),
        ));

        return count($days) >= self::BASELINE_DAYS ? array_slice($days, 0, self::BASELINE_DAYS) : null;
    }

    /**
     * Whether today's Net Sales are at least 20% below the average of the baseline days:
     * today ≤ (100% − 20%) × total ÷ days, compared in whole Rupiah without division. Baseline
     * days that sold nothing (or less than they returned) can't show a drop.
     */
    public static function isDrop(int $todayNetSales, int $baselineTotal, int $baselineDayCount): bool
    {
        return $baselineTotal > 0
            && $todayNetSales * 100 * $baselineDayCount <= $baselineTotal * (100 - self::THRESHOLD_PERCENT);
    }
}
