<?php

namespace App\Support;

/**
 * Scaling for the server-rendered Nabita CSS charts (issue #10).
 *
 * Every method is pure and never divides by zero: an empty or all-zero series scales to 0.
 */
final class Chart
{
    /**
     * Upper bound of a value axis: the maximum rounded up on its leading digit (431 → 500, 87 → 90).
     */
    public static function niceMax(int|float $max): float
    {
        if ($max <= 0) {
            return 0.0;
        }

        $magnitude = 10 ** floor(log10($max));

        return round(ceil(round($max / $magnitude, 9)) * $magnitude, 9);
    }

    /**
     * Gridline values from 0 up to the axis maximum, on a 1–2–5 step that gives three to five lines.
     *
     * @return list<float>
     */
    public static function ticks(int|float $axisMax): array
    {
        if ($axisMax <= 0) {
            return [0.0];
        }

        $target = $axisMax / 2;
        $base = 10 ** floor(log10($target));
        $step = $base;

        foreach ([5, 2, 1] as $multiple) {
            if ($multiple * $base <= $target) {
                $step = $multiple * $base;

                break;
            }
        }

        $ticks = [];

        for ($tick = 0.0; $tick <= $axisMax + $step / 1_000; $tick += $step) {
            $ticks[] = round($tick, 9);
        }

        return $ticks;
    }

    /**
     * A value as a percentage of the maximum, clamped to 0–100 and rounded to one decimal; 0 when the maximum is 0.
     */
    public static function percent(int|float|null $value, int|float $max): float
    {
        if ($value === null || $max <= 0) {
            return 0.0;
        }

        return round(min(100, max(0, $value / $max * 100)), 1);
    }

    /**
     * The largest value in one or more series, ignoring nulls; 0 when there are none.
     *
     * @param  iterable<int|float|null>  ...$series
     */
    public static function max(iterable ...$series): float
    {
        $max = 0.0;

        foreach ($series as $values) {
            foreach ($values as $value) {
                if ($value !== null && $value > $max) {
                    $max = (float) $value;
                }
            }
        }

        return $max;
    }
}
