<?php

namespace App\Monitoring\Reads;

/**
 * New, Active and Inactive Members per Home Store, and their totals.
 */
final readonly class MembersByHomeStoreData
{
    /**
     * @param  list<HomeStoreMembersRow>  $rows  By Store code.
     */
    public function __construct(
        public array $rows,
        public MemberCounts $totals,
    ) {}
}
