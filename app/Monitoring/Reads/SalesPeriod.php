<?php

namespace App\Monitoring\Reads;

use App\Enums\SalesBaseline;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;

/**
 * The Business Days a sales read covers, seen at a Reference Time. A period that reaches the
 * Reference Time's Business Day ("today") is live: it ends at the Reference Time and leaves
 * Deactivated Stores out, unless it is a Report's. A period that ended before today covers
 * whole days and keeps the Deactivated Stores that sold in it (their history stays).
 */
final readonly class SalesPeriod
{
    /** The Reference Time's Business Day (Y-m-d). */
    public string $today;

    private function __construct(
        public string $from,
        public string $to,
        public CarbonImmutable $referenceTime,
        private bool $keepsDeactivatedStores = false,
    ) {
        $this->today = BusinessDay::of($referenceTime);
    }

    /**
     * Today, from 00:00 WIB up to the Reference Time.
     */
    public static function today(CarbonImmutable $referenceTime): self
    {
        $today = BusinessDay::of($referenceTime);

        return new self($today, $today, $referenceTime);
    }

    /**
     * The Business Days from one to another, both included, in either order. Days after today
     * hold no sales yet, so the period stops at today.
     */
    public static function between(string $from, string $to, CarbonImmutable $referenceTime): self
    {
        $today = BusinessDay::of($referenceTime);
        [$first, $last] = $from <= $to ? [$from, $to] : [$to, $from];

        return new self(min($first, $today), min($last, $today), $referenceTime);
    }

    /**
     * A Report's range (Business Days from..to, both included, in order, already validated):
     * like between(), but it keeps the Deactivated Stores that sold in it or its previous
     * period even when it reaches today, so their history stays in Reports.
     */
    public static function forReport(string $from, string $to, CarbonImmutable $referenceTime): self
    {
        return new self($from, $to, $referenceTime, keepsDeactivatedStores: true);
    }

    /**
     * Whether the period is today alone.
     */
    public function isToday(): bool
    {
        return $this->from === $this->today && $this->to === $this->today;
    }

    /**
     * Whether the period reaches today, so it ends at the Reference Time.
     */
    public function isLive(): bool
    {
        return $this->to === $this->today;
    }

    /**
     * Whether reads of the period leave Deactivated Stores out: a live period does, unless it
     * is a Report's.
     */
    public function leavesOutDeactivatedStores(): bool
    {
        return $this->isLive() && ! $this->keepsDeactivatedStores;
    }

    /**
     * The instant the period's sale lines end at (included): the Reference Time for a live
     * period, null for whole days.
     */
    public function upTo(): ?CarbonImmutable
    {
        return $this->isLive() ? $this->referenceTime : null;
    }

    public function dayCount(): int
    {
        return BusinessDay::daysBetween($this->from, $this->to) + 1;
    }

    /**
     * What the period's figures are compared with.
     */
    public function baseline(): SalesBaseline
    {
        return $this->isToday() ? SalesBaseline::WeekdayAverage : SalesBaseline::PreviousPeriod;
    }

    /**
     * The period of the same length just before this one. When this one is live, its last day
     * ends at the same time of day as the Reference Time, so both cover the same length.
     *
     * @return array{from: string, to: string, upTo: CarbonImmutable|null}
     */
    public function previous(): array
    {
        $to = BusinessDay::addDays($this->to, -$this->dayCount());

        return [
            'from' => BusinessDay::addDays($this->from, -$this->dayCount()),
            'to' => $to,
            'upTo' => $this->isLive()
                ? BusinessDay::start($to)->addSeconds(BusinessDay::secondsIntoDay($this->referenceTime))
                : null,
        ];
    }
}
