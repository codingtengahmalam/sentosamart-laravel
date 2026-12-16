<?php

namespace App\Monitoring\StoreSystem;

/**
 * The Store System's own Net Sales total for one Business Day, up to `asOf`.
 */
final readonly class DailyNetSalesData
{
    /**
     * @param  string  $businessDay  Y-m-d
     * @param  int  $netSales  Whole Rupiah.
     */
    public function __construct(
        public string $businessDay,
        public int $netSales,
    ) {}

    /**
     * Reads a day's total from its contract payload.
     *
     * @throws StoreSystemException when it breaks the contract.
     */
    public static function fromArray(mixed $day): self
    {
        if (! is_array($day)
            || ! is_string($day['businessDay'] ?? null) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $day['businessDay']) !== 1
            || ! is_int($day['netSales'] ?? null)) {
            throw StoreSystemException::breaksContract('total harian');
        }

        return new self($day['businessDay'], $day['netSales']);
    }

    /**
     * @return array{businessDay: string, netSales: int}
     */
    public function toArray(): array
    {
        return ['businessDay' => $this->businessDay, 'netSales' => $this->netSales];
    }
}
