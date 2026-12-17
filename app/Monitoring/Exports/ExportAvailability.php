<?php

namespace App\Monitoring\Exports;

use App\Enums\ExportFormat;
use App\Support\Format;
use Illuminate\Validation\ValidationException;

/**
 * Which formats a table can be downloaded in for its filters: Excel while its rows fit in one
 * sheet (`monitoring.exports.excel_max_rows`), CSV always. The export buttons offer only what
 * formats() returns; the download refuses anything else.
 */
class ExportAvailability
{
    /**
     * @return list<ExportFormat>
     */
    public function formats(TableExport $export): array
    {
        return $this->fitsInExcel($export->rowCount())
            ? [ExportFormat::Xlsx, ExportFormat::Csv]
            : [ExportFormat::Csv];
    }

    public function onlyCsv(TableExport $export): bool
    {
        return $this->formats($export) === [ExportFormat::Csv];
    }

    /**
     * @throws ValidationException (key `format`) when an Excel file can't hold the rows.
     */
    public function ensureAllowed(TableExport $export, ExportFormat $format): void
    {
        if ($format === ExportFormat::Csv) {
            return;
        }

        $rowCount = $export->rowCount();

        if (! $this->fitsInExcel($rowCount)) {
            throw ValidationException::withMessages([
                'format' => sprintf(
                    'Data terlalu banyak untuk satu sheet Excel (%s baris, maksimal %s). Unduh sebagai CSV.',
                    Format::integer($rowCount),
                    Format::integer(self::maxExcelRows()),
                ),
            ]);
        }
    }

    public static function maxExcelRows(): int
    {
        return (int) config('monitoring.exports.excel_max_rows');
    }

    private function fitsInExcel(int $rowCount): bool
    {
        return $rowCount <= self::maxExcelRows();
    }
}
