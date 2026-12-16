<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Indonesian number and date formatting for the whole app (Nabita, issue #4).
 *
 * Every method is pure: output depends only on the arguments, never on the app locale or timezone.
 */
final class Format
{
    /**
     * Time zone every time and date is shown in.
     */
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * Unicode minus sign, used instead of a hyphen for negative numbers.
     */
    public const MINUS = '−';

    /**
     * Short-scale units, from largest to smallest.
     *
     * @var array<string, int>
     */
    private const UNITS = [
        'M' => 1_000_000_000,
        'jt' => 1_000_000,
        'rb' => 1_000,
    ];

    /**
     * @var list<string>
     */
    private const MONTHS = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /**
     * @var list<string>
     */
    private const MONTHS_SHORT = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    /**
     * Day names indexed by ISO-8601 day number (1 = Monday).
     *
     * @var array<int, string>
     */
    private const DAYS = [
        1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
        5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
    ];

    /**
     * Full Rupiah amount, rounded to whole rupiah: "Rp21.400.000".
     */
    public static function rupiah(int|float $amount): string
    {
        $rounded = round($amount);

        return self::sign($rounded).'Rp'.self::number(abs($rounded));
    }

    /**
     * Shortened Rupiah amount with three significant digits: "Rp4,82 M", "Rp61,8 jt", "Rp412 rb".
     */
    public static function rupiahShort(int|float $amount): string
    {
        [$sign, $value] = self::abbreviate($amount);

        return $sign.'Rp'.$value;
    }

    /**
     * Shortened count with three significant digits: "59,1 rb".
     */
    public static function compact(int|float $value): string
    {
        [$sign, $formatted] = self::abbreviate($value);

        return $sign.$formatted;
    }

    /**
     * A share or rate with a decimal comma: "41,6%", "−2,0%".
     */
    public static function percent(int|float $value, int $decimals = 1): string
    {
        $rounded = round($value, $decimals);

        return self::sign($rounded).self::number(abs($rounded), $decimals).'%';
    }

    /**
     * A change with its direction arrow and one decimal: "▲ 3,1%", "▼ 24,0%", "▲ 0,9 poin", "0,0%".
     *
     * Pass `$arrow = false` for the bare amount ("3,1%"), e.g. when the direction is spoken separately.
     *
     * @param  'percent'|'points'  $unit
     */
    public static function delta(int|float $value, string $unit = 'percent', bool $arrow = true): string
    {
        $suffix = match ($unit) {
            'percent' => '%',
            'points' => ' poin',
            default => throw new InvalidArgumentException("Unknown delta unit [{$unit}]."),
        };

        $direction = self::deltaDirection($value);
        $formatted = self::number(abs(round($value, 1)), 1).$suffix;

        return $arrow && $direction->arrow() !== null ? $direction->arrow().' '.$formatted : $formatted;
    }

    /**
     * Direction of a change after rounding to one decimal, so "0,0" is always flat.
     */
    public static function deltaDirection(int|float $value): DeltaDirection
    {
        $rounded = round($value, 1);

        return match (true) {
            $rounded > 0 => DeltaDirection::Up,
            $rounded < 0 => DeltaDirection::Down,
            default => DeltaDirection::Flat,
        };
    }

    /**
     * A whole count in full: "12.345".
     */
    public static function integer(int $value): string
    {
        return self::sign($value).self::number(abs($value));
    }

    /**
     * A length of time, to the minute: "2 jam 53 menit", "45 menit"; from a day on, days and
     * hours: "1 hari 2 jam". Under a minute: "kurang dari 1 menit".
     */
    public static function duration(int $seconds): string
    {
        $minutes = intdiv(max(0, $seconds), 60);

        if ($minutes === 0) {
            return 'kurang dari 1 menit';
        }

        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $parts = $days > 0
            ? [[$days, 'hari'], [$hours, 'jam']]
            : [[$hours, 'jam'], [$minutes % 60, 'menit']];

        return collect($parts)
            ->filter(fn (array $part): bool => $part[0] > 0)
            ->map(fn (array $part): string => self::number($part[0]).' '.$part[1])
            ->implode(' ');
    }

    /**
     * A phone number's digits in groups of four: "0857 2210 6684". Fewer than 8 digits stay as given.
     */
    public static function phone(string $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone);

        if (strlen($digits) < 8) {
            return $phone;
        }

        return implode(' ', str_split($digits, 4));
    }

    /**
     * The WIB weekday name: "Sabtu".
     */
    public static function weekday(DateTimeInterface $moment): string
    {
        return self::DAYS[self::inJakarta($moment)->dayOfWeekIso];
    }

    /**
     * Time of day in WIB: "23.45 WIB".
     */
    public static function time(DateTimeInterface $moment): string
    {
        return self::inJakarta($moment)->format('H.i').' WIB';
    }

    /**
     * Date in WIB: "12 Des 2026", or "Sabtu, 12 Desember 2026" when long.
     */
    public static function date(DateTimeInterface $moment, bool $long = false): string
    {
        $local = self::inJakarta($moment);
        $month = $local->month - 1;

        if (! $long) {
            return $local->day.' '.self::MONTHS_SHORT[$month].' '.$local->year;
        }

        return self::DAYS[$local->dayOfWeekIso].', '.$local->day.' '.self::MONTHS[$month].' '.$local->year;
    }

    /**
     * A range of days in WIB, naming a shared month and year once: "1 sampai 12 Desember 2026",
     * "15 September sampai 14 Desember 2026", "20 Des 2026 sampai 5 Jan 2027" (short), or one
     * date when both are the same day.
     */
    public static function dateRange(DateTimeInterface $from, DateTimeInterface $to, bool $long = true): string
    {
        $start = self::inJakarta($from);
        $end = self::inJakarta($to);
        $months = $long ? self::MONTHS : self::MONTHS_SHORT;
        $last = $end->day.' '.$months[$end->month - 1].' '.$end->year;

        return match (true) {
            $start->isSameDay($end) => $last,
            $start->isSameMonth($end) => $start->day.' sampai '.$last,
            $start->year === $end->year => $start->day.' '.$months[$start->month - 1].' sampai '.$last,
            default => $start->day.' '.$months[$start->month - 1].' '.$start->year.' sampai '.$last,
        };
    }

    /**
     * Month and year in WIB: "Des 2026".
     */
    public static function month(DateTimeInterface $moment): string
    {
        $local = self::inJakarta($moment);

        return self::MONTHS_SHORT[$local->month - 1].' '.$local->year;
    }

    /**
     * Split a value into its sign and its abbreviated magnitude.
     *
     * @return array{0: string, 1: string}
     */
    private static function abbreviate(int|float $value): array
    {
        $absolute = abs($value);

        if (round($absolute) < 1_000) {
            $rounded = round($value);

            return [self::sign($rounded), self::number(abs($rounded))];
        }

        $units = array_reverse(self::UNITS, true);
        $formatted = '';

        foreach ($units as $suffix => $size) {
            $scaled = $absolute / $size;
            $decimals = self::significantDecimals($scaled);
            $rounded = round($scaled, $decimals);
            $decimals = self::significantDecimals($rounded);
            $rounded = round($scaled, $decimals);

            $formatted = self::number($rounded, $decimals).' '.$suffix;

            if ($rounded < 1_000) {
                break;
            }
        }

        return [$value < 0 ? self::MINUS : '', $formatted];
    }

    /**
     * Number of decimals that keeps three significant digits (at most two decimals).
     */
    private static function significantDecimals(float $value): int
    {
        return match (true) {
            $value >= 100 => 0,
            $value >= 10 => 1,
            default => 2,
        };
    }

    /**
     * Indonesian number formatting: dot thousands separator and decimal comma.
     */
    private static function number(int|float $value, int $decimals = 0): string
    {
        return number_format($value, $decimals, ',', '.');
    }

    /**
     * Unicode minus for negative values, nothing otherwise.
     */
    private static function sign(int|float $value): string
    {
        return $value < 0 ? self::MINUS : '';
    }

    /**
     * Convert any date to WIB.
     */
    private static function inJakarta(DateTimeInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->setTimezone(self::TIMEZONE);
    }
}
