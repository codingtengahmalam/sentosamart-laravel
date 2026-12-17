<?php

use App\Enums\ReportDeliveryStatus;
use App\Enums\ReportFrequency;
use App\Mail\ScheduledReportMail;
use App\Models\ReportDelivery;
use App\Models\ScheduledReport;
use App\Models\User;
use App\Monitoring\Actions\RunDueScheduledReports;
use Illuminate\Support\Facades\Mail;
use Spatie\LaravelPdf\Facades\Pdf;

/*
| The due Scheduled Reports run at a Reference Time: one daily, one weekly and one monthly
| Report of every Store, each to the same BI Lead. The queue is sync here, so each delivery's
| job sends its email straight away (mail and PDF faked).
*/
beforeEach(function () {
    Mail::fake();
    Pdf::fake();
    givenDemoStores();
    $this->recipient = User::factory()->biLead()->create();

    foreach (ReportFrequency::cases() as $frequency) {
        ScheduledReport::factory()->frequency($frequency)->withRecipients([$this->recipient])->create(['name' => $frequency->label()]);
    }

    /** Runs the due Reports at a WIB time: each delivery's report name and period. */
    $this->runDueReportsAt = fn (string $at): array => collect(app(RunDueScheduledReports::class)->handle(wib($at)))
        ->map(fn ($result): array => [$result->delivery->report_name, $result->delivery->period_from, $result->delivery->period_to])
        ->all();
});

it('runs the Reports due on a Business Day, each for its period', function (string $at, array $expected) {
    expect(($this->runDueReportsAt)($at))->toBe($expected);
})->with([
    'a Monday: daily for Sunday, weekly for Monday to Sunday' => ['2026-12-14 07:00', [
        ['Harian', '2026-12-13', '2026-12-13'],
        ['Mingguan', '2026-12-07', '2026-12-13'],
    ]],
    'a Tuesday: daily only' => ['2026-12-15 07:00', [
        ['Harian', '2026-12-14', '2026-12-14'],
    ]],
    'the 1st: monthly for the previous month' => ['2026-12-01 07:00', [
        ['Harian', '2026-11-30', '2026-11-30'],
        ['Bulanan', '2026-11-01', '2026-11-30'],
    ]],
    'New Year: daily for 31 December, monthly for December' => ['2027-01-01 07:00', [
        ['Harian', '2026-12-31', '2026-12-31'],
        ['Bulanan', '2026-12-01', '2026-12-31'],
    ]],
    'the first Monday of a year: the week across New Year' => ['2027-01-04 07:00', [
        ['Harian', '2027-01-03', '2027-01-03'],
        ['Mingguan', '2026-12-28', '2027-01-03'],
    ]],
    'after a leap February: 29 February and the whole of February' => ['2028-03-01 07:00', [
        ['Harian', '2028-02-29', '2028-02-29'],
        ['Bulanan', '2028-02-01', '2028-02-29'],
    ]],
]);

it('sends each due Report once, to its recipients', function () {
    ($this->runDueReportsAt)('2026-12-14 07:00');

    expect(ReportDelivery::query()->orderBy('id')->get())
        ->toHaveCount(2)
        ->each(fn ($delivery) => $delivery->status->toBe(ReportDeliveryStatus::Sent));
    Mail::assertSentCount(2);
    Mail::assertSent(ScheduledReportMail::class, fn (ScheduledReportMail $mail): bool => $mail->hasTo($this->recipient->email));
});

it('sends nothing when a run repeats for the same period', function () {
    ($this->runDueReportsAt)('2026-12-14 07:00');

    $results = app(RunDueScheduledReports::class)->handle(wib('2026-12-14 09:30'));

    expect(collect($results)->pluck('skipped')->all())->toBe([true, true])
        ->and(ReportDelivery::query()->count())->toBe(2);
    Mail::assertSentCount(2);
});

it('runs no inactive Scheduled Report', function () {
    ScheduledReport::query()->where('name', 'Harian')->update(['is_active' => false]);

    expect(($this->runDueReportsAt)('2026-12-15 07:00'))->toBe([]);
    Mail::assertNothingSent();
});
