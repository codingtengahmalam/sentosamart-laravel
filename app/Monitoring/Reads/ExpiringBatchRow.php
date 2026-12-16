<?php

namespace App\Monitoring\Reads;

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
}
