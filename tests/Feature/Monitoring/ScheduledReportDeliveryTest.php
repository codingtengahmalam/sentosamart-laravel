<?php

use App\Enums\ReportDeliveryStatus;
use App\Jobs\DeliverScheduledReport;
use App\Mail\ReportDeliveryFailed;
use App\Mail\ScheduledReportMail;
use App\Models\Region;
use App\Models\ReportDelivery;
use App\Models\ScheduledReport;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Actions\RunDueScheduledReports;
use Illuminate\Mail\Attachment;
use Illuminate\Support\Facades\Mail;
use Spatie\LaravelPdf\Facades\Pdf;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/*
| One Report Delivery of a daily Jabodetabek Report to a Regional Manager and a BI Analyst,
| run on Tuesday 15 December 2026 at 07:00 WIB for Monday 14 December: JKT-01 sold 150.000
| that day (100.000 + 50.000) and JKT-02 nothing. Two BI Leads (one disabled) watch failures.
*/
beforeEach(function () {
    config(['monitoring.pulls.sales_history_days' => 7]);
    Pdf::fake();
    givenDemoStores();
    givenScriptedStoreSystems([
        'JKT-01' => ['lines' => [scriptedSaleLine('2026-12-14 09:00', 100_000), scriptedSaleLine('2026-12-14 21:00', 50_000)]],
    ]);
    foreach (Store::query()->orderBy('code')->get() as $store) {
        app(PullSales::class)->handle($store, wib('2026-12-15 06:00'));
    }

    $jabodetabek = Region::query()->where('name', 'Jabodetabek')->firstOrFail();
    $this->manager = User::factory()->regionalManager($jabodetabek)->create();
    $this->analyst = User::factory()->biAnalyst()->create();
    $this->biLeads = User::factory()->biLead()->count(2)->create();
    User::factory()->biLead()->disabled()->create();
    $this->scheduledReport = ScheduledReport::factory()->forRegion($jabodetabek)
        ->withRecipients([$this->manager, $this->analyst])
        ->create(['name' => 'Penjualan harian Jabodetabek']);
});

it('emails the PDF Report of the period to the recipients and marks the delivery Sent', function () {
    Mail::fake();
    $this->travelTo(wib('2026-12-15 07:01'));

    app(RunDueScheduledReports::class)->handle(wib('2026-12-15 07:00'));

    Pdf::assertViewIs('reports.pdf');
    Mail::assertSent(ScheduledReportMail::class, function (ScheduledReportMail $mail): bool {
        $attachment = $mail->attachments()[0];
        $report = $mail->report;

        return $mail->hasTo($this->manager->email)
            && $mail->hasTo($this->analyst->email)
            && $mail->hasSubject('Penjualan harian Jabodetabek, Senin 14 Des 2026')
            && $attachment instanceof Attachment
            && $attachment->as === 'laporan-penjualan-harian-jabodetabek-2026-12-14.pdf'
            && $attachment->mime === 'application/pdf'
            && str_starts_with($mail->pdf, '%PDF-')
            && $report->from === '2026-12-14'
            && $report->to === '2026-12-14'
            && $report->netSales === 150_000
            && $report->coverage->label() === 'Jabodetabek'
            && $report->generatedAt->equalTo(wib('2026-12-15 07:00'))
            && $report->generatedBy === 'Laporan terjadwal'
            && str_contains($mail->render(), 'laporan-penjualan-harian-jabodetabek-2026-12-14.pdf');
    });
    Mail::assertSentCount(1);
    expect(ReportDelivery::query()->sole())
        ->status->toBe(ReportDeliveryStatus::Sent)
        ->attempts->toBe(1)
        ->sent_at->toEqual(wib('2026-12-15 07:01'));
});

it('retries a failing send with backoff, then marks it Failed and emails each active BI Lead once', function () {
    $delivery = ReportDelivery::factory()->of($this->scheduledReport)->pending()->create([
        'period_from' => '2026-12-14',
        'period_to' => '2026-12-14',
        'reference_time' => wib('2026-12-15 07:00'),
        'recipients' => [['id' => $this->manager->id, 'name' => $this->manager->name, 'email' => $this->manager->email]],
    ]);
    $job = new DeliverScheduledReport($delivery);

    expect($job->tries)->toBe(4)
        ->and($job->backoff())->toBe([60, 300, 900]);

    Mail::extend('failing', fn () => new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            throw new TransportException('Layanan email tidak tersedia');
        }

        public function __toString(): string
        {
            return 'failing';
        }
    });
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);

    $exception = null;
    foreach (range(1, $job->tries) as $try) {
        try {
            app()->call([$job, 'handle']);
        } catch (TransportException $caught) {
            $exception = $caught;
        }
    }

    expect($exception)->not->toBeNull()
        ->and($delivery->fresh())->status->toBe(ReportDeliveryStatus::Pending)->attempts->toBe(4);

    Mail::fake();
    $this->travelTo(wib('2026-12-15 07:21'));
    $job->failed($exception);
    $job->failed($exception);

    expect($delivery->fresh())
        ->status->toBe(ReportDeliveryStatus::Failed)
        ->attempts->toBe(4)
        ->error->toBe('Layanan email tidak tersedia')
        ->failed_at->toEqual(wib('2026-12-15 07:21'));
    foreach ($this->biLeads as $biLead) {
        Mail::assertSent(ReportDeliveryFailed::class, fn (ReportDeliveryFailed $mail): bool => $mail->hasTo($biLead->email)
            && $mail->hasSubject('[Laporan gagal] Penjualan harian Jabodetabek, Senin 14 Des 2026')
            && str_contains($mail->render(), 'Layanan email tidak tersedia'));
    }
    Mail::assertSentCount(2);
    Mail::assertNotSent(ScheduledReportMail::class);
});
