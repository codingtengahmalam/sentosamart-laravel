<?php

namespace App\Monitoring\Exports;

use App\Enums\StoreDataStatus;
use App\Monitoring\Reads\DataStatus;
use App\Monitoring\Reads\DataStatusRow;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

/**
 * "Status data toko": every Store, or those of one status, with its last successful Pull of
 * each kind, its status and its last error at an instant (DataStatus).
 */
class DataStatusExport extends QueryExport
{
    public function __construct(
        public readonly CarbonImmutable $at,
        public readonly ?StoreDataStatus $status = null,
    ) {}

    public function query(): Builder
    {
        return app(DataStatus::class)->query($this->at, $this->status);
    }

    protected function toRow(object $record): DataStatusRow
    {
        return DataStatusRow::fromRecord($record);
    }

    protected function name(): string
    {
        return self::nameOf('status-data-toko', $this->status === null ? null : Str::slug($this->status->label()), BusinessDay::of($this->at));
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::text('Toko', fn (DataStatusRow $row): string => $row->storeName),
            ExportColumn::text('Kode toko', fn (DataStatusRow $row): string => $row->storeCode),
            ExportColumn::text('Wilayah', fn (DataStatusRow $row): string => $row->regionName),
            ExportColumn::text('Status', fn (DataStatusRow $row): string => $row->status->label()),
            ExportColumn::dateTime('Penjualan terakhir', fn (DataStatusRow $row): ?CarbonImmutable => $row->lastSalesPullAt),
            ExportColumn::dateTime('Stok terakhir', fn (DataStatusRow $row): ?CarbonImmutable => $row->lastStockPullAt),
            ExportColumn::dateTime('Member terakhir', fn (DataStatusRow $row): ?CarbonImmutable => $row->lastMembersPullAt),
            ExportColumn::dateTime('Telat sejak', fn (DataStatusRow $row): ?CarbonImmutable => $row->lateSince),
            ExportColumn::dateTime('Gagal terakhir', fn (DataStatusRow $row): ?CarbonImmutable => $row->lastFailedPullAt),
            ExportColumn::text('Error terakhir', fn (DataStatusRow $row): string => $row->lastError ?? ''),
        ];
    }
}
