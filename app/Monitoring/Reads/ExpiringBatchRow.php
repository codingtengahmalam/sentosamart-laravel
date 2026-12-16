<?php

namespace App\Monitoring\Reads;

use App\Monitoring\Rules\BusinessDay;

/**
 * One Expiring Soon Batch at a Store.
 */
final readonly class ExpiringBatchRow
{
    /**
     * @param  string  $expiryDate  Y-m-d
     * @param  int  $daysLeft  Days from the Business Day asked for to the expiry date (0 = expires that day).
     */
    public function __construct(
        public int $storeId,
        public string $storeCode,
        public string $storeName,
        public string $regionName,
        public int $productId,
        public string $productCode,
        public string $productName,
        public string $batchNo,
        public int $quantity,
        public string $expiryDate,
        public int $daysLeft,
    ) {}

    /**
     * From a record of ExpiringSoon::query(), e.g. while exporting.
     *
     * @param  string  $businessDay  The Business Day the read was asked for (Y-m-d).
     */
    public static function fromRecord(object $record, string $businessDay): self
    {
        return new self(
            (int) $record->store_id,
            $record->store_code,
            $record->store_name,
            $record->region_name,
            (int) $record->product_id,
            $record->product_code,
            $record->product_name,
            $record->batch_no,
            (int) $record->quantity,
            (string) $record->expiry_date,
            BusinessDay::daysBetween($businessDay, (string) $record->expiry_date),
        );
    }
}
