<?php

namespace App\Monitoring\Reads;

/**
 * New, Active and Inactive Members on a Business Day; New Members are counted apart from
 * Active and Inactive ones, so the total is their sum.
 */
final readonly class MemberCounts
{
    public function __construct(
        public int $newMembers,
        public int $active,
        public int $inactive,
        public int $total,
    ) {}
}
