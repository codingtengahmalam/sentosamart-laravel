<?php

namespace App\Monitoring\Exports;

use App\Enums\AlertKind;
use App\Monitoring\Reads\AlertHistory;
use App\Monitoring\Reads\AlertHistoryRow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

/**
 * "Riwayat alert": the Alerts raised over a range of Business Days, of one kind or all, with
 * their recipients (AlertHistory).
 */
class AlertHistoryExport extends QueryExport
{
    /**
     * @param  string  $from  First Business Day (Y-m-d).
     * @param  string  $to  Last Business Day (Y-m-d), included.
     */
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly ?AlertKind $kind = null,
    ) {}

    public function query(): Builder
    {
        return app(AlertHistory::class)->query($this->from, $this->to, $this->kind);
    }

    protected function toRow(object $record): AlertHistoryRow
    {
        return AlertHistoryRow::fromRecord($record);
    }

    protected function name(): string
    {
        return self::nameOf('alert', $this->kind === null ? null : Str::slug($this->kind->label()), "{$this->from}_{$this->to}");
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::dateTime('Waktu', fn (AlertHistoryRow $row): CarbonImmutable => $row->occurredAt),
            ExportColumn::text('Jenis', fn (AlertHistoryRow $row): string => $row->kind->label()),
            ExportColumn::text('Kejadian', fn (AlertHistoryRow $row): string => $row->headline()),
            ExportColumn::text('Toko', fn (AlertHistoryRow $row): string => $row->storeName),
            ExportColumn::text('Kode toko', fn (AlertHistoryRow $row): string => $row->storeCode),
            ExportColumn::text('Wilayah', fn (AlertHistoryRow $row): string => $row->regionName),
            ExportColumn::text('Email ke', fn (AlertHistoryRow $row): string => $row->recipients),
            ExportColumn::text('Status', fn (AlertHistoryRow $row): string => $row->statusLabel()),
        ];
    }
}
