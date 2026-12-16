<?php

namespace App\Monitoring\Reads;

use App\Enums\StoreStatus;
use Carbon\CarbonImmutable;

/**
 * One Store's sales over a period: a row of "Toko di <Region>", "Toko terlaris" and "Toko yang
 * perlu perhatian".
 */
final readonly class StoreSalesRow
{
    /**
     * @param  StoreStatus  $status  A Not Connected Store has no data yet ("Toko baru").
     * @param  SalesComparison|null  $comparison  Null without a baseline (fewer than 4 same weekdays of history, or Not Connected).
     * @param  CarbonImmutable|null  $lastSalesPullAt  "Data terakhir": the last successful sales Pull.
     * @param  bool  $isLate  The Store is Late at the period's Reference Time.
     */
    public function __construct(
        public int $storeId,
        public string $code,
        public string $name,
        public int $regionId,
        public string $regionName,
        public StoreStatus $status,
        public SalesFigures $figures,
        public ?SalesComparison $comparison,
        public ?CarbonImmutable $lastSalesPullAt,
        public bool $isLate,
    ) {}

    /**
     * From a record of SalesByStore::query(), e.g. while exporting.
     */
    public static function fromRecord(object $record): self
    {
        return new self(
            (int) $record->store_id,
            $record->store_code,
            $record->store_name,
            (int) $record->region_id,
            $record->region_name,
            StoreStatus::from($record->status),
            SalesFigures::fromRecord($record),
            $record->has_baseline ? SalesComparison::fromRecord($record) : null,
            $record->last_sales_pull_at === null ? null : CarbonImmutable::parse($record->last_sales_pull_at),
            (bool) $record->is_late,
        );
    }
}
