<?php

namespace App\Monitoring\Actions;

use App\Models\ReportDelivery;
use App\Models\ScheduledReport;

/**
 * What a run of the due Scheduled Reports did with one Scheduled Report: created its Report
 * Delivery for the period and queued it, or skipped the period because it already has one.
 */
final readonly class DueReportResult
{
    /**
     * @param  ReportDelivery  $delivery  The period's Report Delivery: the new one, or the existing one when skipped.
     * @param  bool  $skipped  The period already had a Report Delivery, so nothing was sent.
     */
    public function __construct(
        public ScheduledReport $scheduledReport,
        public ReportDelivery $delivery,
        public bool $skipped,
    ) {}
}
