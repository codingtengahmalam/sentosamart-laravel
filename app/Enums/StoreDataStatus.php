<?php

namespace App\Enums;

/**
 * Where a Store's data stands on "Status data toko": Late (an open Late Period), a new Store
 * (Not Connected, never pulled successfully), on time (connected and not Late), or a
 * Deactivated Store that is no longer pulled. Its value is the page's and the export's
 * `status` filter.
 */
enum StoreDataStatus: string
{
    case Late = 'late';
    case NotConnected = 'not_connected';
    case OnTime = 'on_time';
    case Deactivated = 'deactivated';

    /**
     * The status as the page's filter and the export show it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Late => 'Telat',
            self::NotConnected => 'Toko baru',
            self::OnTime => 'Tepat waktu',
            self::Deactivated => 'Nonaktif',
        };
    }

    /**
     * The badge tone of the status.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Late => 'warning',
            self::NotConnected => 'info',
            self::OnTime => 'positive',
            self::Deactivated => 'neutral',
        };
    }
}
