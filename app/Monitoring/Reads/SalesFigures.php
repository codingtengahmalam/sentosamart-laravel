<?php

namespace App\Monitoring\Reads;

/**
 * The sums behind every sales figure of a Store, a Region, a selection or nationally, with the
 * figures derived from them (the KPI tiles).
 */
final readonly class SalesFigures
{
    /**
     * @param  int  $netSales  Whole Rupiah.
     * @param  int  $transactions  Transactions with at least one sale line (returns and voids alone are not).
     * @param  int  $memberNetSales  Net Sales of Member Sales, whole Rupiah.
     * @param  int  $memberTransactions  Transactions of Members.
     */
    public function __construct(
        public int $netSales,
        public int $transactions,
        public int $memberNetSales,
        public int $memberTransactions,
    ) {}

    public static function zero(): self
    {
        return new self(0, 0, 0, 0);
    }

    /**
     * From a NetSales::totals() record, e.g. prefix `baseline_` for its baseline sums.
     */
    public static function fromRecord(object $record, string $prefix = ''): self
    {
        return new self(
            (int) $record->{"{$prefix}net_sales"},
            (int) $record->{"{$prefix}transactions"},
            (int) $record->{"{$prefix}member_net_sales"},
            (int) $record->{"{$prefix}member_transactions"},
        );
    }

    public function plus(self $other): self
    {
        return new self(
            $this->netSales + $other->netSales,
            $this->transactions + $other->transactions,
            $this->memberNetSales + $other->memberNetSales,
            $this->memberTransactions + $other->memberTransactions,
        );
    }

    /**
     * Net Sales per transaction ("Rata-rata per transaksi"), null without transactions.
     */
    public function averagePerTransaction(): ?float
    {
        return self::ratio($this->netSales, $this->transactions);
    }

    public function memberAveragePerTransaction(): ?float
    {
        return self::ratio($this->memberNetSales, $this->memberTransactions);
    }

    public function nonMemberAveragePerTransaction(): ?float
    {
        return self::ratio($this->netSales - $this->memberNetSales, $this->transactions - $this->memberTransactions);
    }

    /**
     * Member Share: Member Sales ÷ Net Sales (0.416 = 41,6%), null without Net Sales.
     */
    public function memberShare(): ?float
    {
        return $this->netSales === 0 ? null : $this->memberNetSales / $this->netSales;
    }

    private static function ratio(int $amount, int $count): ?float
    {
        return $count > 0 ? $amount / $count : null;
    }
}
