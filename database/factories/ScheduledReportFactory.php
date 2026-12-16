<?php

namespace Database\Factories;

use App\Enums\ReportCoverageKind;
use App\Enums\ReportFrequency;
use App\Models\Region;
use App\Models\ScheduledReport;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active daily Scheduled Report of every Store, without recipients: add them with
 * `hasAttached(User::factory(), relationship: 'recipients')` or `withRecipients()`.
 *
 * @extends Factory<ScheduledReport>
 */
class ScheduledReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Laporan '.fake()->unique()->words(2, true),
            'frequency' => ReportFrequency::Daily,
            'coverage_kind' => ReportCoverageKind::AllStores,
            'region_id' => null,
            'store_id' => null,
            'created_by' => null,
            'is_active' => true,
        ];
    }

    public function frequency(ReportFrequency $frequency): static
    {
        return $this->state(fn (): array => ['frequency' => $frequency]);
    }

    public function forRegion(Region $region): static
    {
        return $this->state(fn (): array => ['coverage_kind' => ReportCoverageKind::Region, 'region_id' => $region->id, 'store_id' => null]);
    }

    public function forStore(Store $store): static
    {
        return $this->state(fn (): array => ['coverage_kind' => ReportCoverageKind::Store, 'region_id' => null, 'store_id' => $store->id]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    /**
     * @param  iterable<User>  $users
     */
    public function withRecipients(iterable $users): static
    {
        return $this->afterCreating(fn (ScheduledReport $report) => $report->recipients()->attach(collect($users)->pluck('id')->all()));
    }
}
