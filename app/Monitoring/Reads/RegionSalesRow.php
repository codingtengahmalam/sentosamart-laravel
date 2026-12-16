<?php

namespace App\Monitoring\Reads;

/**
 * One Region's sales over a period: a row of "Bandingkan wilayah" and "Penjualan per wilayah".
 */
final readonly class RegionSalesRow
{
    /**
     * @param  int  $storeCount  The Region's Stores in the read.
     * @param  int  $connectedStoreCount  Of those, the connected ones.
     * @param  int  $lateStoreCount  Of those, the ones Late at the period's Reference Time.
     * @param  SalesComparison|null  $comparison  Null when none of its Stores has a baseline.
     */
    public function __construct(
        public int $regionId,
        public string $name,
        public int $storeCount,
        public int $connectedStoreCount,
        public int $lateStoreCount,
        public SalesFigures $figures,
        public ?SalesComparison $comparison,
    ) {}

    /**
     * From a record of SalesByRegion::query(), e.g. while exporting.
     */
    public static function fromRecord(object $record): self
    {
        return new self(
            (int) $record->region_id,
            $record->region_name,
            (int) $record->store_count,
            (int) $record->connected_store_count,
            (int) $record->late_store_count,
            SalesFigures::fromRecord($record),
            $record->has_baseline ? SalesComparison::fromRecord($record) : null,
        );
    }

    /**
     * Net Sales per connected Store ("Rp40,4 jt per toko"), whole Rupiah; null without one.
     */
    public function netSalesPerStore(): ?int
    {
        return $this->connectedStoreCount === 0 ? null : (int) round($this->figures->netSales / $this->connectedStoreCount);
    }
}
