<?php

namespace App\Enums;

/**
 * What a sales period is compared with: today with the average of its weekday baseline up to
 * the same time of day ("vs rata-rata Selasa"); any other period with the period of the same
 * length just before it ("vs 7 hari sebelumnya").
 */
enum SalesBaseline: string
{
    case WeekdayAverage = 'weekday_average';
    case PreviousPeriod = 'previous_period';
}
