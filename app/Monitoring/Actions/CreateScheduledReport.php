<?php

namespace App\Monitoring\Actions;

use App\Concerns\ScheduledReportValidationRules;
use App\Enums\ReportCoverageKind;
use App\Enums\ReportFrequency;
use App\Models\ScheduledReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * A BI Lead sets up a Scheduled Report: daily, weekly or monthly, for any Report Coverage,
 * emailed to any active users. It is active at once; the next run it is due in sends it.
 */
class CreateScheduledReport
{
    use ScheduledReportValidationRules;

    /**
     * @param  list<int>  $recipientIds
     */
    public function handle(
        User $biLead,
        string $name,
        ReportFrequency $frequency,
        ReportCoverageKind $coverageKind,
        ?int $regionId,
        ?int $storeId,
        array $recipientIds,
        bool $active = true,
    ): ScheduledReport {
        Gate::forUser($biLead)->authorize('manage-scheduled-reports');

        $input = Validator::make([
            'name' => trim($name),
            'frequency' => $frequency->value,
            'coverage_kind' => $coverageKind->value,
            'region_id' => $regionId,
            'store_id' => $storeId,
            'recipient_ids' => array_values($recipientIds),
        ], $this->scheduledReportRules(), $this->scheduledReportMessages())->validate();

        return DB::transaction(function () use ($input, $biLead, $active): ScheduledReport {
            $report = ScheduledReport::query()->create([
                'name' => $input['name'],
                'frequency' => $input['frequency'],
                'coverage_kind' => $input['coverage_kind'],
                'region_id' => $input['region_id'],
                'store_id' => $input['store_id'],
                'created_by' => $biLead->id,
                'is_active' => $active,
            ]);
            $report->recipients()->sync($input['recipient_ids']);

            return $report;
        });
    }
}
