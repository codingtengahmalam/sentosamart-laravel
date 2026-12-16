<?php

namespace App\Monitoring\Reports;

use App\Monitoring\Reads\ReportCoverage;
use App\Monitoring\Reads\ReportData;
use App\Monitoring\Reads\ReportDataBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

/**
 * The PDF Report (design screen 10, A4): the Report-data builder's content rendered by the
 * `reports.pdf` view through Gotenberg (spatie/laravel-pdf). Returns the PdfBuilder, named
 * after the Coverage and the range, so the Laporan download returns it with `->download()`
 * and Scheduled Reports take its bytes (`generatePdfContent()`) or `toMailAttachment()`.
 */
class RenderReportPdf
{
    public function __construct(
        private readonly ReportDataBuilder $reportDataBuilder,
        private readonly ReportStylesheet $stylesheet,
    ) {}

    /**
     * @param  string  $from  First Business Day (Y-m-d).
     * @param  string  $to  Last Business Day (Y-m-d), included.
     * @param  CarbonImmutable  $generatedAt  The Reference Time the Report is made at.
     * @param  string|null  $generatedBy  Who made it, e.g. the user's name or "Laporan terjadwal".
     *
     * @throws ValidationException when the range is refused (ReportDataBuilder::validateRange()).
     */
    public function handle(ReportCoverage $coverage, string $from, string $to, CarbonImmutable $generatedAt, ?string $generatedBy = null): PdfBuilder
    {
        return $this->forReport($this->reportDataBuilder->handle($coverage, $from, $to, $generatedAt, $generatedBy));
    }

    public function forReport(ReportData $report): PdfBuilder
    {
        return Pdf::view('reports.pdf', ['report' => $report, 'stylesheet' => $this->stylesheet->css()])
            ->footerView('reports.pdf-footer')
            ->format('a4')
            ->margins(top: 10, right: 10, bottom: 16, left: 10)
            ->name(self::fileName($report));
    }

    /**
     * "laporan-semua-toko-2026-11-01_2026-11-30.pdf", "laporan-jabodetabek-...", "laporan-sentosa-mart-darmo-...".
     */
    public static function fileName(ReportData $report): string
    {
        return 'laporan-'.Str::slug($report->coverage->label()).'-'.$report->from.'_'.$report->to.'.pdf';
    }
}
