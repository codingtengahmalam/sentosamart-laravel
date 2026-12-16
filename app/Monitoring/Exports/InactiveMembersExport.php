<?php

namespace App\Monitoring\Exports;

use App\Monitoring\Reads\InactiveMemberRow;
use App\Monitoring\Reads\InactiveMembers;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

/**
 * "Member yang tidak belanja 60 hari": every matching Inactive Member, not just one page
 * (InactiveMembers). The longest table, so the one that may only fit in CSV.
 */
class InactiveMembersExport extends QueryExport
{
    /**
     * @param  string  $asOfDay  "Today" (Y-m-d).
     * @param  string|null  $search  Part of the name, card number or phone number, as on the screen.
     */
    public function __construct(
        public readonly string $asOfDay,
        public readonly ?int $regionId = null,
        public readonly ?int $storeId = null,
        public readonly ?string $search = null,
    ) {}

    public function query(): Builder
    {
        return app(InactiveMembers::class)->query($this->asOfDay, $this->regionId, $this->storeId, $this->search);
    }

    protected function toRow(object $record): InactiveMemberRow
    {
        return InactiveMemberRow::fromRecord($record);
    }

    protected function name(): string
    {
        return self::nameOf(
            'member-tidak-aktif',
            self::placeOf($this->regionId, $this->storeId),
            Str::slug((string) $this->search),
            $this->asOfDay,
        );
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::text('No. kartu', fn (InactiveMemberRow $row): string => $row->cardNo),
            ExportColumn::text('Nama', fn (InactiveMemberRow $row): string => $row->name),
            ExportColumn::text('Nomor HP', fn (InactiveMemberRow $row): string => $row->phone),
            ExportColumn::text('Toko terdaftar', fn (InactiveMemberRow $row): string => $row->homeStoreName),
            ExportColumn::text('Kode toko', fn (InactiveMemberRow $row): string => $row->homeStoreCode),
            ExportColumn::text('Wilayah', fn (InactiveMemberRow $row): string => $row->regionName),
            ExportColumn::date('Bergabung', fn (InactiveMemberRow $row): string => $row->joinDate),
            ExportColumn::date('Belanja terakhir', fn (InactiveMemberRow $row): ?string => $row->lastPurchase),
            ExportColumn::date('Aktivitas terakhir', fn (InactiveMemberRow $row): string => $row->lastActivity),
            ExportColumn::integer('Hari tanpa belanja', fn (InactiveMemberRow $row): int => $row->daysInactive),
        ];
    }
}
