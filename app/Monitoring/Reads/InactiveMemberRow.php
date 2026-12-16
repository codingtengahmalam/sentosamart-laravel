<?php

namespace App\Monitoring\Reads;

/**
 * One Inactive Member with their Home Store and Last Activity.
 */
final readonly class InactiveMemberRow
{
    /**
     * @param  string  $joinDate  Y-m-d
     * @param  string|null  $lastPurchase  Business Day (Y-m-d) of their last Member Sale at any Store, if any.
     * @param  string  $lastActivity  Y-m-d: the later of the last purchase and the join date.
     * @param  int  $daysInactive  Business Days from Last Activity to the day asked for.
     */
    public function __construct(
        public string $cardNo,
        public string $name,
        public string $phone,
        public int $homeStoreId,
        public string $homeStoreCode,
        public string $homeStoreName,
        public string $regionName,
        public string $joinDate,
        public ?string $lastPurchase,
        public string $lastActivity,
        public int $daysInactive,
    ) {}
}
