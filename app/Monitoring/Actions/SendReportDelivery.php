<?php

namespace App\Monitoring\Actions;

use App\Enums\ReportDeliveryStatus;
use App\Mail\ScheduledReportMail;
use App\Models\ReportDelivery;
use App\Monitoring\Reads\ReportDataBuilder;
use App\Monitoring\Reports\RenderReportPdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/**
 * Sends one Report Delivery: builds the Report of its Coverage and period as made at the run's
 * Reference Time, renders the PDF and emails it to the recipients in one message, then marks
 * the delivery Sent. Each try counts as an attempt; a failure throws, so the queue tries again
 * (Jobs\DeliverScheduledReport) and FailReportDelivery handles the last failure. A delivery
 * that is no longer Pending is left alone, so it is never sent twice.
 */
class SendReportDelivery
{
    public const string GENERATED_BY = 'Laporan terjadwal';

    public function __construct(
        private readonly ReportDataBuilder $reportDataBuilder,
        private readonly RenderReportPdf $renderReportPdf,
    ) {}

    /**
     * @param  CarbonImmutable  $sentAt  When this try sends it.
     *
     * @throws Throwable when the Report, the PDF or the email fails.
     */
    public function handle(ReportDelivery $delivery, CarbonImmutable $sentAt): void
    {
        $delivery->refresh();

        if ($delivery->status !== ReportDeliveryStatus::Pending) {
            return;
        }

        $delivery->increment('attempts');

        try {
            if ($delivery->recipients === []) {
                throw new RuntimeException('Tidak ada penerima yang masih aktif.');
            }

            $report = $this->reportDataBuilder->handle(
                $delivery->coverage(),
                $delivery->period_from,
                $delivery->period_to,
                CarbonImmutable::instance($delivery->reference_time),
                self::GENERATED_BY,
            );
            $pdf = $this->renderReportPdf->forReport($report)->generatePdfContent();

            Mail::to($delivery->recipients)->send(new ScheduledReportMail($delivery, $report, $pdf));
        } catch (Throwable $exception) {
            $delivery->update(['error' => FailReportDelivery::reason($exception)]);

            throw $exception;
        }

        $delivery->update(['status' => ReportDeliveryStatus::Sent, 'sent_at' => $sentAt, 'error' => null]);
    }
}
