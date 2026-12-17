<?php

namespace App\Monitoring\Reads;

use App\Models\ScheduledReport;
use Illuminate\Database\Eloquent\Collection;

/**
 * "Laporan terjadwal": every Scheduled Report, by name, with its Region or Store and its
 * recipients by name.
 */
class ScheduledReportList
{
    /**
     * @return Collection<int, ScheduledReport>
     */
    public function handle(): Collection
    {
        return ScheduledReport::query()
            ->with(['region', 'store', 'recipients' => fn ($query) => $query->orderBy('name')->orderBy('users.id')])
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }
}
