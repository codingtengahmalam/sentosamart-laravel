<?php

namespace App\Enums;

/**
 * Where a Store stands in monitoring: added but never pulled, connected after its first
 * successful Pull, or closed. A Deactivated Store keeps its history but is no longer monitored.
 */
enum StoreStatus: string
{
    case NotConnected = 'not_connected';
    case Connected = 'connected';
    case Deactivated = 'deactivated';

    /**
     * The status as the back office shows it.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotConnected => 'Belum terhubung',
            self::Connected => 'Terhubung',
            self::Deactivated => 'Nonaktif',
        };
    }
}
