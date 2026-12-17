<?php

namespace App\Enums;

/**
 * Where a Report Delivery stands: queued and being tried, sent to its recipients, or Failed
 * after its last try.
 */
enum ReportDeliveryStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';

    /**
     * The status as the delivery history shows it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Dalam antrean',
            self::Sent => 'Terkirim',
            self::Failed => 'Gagal',
        };
    }

    /**
     * The badge tone of the status.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'info',
            self::Sent => 'positive',
            self::Failed => 'negative',
        };
    }
}
