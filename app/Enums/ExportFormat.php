<?php

namespace App\Enums;

/**
 * The file an export is downloaded as: an Excel workbook of one sheet, or CSV for any number
 * of rows.
 */
enum ExportFormat: string
{
    case Xlsx = 'xlsx';
    case Csv = 'csv';

    public function label(): string
    {
        return match ($this) {
            self::Xlsx => 'Excel',
            self::Csv => 'CSV',
        };
    }
}
