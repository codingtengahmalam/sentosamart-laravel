<?php

namespace App\Http\Controllers;

use App\Enums\ExportFormat;
use App\Enums\ExportTable;
use App\Http\Requests\DownloadExportRequest;
use App\Monitoring\Exports\CsvWriter;
use App\Monitoring\Exports\ExportAvailability;
use Carbon\CarbonImmutable;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads one table as Excel or CSV, synchronously, with the same filters as its screen. An
 * Excel request for more rows than one sheet holds is refused with a validation error on
 * `format` (a redirect back with the message, or 422 for JSON); CSV is always allowed.
 */
class ExportController extends Controller
{
    public function __invoke(
        DownloadExportRequest $request,
        ExportTable $table,
        ExportAvailability $availability,
        CsvWriter $csvWriter,
    ): Response {
        $export = $table->export($request->filters(), CarbonImmutable::now());
        $format = $request->exportFormat();

        $availability->ensureAllowed($export, $format);

        return $format === ExportFormat::Csv
            ? $csvWriter->download($export)
            : Excel::download($export, $export->fileName($format), ExcelWriter::XLSX);
    }
}
