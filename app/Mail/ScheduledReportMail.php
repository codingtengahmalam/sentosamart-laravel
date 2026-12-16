<?php

namespace App\Mail;

use App\Models\ReportDelivery;
use App\Monitoring\Reads\ReportData;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * A Scheduled Report's email (design screen 11, "Laporan terjadwal") to its recipients, in
 * the Sentosa Mart theme: the Report's headline figures for the period and its PDF attached.
 */
class ScheduledReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  string  $pdf  The PDF Report's bytes.
     */
    public function __construct(
        public ReportDelivery $delivery,
        public ReportData $report,
        public string $pdf,
    ) {}

    /**
     * "laporan-penjualan-harian-nasional-2026-12-12.pdf", or "...-2026-12-07_2026-12-13.pdf".
     */
    public function fileName(): string
    {
        $period = $this->delivery->period_from === $this->delivery->period_to
            ? $this->delivery->period_from
            : $this->delivery->period_from.'_'.$this->delivery->period_to;

        return 'laporan-'.Str::slug(Str::after(Str::lower($this->delivery->report_name), 'laporan ')).'-'.$period.'.pdf';
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->delivery->report_name}, {$this->delivery->shortPeriodLabel()}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $report = $this->report;

        return new Content(
            markdown: 'mail.scheduled-report',
            with: [
                'title' => $this->delivery->report_name,
                'intro' => $this->delivery->periodLabel().'. '.$report->coverage->label().'.',
                'rows' => [
                    'Total penjualan' => Format::rupiah($report->netSales)
                        .($report->netSalesChangePercent === null ? '' : ', '.Format::delta($report->netSalesChangePercent)),
                    'Kejadian stockout' => Format::integer($report->stockoutCount),
                    'Porsi penjualan member' => $report->memberShare === null ? '–' : Format::percent($report->memberShare * 100),
                    'Toko dengan data telat' => Format::integer(count($report->lateStores)),
                ],
                'fileName' => $this->fileName(),
                'fileSize' => 'PDF · '.Format::integer(max(1, (int) round(strlen($this->pdf) / 1024))).' KB',
                'reportsUrl' => route('reports.index'),
                'schedule' => Str::lower($this->delivery->frequency->label()).', 07.00 WIB',
            ],
        );
    }

    /**
     * The PDF Report.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => $this->pdf, $this->fileName())->withMime('application/pdf'),
        ];
    }
}
