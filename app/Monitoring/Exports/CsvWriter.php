<?php

namespace App\Monitoring\Exports;

use App\Enums\ExportFormat;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Writes an export as CSV, streamed row by row while its query is walked in chunks, so it
 * holds more rows than one Excel sheet (PhpSpreadsheet, and so Laravel Excel's CSV writer,
 * stop at 1,048,576 rows). UTF-8 with a byte order mark, so Excel reads the names right;
 * values as ExportColumn::csvValue() writes them.
 */
class CsvWriter
{
    private const string BYTE_ORDER_MARK = "\u{FEFF}";

    public function download(TableExport $export): StreamedResponse
    {
        return response()->streamDownload(function () use ($export): void {
            $output = fopen('php://output', 'w');
            $this->write($export, $output);
            fclose($output);
        }, $export->fileName(ExportFormat::Csv), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  resource  $handle
     */
    public function write(TableExport $export, $handle): void
    {
        $columns = $export->exportColumns();

        fwrite($handle, self::BYTE_ORDER_MARK);
        fputcsv($handle, array_map(fn (ExportColumn $column): string => $column->title, $columns), escape: '');

        foreach ($export->rows() as $row) {
            fputcsv($handle, array_map(fn (ExportColumn $column): string|int|float|null => $column->csvValue($row), $columns), escape: '');
        }
    }
}
