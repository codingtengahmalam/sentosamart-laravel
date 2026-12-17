<?php

namespace App\Monitoring\Reads;

use App\Enums\SalesBaseline;

/**
 * Sales figures against their baseline ("▲ 3,1% vs rata-rata Sabtu"): only the Stores that
 * have a baseline take part, so a Store without 4 weekdays of history doesn't skew it.
 * Changes are in percent (3.1 = ▲ 3,1%), Member Share in percentage points, as
 * Support\Format::delta() takes them; null without a usable baseline.
 */
final readonly class SalesComparison
{
    /**
     * @param  SalesFigures  $current  The period, of the Stores that have a baseline.
     * @param  SalesFigures  $baseline  The baseline windows added up: `$baselineDayCount` weekdays, or one previous period.
     */
    public function __construct(
        public SalesBaseline $basis,
        public int $baselineDayCount,
        public SalesFigures $current,
        public SalesFigures $baseline,
    ) {}

    /**
     * From a NetSales::totals() record that also has `baseline` and `baseline_day_count`.
     */
    public static function fromRecord(object $record): self
    {
        return new self(
            SalesBaseline::from($record->baseline),
            (int) $record->baseline_day_count,
            SalesFigures::fromRecord($record, 'comparable_'),
            SalesFigures::fromRecord($record, 'baseline_'),
        );
    }

    /**
     * Comparisons of several Stores or Regions with the same baseline, added up.
     *
     * @param  list<self>  $comparisons
     */
    public static function sum(array $comparisons): ?self
    {
        if ($comparisons === []) {
            return null;
        }

        return array_reduce(
            array_slice($comparisons, 1),
            fn (self $total, self $comparison): self => new self(
                $total->basis,
                $total->baselineDayCount,
                $total->current->plus($comparison->current),
                $total->baseline->plus($comparison->baseline),
            ),
            $comparisons[0],
        );
    }

    /**
     * Net Sales of one average baseline day (or the previous period), in whole Rupiah: the
     * marker on bar lists.
     */
    public function baselineNetSales(): int
    {
        return (int) round($this->baseline->netSales / $this->baselineDayCount);
    }

    public function netSalesChangePercent(): ?float
    {
        return $this->change($this->current->netSales, $this->baseline->netSales);
    }

    public function transactionsChangePercent(): ?float
    {
        return $this->change($this->current->transactions, $this->baseline->transactions);
    }

    public function averagePerTransactionChangePercent(): ?float
    {
        $current = $this->current->averagePerTransaction();
        $baseline = $this->baseline->averagePerTransaction();

        return $current === null || $baseline === null || $baseline == 0.0
            ? null
            : ($current - $baseline) * 100 / abs($baseline);
    }

    /**
     * The change of Member Share in percentage points (0.9 = ▲ 0,9 poin).
     */
    public function memberSharePoints(): ?float
    {
        $current = $this->current->memberShare();
        $baseline = $this->baseline->memberShare();

        return $current === null || $baseline === null ? null : ($current - $baseline) * 100;
    }

    /**
     * The change of a period's sum against the baseline total of `$baselineDayCount` days,
     * exact until the final division.
     */
    private function change(int $current, int $baselineTotal): ?float
    {
        return $baselineTotal === 0
            ? null
            : ($current * $this->baselineDayCount - $baselineTotal) * 100 / abs($baselineTotal);
    }
}
