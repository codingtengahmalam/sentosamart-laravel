<?php

namespace App\Monitoring\Exports;

use App\Monitoring\Reads\MemberShare;
use App\Monitoring\Reads\MemberShareRow;
use Illuminate\Database\Query\Builder;

/**
 * "Porsi penjualan member": each Store's Member Share over a range of Business Days
 * (MemberShare).
 */
class MemberShareExport extends QueryExport
{
    /**
     * @param  string  $from  First Business Day (Y-m-d).
     * @param  string  $to  Last Business Day (Y-m-d), included.
     */
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly ?int $regionId = null,
        public readonly ?int $storeId = null,
    ) {}

    public function query(): Builder
    {
        return app(MemberShare::class)->query($this->from, $this->to, $this->regionId, $this->storeId);
    }

    protected function toRow(object $record): MemberShareRow
    {
        return MemberShareRow::fromRecord($record);
    }

    protected function name(): string
    {
        return self::nameOf('porsi-member', self::placeOf($this->regionId, $this->storeId), "{$this->from}_{$this->to}");
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::text('Toko', fn (MemberShareRow $row): string => $row->name),
            ExportColumn::text('Kode toko', fn (MemberShareRow $row): ?string => $row->code),
            ExportColumn::text('Wilayah', fn (MemberShareRow $row): ?string => $row->regionName),
            ExportColumn::rupiah('Penjualan (Rp)', fn (MemberShareRow $row): int => $row->netSales),
            ExportColumn::rupiah('Penjualan member (Rp)', fn (MemberShareRow $row): int => $row->memberSales),
            ExportColumn::percent('Porsi member (%)', fn (MemberShareRow $row): ?float => $row->share === null ? null : $row->share * 100),
        ];
    }
}
