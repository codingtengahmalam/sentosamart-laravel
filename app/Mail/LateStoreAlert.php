<?php

namespace App\Mail;

use App\Enums\AlertKind;
use App\Models\Alert;
use App\Models\User;
use App\Monitoring\Rules\BusinessDay;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The Late Store Alert email ("Data telat") to one BI Lead, in the Sentosa Mart theme: which
 * Store's data is more than 2 hours late, since when, how many Pulls failed since then and
 * why, and a link to the Store data status page. Sent once per Late Period; no recovery email.
 */
class LateStoreAlert extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Alert $alert, public User $recipient) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Data telat] {$this->alert->store->name} tidak bisa ditarik sejak {$this->sinceText()}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $store = $this->alert->store;
        $details = $this->alert->details;

        return new Content(
            markdown: 'mail.late-store-alert',
            with: [
                'badge' => AlertKind::LateStore->label(),
                'title' => "Data {$store->name} telat lebih dari 2 jam",
                'intro' => 'Angka toko ini di dashboard dan laporan belum lengkap.',
                'rows' => [
                    'Tarikan terakhir berhasil' => ($details['lastSuccessAt'] ?? null) === null ? 'Belum lengkap' : $this->sinceText(),
                    'Percobaan gagal' => Format::integer((int) ($details['failedAttempts'] ?? 0)).' kali',
                    'Penyebab' => $details['cause'] ?? 'Belum ada tarikan baru',
                    'Wilayah' => $store->region->name,
                ],
                // TODO: route() to the Status data toko page once it exists; until then its address is configured.
                'dataStatusPageUrl' => config('monitoring.links.data_status_page'),
            ],
        );
    }

    /**
     * Since when the data is missing: the time ("10.00 WIB") on the Alert's Business Day, or
     * the date and time before it.
     */
    private function sinceText(): string
    {
        $since = CarbonImmutable::parse($this->alert->details['since'] ?? $this->alert->occurred_at);

        if (BusinessDay::of($since) === BusinessDay::of($this->alert->occurred_at)) {
            return Format::time($since);
        }

        return Format::date($since).' '.Format::time($since);
    }
}
