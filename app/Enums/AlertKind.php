<?php

namespace App\Enums;

/**
 * What an Alert is about. Each kind is sent once per occurrence and has its own recipients:
 * Stockout and Sales Drop Alerts go to the Regional Managers of the Store's Region, Late
 * Store Alerts to every BI Lead.
 */
enum AlertKind: string
{
    case Stockout = 'stockout';
    case SalesDrop = 'sales_drop';
    case LateStore = 'late_store';

    /**
     * The badge label of the Alert, in emails and on the Alert page.
     */
    public function label(): string
    {
        return match ($this) {
            self::Stockout => 'Stok habis',
            self::SalesDrop => 'Penjualan turun',
            self::LateStore => 'Data telat',
        };
    }

    /**
     * The badge tone of the Alert's kind, on the Alert page and Ringkasan.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Stockout => 'negative',
            self::SalesDrop => 'info',
            self::LateStore => 'warning',
        };
    }
}
