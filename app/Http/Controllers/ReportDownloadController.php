<?php

namespace App\Http\Controllers;

use App\Http\Requests\DownloadReportRequest;
use App\Monitoring\Reports\RenderReportPdf;
use Carbon\CarbonImmutable;
use Spatie\LaravelPdf\PdfBuilder;

/**
 * Downloads the PDF Report of a Report Coverage and range, made now by the user, so the
 * browser saves it directly (the Laporan page links here). A range over 3 months is refused
 * by the Report-data builder with a validation error on `to` (a redirect back with the
 * message, or 422 for JSON).
 */
class ReportDownloadController extends Controller
{
    public function __invoke(DownloadReportRequest $request, RenderReportPdf $renderReportPdf): PdfBuilder
    {
        return $renderReportPdf
            ->handle(
                $request->coverage(),
                $request->validated('from'),
                $request->validated('to'),
                CarbonImmutable::now(),
                $request->user()?->name,
            )
            ->download();
    }
}
