<?php

namespace App\Enums;

/**
 * How often a Scheduled Report is sent: daily Reports cover yesterday, weekly ones go out on
 * Mondays for the previous Monday to Sunday, monthly ones on the 1st for the previous
 * calendar month (Rules\ReportSchedule).
 */
enum ReportFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    /**
     * "Harian", "Mingguan", "Bulanan".
     */
    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Harian',
            self::Weekly => 'Mingguan',
            self::Monthly => 'Bulanan',
        };
    }

    /**
     * When it goes out: "Setiap hari, 07.00 WIB", "Senin, 07.00 WIB", "Tanggal 1, 07.00 WIB".
     */
    public function scheduleLabel(): string
    {
        return match ($this) {
            self::Daily => 'Setiap hari',
            self::Weekly => 'Senin',
            self::Monthly => 'Tanggal 1',
        }.', 07.00 WIB';
    }

    /**
     * When it goes out, as a phrase: "setiap Senin pukul 07.00 WIB".
     */
    public function scheduleDescription(): string
    {
        return match ($this) {
            self::Daily => 'setiap hari',
            self::Weekly => 'setiap Senin',
            self::Monthly => 'setiap tanggal 1',
        }.' pukul 07.00 WIB';
    }

    /**
     * The data each delivery covers.
     */
    public function periodLabel(): string
    {
        return match ($this) {
            self::Daily => 'Hari sebelumnya',
            self::Weekly => 'Senin sampai Minggu sebelumnya',
            self::Monthly => 'Bulan sebelumnya',
        };
    }
}
