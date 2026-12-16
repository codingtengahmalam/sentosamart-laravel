<?php

use App\Monitoring\Reads\ReportCoverage;
use App\Monitoring\Reports\RenderReportPdf;
use Illuminate\Support\Facades\Http;

/*
| The one smoke test of the PDF Report: a real PDF through Gotenberg (GOTENBERG_URL). Skipped
| when Gotenberg is not reachable, so a run without it (CI) stays green; start it with
| `docker compose up -d gotenberg`. Every other test fakes the PDF.
*/
test('a real PDF Report is produced through Gotenberg', function () {
    $url = rtrim((string) config('laravel-pdf.gotenberg.url'), '/');

    try {
        $reachable = Http::timeout(2)->get($url.'/health')->successful();
    } catch (Throwable) {
        $reachable = false;
    }

    if (! $reachable) {
        $this->markTestSkipped("Gotenberg is not reachable at {$url}.");
    }

    config(['laravel-pdf.driver' => 'gotenberg']);
    givenPulledSales();
    $now = wib('2026-12-15 10:00');

    $bytes = app(RenderReportPdf::class)
        ->handle(ReportCoverage::allStores(), '2026-12-01', '2026-12-14', $now, 'Dewi Lestari')
        ->generatePdfContent();

    expect($bytes)->toStartWith('%PDF-');
})->group('gotenberg');
