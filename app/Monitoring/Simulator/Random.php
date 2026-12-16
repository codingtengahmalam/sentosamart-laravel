<?php

namespace App\Monitoring\Simulator;

/**
 * Deterministic pseudo-random numbers (mulberry32) from a 32-bit seed, independent of PHP's
 * global mt_rand state. Seeds come from `Random::seeded("sales|JKT-01|2026-12-15")`, so the
 * same Store and day always give the same numbers. Bit-for-bit the same as sentosamart-next
 * (lib/simulator/random.ts).
 */
final class Random
{
    private const int MASK = 0xFFFFFFFF;

    private int $state;

    public function __construct(int $seed)
    {
        $this->state = $seed & self::MASK;
    }

    /**
     * A generator seeded with the hash of a text.
     */
    public static function seeded(string $text): self
    {
        return new self(self::hash($text));
    }

    /**
     * A 32-bit FNV-1a hash of a text.
     */
    public static function hash(string $text): int
    {
        $hash = 0x811C9DC5;
        $length = strlen($text);

        for ($index = 0; $index < $length; $index++) {
            $hash = self::multiply($hash ^ ord($text[$index]), 0x01000193);
        }

        return $hash;
    }

    /**
     * A number in [0, 1).
     */
    public function next(): float
    {
        $this->state = ($this->state + 0x6D2B79F5) & self::MASK;
        $t = $this->state;
        $t = self::multiply($t ^ ($t >> 15), $t | 1);
        $t ^= ($t + self::multiply($t ^ ($t >> 7), $t | 61)) & self::MASK;

        return ($t ^ ($t >> 14)) / 4294967296;
    }

    /**
     * An integer in [min, max].
     */
    public function int(int $min, int $max): int
    {
        return $min + (int) floor($this->next() * ($max - $min + 1));
    }

    /**
     * True with probability `$probability`.
     */
    public function chance(float $probability): bool
    {
        return $this->next() < $probability;
    }

    /**
     * An index drawn by relative weights.
     *
     * @param  list<int|float>  $weights
     */
    public function weighted(array $weights): int
    {
        $pick = $this->next() * array_sum($weights);

        foreach ($weights as $index => $weight) {
            $pick -= $weight;

            if ($pick < 0) {
                return $index;
            }
        }

        return count($weights) - 1;
    }

    /**
     * A shuffled copy of a list (Fisher–Yates, from the end).
     *
     * @template T
     *
     * @param  list<T>  $items
     * @return list<T>
     */
    public function shuffled(array $items): array
    {
        for ($index = count($items) - 1; $index > 0; $index--) {
            $other = (int) floor($this->next() * ($index + 1));
            [$items[$index], $items[$other]] = [$items[$other], $items[$index]];
        }

        return array_values($items);
    }

    /**
     * `$a × $b` modulo 2³², like JavaScript's Math.imul, without overflowing a 64-bit integer.
     */
    private static function multiply(int $a, int $b): int
    {
        $a &= self::MASK;
        $b &= self::MASK;

        return (($a & 0xFFFF) * $b + (((($a >> 16) * $b) & 0xFFFF) << 16)) & self::MASK;
    }
}
