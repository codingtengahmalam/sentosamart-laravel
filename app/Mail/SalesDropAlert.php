<?php

namespace App\Mail;

use App\Enums\AlertKind;
use App\Models\Alert;
use App\Models\User;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The Sales Drop Alert email ("Penjualan turun") to one Regional Manager of the Store's Region,
 * in the Sentosa Mart theme: today's Net Sales so far, the average up to the same time on the
 * weekday baseline, the change, and a link to the Store's sales. Sent once per Store per day.
 */
class SalesDropAlert extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Alert $alert, public User $recipient) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Penjualan turun] {$this->alert->store->name} {$this->change()} hari ini",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $store = $this->alert->store;
        $details = $this->alert->details;
        $time = Format::time($this->alert->occurred_at);
        $weekday = Format::weekday($this->alert->occurred_at);

        return new Content(
            markdown: 'mail.sales-drop-alert',
            with: [
                'badge' => AlertKind::SalesDrop->label(),
                'title' => "Penjualan {$store->name} turun hari ini",
                'intro' => 'Dibanding rata-rata '.count($details['baselineDays'] ?? [])." hari {$weekday} terakhir yang datanya lengkap, sampai jam yang sama.",
                'rows' => [
                    "Penjualan sampai {$time}" => Format::rupiah((int) ($details['netSales'] ?? 0)),
                    "Rata-rata {$weekday} sampai {$time}" => Format::rupiah((int) ($details['baselineAverage'] ?? 0)),
                    'Perubahan' => $this->change(),
                    'Wilayah' => $store->region->name,
                ],
                // TODO: route() to the Penjualan page once it exists; until then its address is configured.
                'salesPageUrl' => config('monitoring.links.sales_page').'?'.http_build_query(['toko' => $store->id]),
            ],
        );
    }

    /**
     * The change against the baseline average: "▼ 20,0%".
     */
    private function change(): string
    {
        return Format::delta((float) ($this->alert->details['changePercent'] ?? 0));
    }
}
