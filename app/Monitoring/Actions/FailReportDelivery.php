<?php

namespace App\Monitoring\Actions;

use App\Enums\ReportDeliveryStatus;
use App\Mail\ReportDeliveryFailed;
use App\Models\ReportDelivery;
use App\Monitoring\Reads\AlertRecipients;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * After a Report Delivery's last try failed: marks it Failed with the error and emails every
 * active BI Lead once ("Laporan gagal"). Only a Pending delivery turns Failed, so the BI
 * Leads are never emailed twice for one delivery. One BI Lead's failed email doesn't stop the
 * others.
 */
class FailReportDelivery
{
    public function __construct(private readonly AlertRecipients $alertRecipients) {}

    public function handle(ReportDelivery $delivery, ?Throwable $exception, CarbonImmutable $failedAt): void
    {
        $error = $exception === null ? ($delivery->fresh()?->error ?? 'Pengiriman gagal.') : self::reason($exception);

        $marked = ReportDelivery::query()
            ->whereKey($delivery->id)
            ->where('status', ReportDeliveryStatus::Pending)
            ->update(['status' => ReportDeliveryStatus::Failed, 'error' => $error, 'failed_at' => $failedAt, 'updated_at' => $failedAt]);

        if ($marked === 0) {
            return;
        }

        $delivery->refresh();

        foreach ($this->alertRecipients->biLeads() as $biLead) {
            try {
                Mail::to($biLead)->send(new ReportDeliveryFailed($delivery));
            } catch (Throwable $mailException) {
                report($mailException);
            }
        }
    }

    /**
     * The error as the delivery history shows it.
     */
    public static function reason(Throwable $exception): string
    {
        return Str::limit($exception->getMessage() !== '' ? $exception->getMessage() : $exception::class, 500);
    }
}
