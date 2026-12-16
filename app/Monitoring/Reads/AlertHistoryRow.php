<?php

namespace App\Monitoring\Reads;

use App\Enums\AlertKind;
use App\Support\Format;
use Carbon\CarbonImmutable;

/**
 * One recorded Alert with its Store and recipients: a row of "Riwayat alert".
 */
final readonly class AlertHistoryRow
{
    /**
     * @param  CarbonImmutable  $occurredAt  The Reference Time that raised it.
     * @param  string|null  $productName  The product of a Stockout Alert.
     * @param  string  $recipients  Whom it was emailed to, by name ("Rina, Budi (gagal)"); empty when nobody receives it.
     * @param  bool|null  $recovered  Whether the Stockout or Late Period has ended; null for a Sales Drop Alert.
     * @param  CarbonImmutable|null  $lateSince  A Late Store Alert's last successful Pull before it was Late; null when never pulled.
     * @param  array<string, mixed>  $details  The figures its email showed.
     */
    public function __construct(
        public int $alertId,
        public AlertKind $kind,
        public CarbonImmutable $occurredAt,
        public int $storeId,
        public string $storeCode,
        public string $storeName,
        public string $regionName,
        public ?string $productName,
        public string $recipients,
        public ?bool $recovered,
        public ?CarbonImmutable $lateSince,
        public array $details,
    ) {}

    /**
     * From a record of AlertHistory::query(), e.g. while exporting.
     */
    public static function fromRecord(object $record): self
    {
        return new self(
            (int) $record->alert_id,
            AlertKind::from($record->kind),
            CarbonImmutable::parse($record->occurred_at),
            (int) $record->store_id,
            $record->store_code,
            $record->store_name,
            $record->region_name,
            $record->product_name,
            (string) $record->recipients,
            $record->recovered === null ? null : (bool) $record->recovered,
            $record->late_since === null ? null : CarbonImmutable::parse($record->late_since),
            json_decode((string) $record->details, true) ?: [],
        );
    }

    /**
     * What happened, in one line ("Kejadian"): "Minyak goreng 2 L habis", "Penjualan ▼ 24,0%
     * dari rata-rata Selasa", "Tidak ada data baru sejak 14 Des 2026 09.00 WIB".
     */
    public function headline(): string
    {
        return match ($this->kind) {
            AlertKind::Stockout => ($this->productName ?? 'Produk').' habis',
            AlertKind::SalesDrop => isset($this->details['changePercent'])
                ? 'Penjualan '.Format::delta((float) $this->details['changePercent']).' dari rata-rata '.Format::weekday($this->occurredAt)
                : 'Penjualan turun',
            AlertKind::LateStore => $this->lateSince === null
                ? 'Data toko belum pernah lengkap'
                : 'Tidak ada data baru sejak '.Format::date($this->lateSince).' '.Format::time($this->lateSince),
        };
    }

    /**
     * "Aktif" while the Stockout or Late Period is open, "Pulih" after; empty for Sales Drop.
     */
    public function statusLabel(): string
    {
        return match ($this->recovered) {
            true => 'Pulih',
            false => 'Aktif',
            null => '',
        };
    }
}
