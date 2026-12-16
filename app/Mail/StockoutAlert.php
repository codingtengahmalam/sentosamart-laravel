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
 * The Stockout Alert email ("Stok habis") to one Regional Manager of the Store's Region, in the
 * Sentosa Mart theme: which product ran out where and when, the units sold today and on an
 * average same weekday, and a link to the Store's stock.
 */
class StockoutAlert extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Alert $alert, public User $recipient) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Stok habis] {$this->alert->product->name} di {$this->alert->store->name}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $store = $this->alert->store;
        $soldToday = (int) ($this->alert->details['soldToday'] ?? 0);
        $weekdayAverage = $this->alert->details['weekdayAverage'] ?? null;

        $rows = [
            'Toko' => $store->name,
            'Wilayah' => $store->region->name,
            'Terjual hari ini' => Format::integer($soldToday),
        ];

        if ($weekdayAverage !== null) {
            $rows['Rata-rata terjual per '.Format::weekday($this->alert->occurred_at)] = Format::integer((int) $weekdayAverage);
        }

        return new Content(
            markdown: 'mail.stockout-alert',
            with: [
                'badge' => AlertKind::Stockout->label(),
                'title' => "{$this->alert->product->name} habis di {$store->name}",
                'intro' => 'Stok menyentuh nol pukul '.Format::time($this->alert->occurred_at).'.',
                'rows' => $rows,
                // TODO: route() to the Stok page once it exists; until then its address is configured.
                'stockPageUrl' => config('monitoring.links.stock_page').'?'.http_build_query(['toko' => $store->id]),
            ],
        );
    }
}
