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
}
