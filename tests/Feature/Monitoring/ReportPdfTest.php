<?php

use App\Enums\ReportCoverageKind;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Reads\ReportCoverage;
use App\Monitoring\Reports\RenderReportPdf;
use Illuminate\Support\Facades\Mail;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

/*
| The PDF Report with laravel-pdf's fake: the `reports.pdf` view gets the Report data of the
| chosen Coverage and range, and the file is named after both. The range is Tuesday 8 to
| Monday 14 December 2026, made on Tuesday 15 December at 10.00 WIB: Jabodetabek sells
| 150.000 in it (JKT-01: 100.000 on 8 and 50.000 on 14 December) against 200.000 in 1 to 7
| December (JKT-01 120.000, JKT-02 80.000); Jawa Barat sells 30.000 (JBR-01 on 10 December).
*/
beforeEach(function () {
    config(['monitoring.pulls.sales_history_days' => 30]);
    Mail::fake();
    Pdf::fake();
    givenDemoStores();
    $this->now = wib('2026-12-15 10:00');
    givenScriptedStoreSystems([
        'JKT-01' => ['lines' => [
            scriptedSaleLine('2026-12-08 09:00', 100_000),
            scriptedSaleLine('2026-12-14 21:00', 50_000),
            scriptedSaleLine('2026-12-07 23:59', 120_000),
        ]],
        'JKT-02' => ['lines' => [scriptedSaleLine('2026-12-01 00:00', 80_000)]],
        'JBR-01' => ['lines' => [scriptedSaleLine('2026-12-10 12:00', 30_000)]],
    ]);
    foreach (Store::query()->orderBy('code')->get() as $store) {
        app(PullSales::class)->handle($store, $this->now);
    }
    $this->jabodetabek = Region::query()->where('name', 'Jabodetabek')->firstOrFail();
});

it('renders the Report data of a Coverage and range with the Report view, as an A4 PDF named after both', function () {
    $pdf = app(RenderReportPdf::class)->handle(ReportCoverage::region($this->jabodetabek), '2026-12-08', '2026-12-14', $this->now, 'Dewi Lestari');

    expect($pdf->generatePdfContent())->toStartWith('%PDF-');
    Pdf::assertViewIs('reports.pdf');
    expect($pdf->viewData['report'])
        ->netSales->toBe(150_000)
        ->previousNetSales->toBe(200_000)
        ->generatedBy->toBe('Dewi Lestari');
    expect($pdf->viewData['report']->coverage->label())->toBe('Jabodetabek');
    expect($pdf)
        ->format->toBe('a4')
        ->downloadName->toBe('laporan-jabodetabek-2026-12-08_2026-12-14.pdf');
});

it('names the file after every Coverage', function (Closure $coverage, string $fileName) {
    $pdf = app(RenderReportPdf::class)->handle($coverage(), '2026-11-01', '2026-11-30', $this->now);

    expect($pdf->downloadName)->toBe($fileName);
})->with([
    'every Store' => [fn () => ReportCoverage::allStores(), 'laporan-semua-toko-2026-11-01_2026-11-30.pdf'],
    'one Store' => [fn () => ReportCoverage::store(demoStore('JTM-01')), 'laporan-sentosa-mart-darmo-2026-11-01_2026-11-30.pdf'],
]);

it('downloads the PDF Report of the chosen Coverage and range, made by the user', function () {
    $this->travelTo($this->now);
    $this->actingAs(User::factory()->biAnalyst()->create(['name' => 'Dewi Lestari']));

    $this->get(route('reports.download', [
        'coverage' => ReportCoverageKind::Region->value,
        'region' => $this->jabodetabek->id,
        'from' => '2026-12-08',
        'to' => '2026-12-14',
    ]))->assertOk();

    Pdf::assertRespondedWithPdf(fn (PdfBuilder $pdf): bool => $pdf->viewName === 'reports.pdf'
        && $pdf->isDownload()
        && $pdf->downloadName === 'laporan-jabodetabek-2026-12-08_2026-12-14.pdf'
        && $pdf->viewData['report']->coverage->regionId() === $this->jabodetabek->id
        && $pdf->viewData['report']->netSales === 150_000
        && $pdf->viewData['report']->generatedAt->equalTo($this->now)
        && $pdf->viewData['report']->generatedBy === 'Dewi Lestari');
});

it('downloads every Store or one Store', function () {
    $this->travelTo($this->now);
    $this->actingAs(User::factory()->biAnalyst()->create());
    $store = demoStore('JBR-01');

    $this->get(route('reports.download', ['coverage' => 'all_stores', 'from' => '2026-12-08', 'to' => '2026-12-14']))->assertOk();
    $this->get(route('reports.download', ['coverage' => 'store', 'store' => $store->id, 'from' => '2026-12-08', 'to' => '2026-12-14']))->assertOk();

    Pdf::assertRespondedWithPdf(fn (PdfBuilder $pdf): bool => $pdf->viewData['report']->coverage->kind === ReportCoverageKind::AllStores
        && $pdf->viewData['report']->netSales === 180_000);
    Pdf::assertRespondedWithPdf(fn (PdfBuilder $pdf): bool => $pdf->viewData['report']->coverage->storeId() === $store->id
        && $pdf->viewData['report']->netSales === 30_000);
});

it('refuses a range over 3 months with a clear message instead of a PDF', function () {
    $this->travelTo($this->now);
    $this->actingAs(User::factory()->biAnalyst()->create());

    $this->from(route('reports.index'))
        ->get(route('reports.download', ['coverage' => 'all_stores', 'from' => '2026-09-01', 'to' => '2026-12-01']))
        ->assertRedirect(route('reports.index'))
        ->assertSessionHasErrors(['to' => 'Rentang terlalu panjang untuk satu PDF. Persempit jadi 3 bulan atau kurang.']);
});

it('refuses a Coverage without its Region or Store', function (array $query, string $field) {
    $this->travelTo($this->now);
    $this->actingAs(User::factory()->biAnalyst()->create());

    $this->get(route('reports.download', [...$query, 'from' => '2026-12-08', 'to' => '2026-12-14']))
        ->assertSessionHasErrors($field);
})->with([
    'no Coverage' => [[], 'coverage'],
    'a Region that does not exist' => [['coverage' => 'region', 'region' => 999_999], 'region'],
    'no Store' => [['coverage' => 'store'], 'store'],
]);
