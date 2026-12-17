<?php

namespace App\Enums;

/**
 * How an export column is written. Numbers stay numbers in both formats: Rupiah as whole
 * Rupiah (shown as "Rp" in Excel), percentages as percent (40.5 = 40,5%). Dates are Business
 * Days, date-times instants in WIB.
 */
enum ExportColumnType: string
{
    case Text = 'text';
    case Integer = 'integer';
    case Rupiah = 'rupiah';
    case Percent = 'percent';
    case Date = 'date';
    case DateTime = 'date_time';
}
