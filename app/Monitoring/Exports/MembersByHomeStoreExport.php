<?php

namespace App\Monitoring\Exports;

use App\Monitoring\Reads\HomeStoreMembersRow;
use App\Monitoring\Reads\MembersByHomeStore;
use Illuminate\Database\Query\Builder;

/**
 * "Member per toko": New, Active and Inactive Members per Home Store on a Business Day
 * (MembersByHomeStore).
 */
class MembersByHomeStoreExport extends QueryExport
{
    /**
     * @param  string  $asOfDay  "Today" (Y-m-d).
     */
    public function __construct(
        public readonly string $asOfDay,
        public readonly ?int $regionId = null,
        public readonly ?int $storeId = null,
    ) {}

    public function query(): Builder
    {
        return app(MembersByHomeStore::class)->query($this->asOfDay, $this->regionId, $this->storeId);
    }

    protected function toRow(object $record): HomeStoreMembersRow
    {
        return HomeStoreMembersRow::fromRecord($record);
    }

    protected function name(): string
    {
        return self::nameOf('member-per-toko', self::placeOf($this->regionId, $this->storeId), $this->asOfDay);
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::text('Toko', fn (HomeStoreMembersRow $row): string => $row->storeName),
            ExportColumn::text('Kode toko', fn (HomeStoreMembersRow $row): string => $row->storeCode),
            ExportColumn::text('Wilayah', fn (HomeStoreMembersRow $row): string => $row->regionName),
            ExportColumn::integer('Baru', fn (HomeStoreMembersRow $row): int => $row->newMembers),
            ExportColumn::integer('Aktif', fn (HomeStoreMembersRow $row): int => $row->active),
            ExportColumn::integer('Tidak aktif', fn (HomeStoreMembersRow $row): int => $row->inactive),
            ExportColumn::integer('Total', fn (HomeStoreMembersRow $row): int => $row->total),
        ];
    }
}
