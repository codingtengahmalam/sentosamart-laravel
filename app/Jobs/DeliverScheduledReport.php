<?php

namespace App\Jobs;

use App\Models\ReportDelivery;
use App\Monitoring\Actions\FailReportDelivery;
use App\Monitoring\Actions\SendReportDelivery;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Sends one Report Delivery on the queue (SendReportDelivery). A failed try is retried after
 * 1, 5 and 15 minutes: 4 tries in all, so a 07:00 run still resolves before 08:00. After the
 * last one, the delivery is marked Failed and the BI Leads are emailed (FailReportDelivery).
 */
class DeliverScheduledReport implements ShouldQueue
{
    use Queueable;

    /** Tries in all, the first included. */
    public int $tries = 4;

    public function __construct(public ReportDelivery $delivery) {}

    /**
     * Seconds to wait before the 2nd, 3rd and 4th tries.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(SendReportDelivery $sendReportDelivery): void
    {
        $sendReportDelivery->handle($this->delivery, CarbonImmutable::now());
    }

    public function failed(?Throwable $exception): void
    {
        app(FailReportDelivery::class)->handle($this->delivery, $exception, CarbonImmutable::now());
    }
}
