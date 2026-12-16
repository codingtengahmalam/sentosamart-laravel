<?php

namespace App\Monitoring\Rules;

use App\Enums\ReportFrequency;
use Carbon\CarbonImmutable;

/**
 * When a Scheduled Report is due and which period it covers, by Business Day (the run is at
 * 07:00 WIB): daily Reports are due every day and cover yesterday; weekly Reports are due on
 * Mondays and cover the previous Monday to Sunday; monthly Reports are due on the 1st and
 * cover the previous calendar month.
 */
final class ReportSchedule
{
    /** The WIB time of day the scheduler runs the due Scheduled Reports. */
    public const string RUN_TIME = '07:00';

    /**
     * The period a Report of this frequency covers when run on a Business Day, or null when it
     * is not due that day.
     *
     * @return array{from: string, to: string}|null Business Days (Y-m-d), both included.
     */
    public static function duePeriod(ReportFrequency $frequency, string $day): ?array
    {
        $yesterday = BusinessDay::addDays($day, -1);

        return match ($frequency) {
            ReportFrequency::Daily => ['from' => $yesterday, 'to' => $yesterday],
            ReportFrequency::Weekly => BusinessDay::weekday($day) === 1
                ? ['from' => BusinessDay::addDays($day, -7), 'to' => $yesterday]
                : null,
            ReportFrequency::Monthly => str_ends_with($day, '-01')
                ? ['from' => substr($yesterday, 0, 8).'01', 'to' => $yesterday]
                : null,
        };
    }

    /**
     * The first Business Day from `$day` on that a Report of this frequency is due.
     */
    public static function nextDueDay(ReportFrequency $frequency, string $day): string
    {
        while (self::duePeriod($frequency, $day) === null) {
            $day = BusinessDay::addDays($day, 1);
        }

        return $day;
    }

    /**
     * The Business Day of the next scheduled run that sends a Report of this frequency, from an
     * instant on: today when its 07:00 WIB run is still to come and it is due today.
     */
    public static function nextRunDay(ReportFrequency $frequency, CarbonImmutable $at): string
    {
        $today = BusinessDay::of($at);
        $runTime = BusinessDay::start($today)->setTimeFromTimeString(self::RUN_TIME);
        $from = $at->lessThan($runTime) ? $today : BusinessDay::addDays($today, 1);

        return self::nextDueDay($frequency, $from);
    }
}
