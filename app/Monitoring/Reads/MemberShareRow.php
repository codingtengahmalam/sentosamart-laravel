<?php

namespace App\Monitoring\Reads;

/**
 * The Member Share of one Region or one Store over a range of Business Days.
 */
final readonly class MemberShareRow
{
    /**
     * @param  string|null  $code  The Store code; null for a Region.
     * @param  string|null  $regionName  The Store's Region; null for a Region.
     * @param  int  $netSales  Whole Rupiah.
     * @param  int  $memberSales  Net Sales of Member Sales, whole Rupiah.
     * @param  float|null  $share  Member Sales ÷ Net Sales; null without Net Sales.
     */
    public function __construct(
        public int $id,
        public ?string $code,
        public string $name,
        public ?string $regionName,
        public int $netSales,
        public int $memberSales,
        public ?float $share,
    ) {}

    /**
     * A Store's row from a record of MemberShare::query(), e.g. while exporting.
     */
    public static function fromRecord(object $record): self
    {
        return self::of(
            (int) $record->store_id, $record->store_code, $record->store_name, $record->region_name,
            (int) $record->net_sales, (int) $record->member_sales,
        );
    }

    /**
     * A row with its Member Share worked out: Member Sales ÷ Net Sales, null without Net Sales.
     */
    public static function of(int $id, ?string $code, string $name, ?string $regionName, int $netSales, int $memberSales): self
    {
        return new self($id, $code, $name, $regionName, $netSales, $memberSales, $netSales === 0 ? null : $memberSales / $netSales);
    }
}
