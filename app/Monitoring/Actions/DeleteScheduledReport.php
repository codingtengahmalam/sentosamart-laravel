<?php

namespace App\Monitoring\Actions;

use App\Models\ScheduledReport;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * A BI Lead deletes a Scheduled Report: it is never run again. Its Report Deliveries stay in
 * the history, under the name it had.
 */
class DeleteScheduledReport
{
    public function handle(User $biLead, ScheduledReport $report): void
    {
        Gate::forUser($biLead)->authorize('manage-scheduled-reports');

        $report->delete();
    }
}
