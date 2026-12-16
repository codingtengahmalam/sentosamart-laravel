<?php

namespace Database\Factories;

use App\Enums\ReportCoverageKind;
use App\Enums\ReportDeliveryStatus;
use App\Enums\ReportFrequency;
use App\Models\ReportDelivery;
use App\Models\ScheduledReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A sent Report Delivery of a daily Report of every Store, for 13 December 2026, run at 07:00
 * WIB the day after.
 *
 * @extends Factory<ReportDelivery>
 */
class ReportDeliveryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $referenceTime = CarbonImmutable::parse('2026-12-14 07:00', 'Asia/Jakarta');

        return [
            'scheduled_report_id' => null,
            'report_name' => 'Laporan '.fake()->words(2, true),
            'frequency' => ReportFrequency::Daily,
            'coverage_kind' => ReportCoverageKind::AllStores,
            'period_from' => '2026-12-13',
            'period_to' => '2026-12-13',
            'reference_time' => $referenceTime,
            'recipients' => [['id' => 1, 'name' => 'Dewi Lestari', 'email' => 'delivered+bilead@resend.dev']],
            'status' => ReportDeliveryStatus::Sent,
            'attempts' => 1,
            'sent_at' => $referenceTime->addMinute(),
        ];
    }

    /**
     * Of a Scheduled Report, with its name, frequency and Coverage.
     */
    public function of(ScheduledReport $report): static
    {
        return $this->state(fn (): array => [
            'scheduled_report_id' => $report->id,
            'report_name' => $report->name,
            'frequency' => $report->frequency,
            'coverage_kind' => $report->coverage_kind,
            'region_id' => $report->region_id,
            'store_id' => $report->store_id,
        ]);
    }

    public function failed(string $error = 'Layanan email tidak tersedia'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReportDeliveryStatus::Failed,
            'attempts' => 4,
            'error' => $error,
            'sent_at' => null,
            'failed_at' => CarbonImmutable::parse($attributes['reference_time'])->addMinutes(21),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => ReportDeliveryStatus::Pending, 'attempts' => 0, 'sent_at' => null]);
    }
}
