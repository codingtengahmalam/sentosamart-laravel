<?php

namespace App\Monitoring\Actions;

use App\Enums\ReportCoverageKind;
use App\Enums\ReportDeliveryStatus;
use App\Enums\ReportFrequency;
use App\Enums\StoreStatus;
use App\Jobs\DeliverScheduledReport;
use App\Models\ReportDelivery;
use App\Models\ScheduledReport;
use App\Models\User;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\Rules\ReportSchedule;
use Carbon\CarbonImmutable;

/**
 * "Kirim laporan terjadwal yang jatuh tempo": runs every active Scheduled Report due on the
 * Reference Time's Business Day (Rules\ReportSchedule). Each gets one Report Delivery per
 * period, recording its name, Coverage and active recipients as they are now, and a queued
 * job sends it. A period that already has a Report Delivery is skipped, so a repeated run
 * sends nothing. A Store Coverage's periods that start after its Store was deactivated are
 * not due: the Store is no longer monitored.
 */
class RunDueScheduledReports
{
    /**
     * @return list<DueReportResult> Daily, then weekly, then monthly Reports, each by id.
     */
    public function handle(CarbonImmutable $referenceTime): array
    {
        $day = BusinessDay::of($referenceTime);
        $results = [];

        foreach ($this->activeReports() as $report) {
            $period = ReportSchedule::duePeriod($report->frequency, $day);

            if ($period === null || $this->storeClosedBefore($report, $period['from'])) {
                continue;
            }

            $delivery = ReportDelivery::query()->createOrFirst([
                'scheduled_report_id' => $report->id,
                'period_from' => $period['from'],
                'period_to' => $period['to'],
            ], [
                'report_name' => $report->name,
                'frequency' => $report->frequency,
                'coverage_kind' => $report->coverage_kind,
                'region_id' => $report->region_id,
                'store_id' => $report->store_id,
                'reference_time' => $referenceTime,
                'recipients' => $report->recipients
                    ->filter(fn (User $user): bool => ! $user->isDisabled())
                    ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email])
                    ->values()
                    ->all(),
                'status' => ReportDeliveryStatus::Pending,
            ]);

            if ($delivery->wasRecentlyCreated) {
                DeliverScheduledReport::dispatch($delivery)->afterCommit();
            }

            $results[] = new DueReportResult($report, $delivery, skipped: ! $delivery->wasRecentlyCreated);
        }

        return $results;
    }

    /**
     * @return list<ScheduledReport>
     */
    private function activeReports(): array
    {
        $order = array_flip(array_map(fn (ReportFrequency $frequency): string => $frequency->value, ReportFrequency::cases()));

        return ScheduledReport::query()
            ->where('is_active', true)
            ->with(['store', 'recipients' => fn ($query) => $query->orderBy('name')->orderBy('users.id')])
            ->orderBy('id')
            ->get()
            ->sortBy(fn (ScheduledReport $report): int => $order[$report->frequency->value], SORT_NUMERIC)
            ->values()
            ->all();
    }

    private function storeClosedBefore(ScheduledReport $report, string $periodFrom): bool
    {
        $store = $report->coverage_kind === ReportCoverageKind::Store ? $report->store : null;

        return $store !== null
            && $store->status === StoreStatus::Deactivated
            && $store->deactivated_at !== null
            && $periodFrom > BusinessDay::of($store->deactivated_at);
    }
}
