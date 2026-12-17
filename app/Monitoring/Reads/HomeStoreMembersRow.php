<?php

namespace App\Monitoring\Reads;

/**
 * The New, Active and Inactive Members whose Home Store is one Store.
 */
final readonly class HomeStoreMembersRow
{
    public function __construct(
        public int $storeId,
        public string $storeCode,
        public string $storeName,
        public int $regionId,
        public string $regionName,
        public int $newMembers,
        public int $active,
        public int $inactive,
        public int $total,
    ) {}

    /**
     * From a record of MembersByHomeStore::query(), e.g. while exporting.
     */
    public static function fromRecord(object $record): self
    {
        return new self(
            (int) $record->store_id,
            $record->store_code,
            $record->store_name,
            (int) $record->region_id,
            $record->region_name,
            (int) $record->new_members,
            (int) $record->active_members,
            (int) $record->inactive_members,
            (int) $record->total_members,
        );
    }
}
