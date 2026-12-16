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

    /**
     * From a record of InactiveMembers::query(), e.g. while exporting.
     */
    public static function fromRecord(object $record): self
    {
        return new self(
            $record->card_no,
            $record->name,
            $record->phone,
            (int) $record->home_store_id,
            $record->home_store_code,
            $record->home_store_name,
            $record->region_name,
            (string) $record->join_date,
            $record->last_purchase === null ? null : (string) $record->last_purchase,
            (string) $record->last_activity,
            (int) $record->days_inactive,
        );
    }
}
