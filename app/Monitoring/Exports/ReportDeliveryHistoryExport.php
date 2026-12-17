<?php

namespace App\Monitoring\Exports;

use App\Models\ReportDelivery;
use App\Monitoring\Reads\ReportDeliveryHistory;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;
use Maatwebsite\Excel\Concerns\FromQuery;

/**
 * "Riwayat pengiriman": every Report Delivery, sent, Failed or still queued, newest run first
 * (ReportDeliveryHistory). Its rows are the read's Report Deliveries with their Region and
 * Store, so it is written from the read's Eloquent query.
 */
class ReportDeliveryHistoryExport extends TableExport implements FromQuery
{
    /**
     * @param  CarbonImmutable  $at  When it is downloaded, for the file name.
     */
    public function __construct(public readonly CarbonImmutable $at) {}

    /**
     * @return Builder<ReportDelivery>
     */
    public function query(): Builder
    {
        return app(ReportDeliveryHistory::class)->query();
    }

    public function rows(): LazyCollection
    {
        return $this->query()->lazy((int) config('excel.exports.chunk_size', 1000));
    }

    public function rowCount(): int
    {
        return $this->query()->count();
    }

    protected function name(): string
    {
        return self::nameOf('riwayat-pengiriman', BusinessDay::of($this->at));
    }

    public function exportColumns(): array
    {
        return [
            ExportColumn::dateTime('Jadwal', fn (ReportDelivery $delivery): DateTimeInterface => $delivery->reference_time),
            ExportColumn::dateTime('Waktu kirim', fn (ReportDelivery $delivery): ?DateTimeInterface => $delivery->sent_at ?? $delivery->failed_at),
            ExportColumn::text('Laporan', fn (ReportDelivery $delivery): string => $delivery->report_name),
            ExportColumn::text('Frekuensi', fn (ReportDelivery $delivery): string => $delivery->frequency->label()),
            ExportColumn::date('Dari', fn (ReportDelivery $delivery): string => $delivery->period_from),
            ExportColumn::date('Sampai', fn (ReportDelivery $delivery): string => $delivery->period_to),
            ExportColumn::text('Cakupan', fn (ReportDelivery $delivery): string => $delivery->coverage()->label()),
            ExportColumn::text('Penerima', fn (ReportDelivery $delivery): string => collect($delivery->recipients)->pluck('name')->join(', ')),
            ExportColumn::text('Status', fn (ReportDelivery $delivery): string => $delivery->status->label()),
            ExportColumn::integer('Percobaan', fn (ReportDelivery $delivery): int => $delivery->attempts),
            ExportColumn::text('Keterangan', fn (ReportDelivery $delivery): string => $delivery->error ?? ''),
        ];
    }
}
