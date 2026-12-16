<?php

namespace App\Monitoring\Rules;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Business Day arithmetic (ADR 0004): a calendar day in WIB, written as `Y-m-d`, for every
 * Store. WIB is UTC+7 all year, so a fixed offset is exact. Derive Business Days and times
 * of day here, never ad hoc.
 */
final class BusinessDay
{
    public const string TIMEZONE = 'Asia/Jakarta';

    private const int OFFSET_SECONDS = 7 * 3600;

    private const int DAY_SECONDS = 86_400;

    /**
     * The Business Day an instant falls in.
     */
    public static function of(DateTimeInterface $instant): string
    {
        return self::ofTimestamp($instant->getTimestamp());
    }

    /**
     * The Business Day a Unix timestamp falls in.
     */
    public static function ofTimestamp(int $timestamp): string
    {
        return gmdate('Y-m-d', $timestamp + self::OFFSET_SECONDS);
    }

    /**
     * The WIB time of day of an instant, in seconds since 00:00 of its Business Day.
     */
    public static function secondsIntoDay(DateTimeInterface $instant): int
    {
        return ($instant->getTimestamp() + self::OFFSET_SECONDS) % self::DAY_SECONDS;
    }

    /**
     * 00:00 WIB of a Business Day.
     */
    public static function start(string $day): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp(self::startTimestamp($day), self::TIMEZONE);
    }

    /**
     * 00:00 WIB of a Business Day, as a Unix timestamp.
     */
    public static function startTimestamp(string $day): int
    {
        return self::dayNumber($day) * self::DAY_SECONDS - self::OFFSET_SECONDS;
    }

    /**
     * The Business Day `$days` after (or before, when negative) another.
     */
    public static function addDays(string $day, int $days): string
    {
        return gmdate('Y-m-d', (self::dayNumber($day) + $days) * self::DAY_SECONDS);
    }

    /**
     * The same Business Day `$months` calendar months later (or earlier, when negative),
     * clamped to that month's last day: 30 November + 3 months is 28 February.
     */
    public static function addMonths(string $day, int $months): string
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $day, 'UTC')->addMonthsNoOverflow($months)->format('Y-m-d');
    }

    /**
     * Whether a string is a Business Day that exists, written `Y-m-d` (not 2026-02-30).
     */
    public static function isValid(string $day): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $day, $parts) !== 1) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    /**
     * Whole days from one Business Day to another: negative when `$to` comes first.
     */
    public static function daysBetween(string $from, string $to): int
    {
        return self::dayNumber($to) - self::dayNumber($from);
    }

    /**
     * The weekday of a Business Day: 0 = Sunday … 6 = Saturday.
     */
    public static function weekday(string $day): int
    {
        return (int) gmdate('w', self::dayNumber($day) * self::DAY_SECONDS);
    }

    /**
     * Every Business Day from `$from` to `$to`, both included.
     *
     * @return list<string>
     */
    public static function between(string $from, string $to): array
    {
        $days = [];

        for ($number = self::dayNumber($from), $last = self::dayNumber($to); $number <= $last; $number++) {
            $days[] = gmdate('Y-m-d', $number * self::DAY_SECONDS);
        }

        return $days;
    }

    /**
     * Days since 1970-01-01 of a Business Day.
     */
    private static function dayNumber(string $day): int
    {
        [$year, $month, $date] = array_map('intval', explode('-', $day));

        return intdiv((int) gmmktime(0, 0, 0, $month, $date, $year), self::DAY_SECONDS);
    }
}
