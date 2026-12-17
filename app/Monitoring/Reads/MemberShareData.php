<?php

namespace App\Monitoring\Reads;

/**
 * Member Share per Store, per Region and nationally over a range of Business Days.
 */
final readonly class MemberShareData
{
    /**
     * @param  float|null  $national  Over every active Store, whatever Region or Store was asked for; null without Net Sales.
     * @param  list<MemberShareRow>  $regions  By name.
     * @param  list<MemberShareRow>  $stores  By Store code.
     */
    public function __construct(
        public ?float $national,
        public int $nationalNetSales,
        public int $nationalMemberSales,
        public array $regions,
        public array $stores,
    ) {}
}
