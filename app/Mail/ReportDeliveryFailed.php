<?php

namespace App\Mail;

use App\Models\ReportDelivery;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * "Laporan gagal" to a BI Lead, in the Sentosa Mart theme: a Report Delivery failed on its
 * last try, so its recipients didn't get the period's Report. Sent once per delivery.
 */
class ReportDeliveryFailed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ReportDelivery $delivery) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Laporan gagal] {$this->delivery->report_name}, {$this->delivery->shortPeriodLabel()}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $delivery = $this->delivery;

        return new Content(
            markdown: 'mail.report-delivery-failed',
            with: [
                'title' => "{$delivery->report_name} gagal dikirim",
                'intro' => 'Sudah dicoba '.Format::integer($delivery->attempts).' kali. Penerima belum menerima laporan periode ini.',
                'rows' => [
                    'Periode' => $delivery->periodLabel(),
                    'Cakupan' => $delivery->coverage()->label(),
                    'Penerima' => Format::integer(count($delivery->recipients)).' orang',
                    'Penyebab' => $delivery->error ?? '–',
                ],
                'historyUrl' => route('report-deliveries.index'),
            ],
        );
    }
}
