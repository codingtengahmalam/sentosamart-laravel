<?php

namespace App\Monitoring\Reads;

/**
 * One Expiring Soon product of a Report: its Expiring Soon Batches in stock across the
 * Coverage's active Stores.
 */
final readonly class ReportExpiringProductRow
{
    /**
     * @param  int  $batches  Expiring Soon Batches with stock.
     * @param  int  $quantity  Units in those Batches.
     * @param  int  $stores  Stores holding them.
     * @param  string  $earliestExpiry  Y-m-d
     */
    public function __construct(
        public int $productId,
        public string $code,
        public string $name,
        public int $batches,
        public int $quantity,
        public int $stores,
        public string $earliestExpiry,
    ) {}
}
