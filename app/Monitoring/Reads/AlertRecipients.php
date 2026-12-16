<?php

namespace App\Monitoring\Reads;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Who receives an Alert by email. Disabled users receive nothing. Every Role sees every Store
 * (ADR 0007): the Assigned Region decides only which Alerts a Regional Manager receives.
 */
class AlertRecipients
{
    /**
     * Every active Regional Manager whose Assigned Region is this Region (several, one or
     * none), by name: the recipients of Stockout and Sales Drop Alerts.
     *
     * @return Collection<int, User>
     */
    public function regionalManagersOf(int $regionId): Collection
    {
        return User::query()
            ->where('role', Role::RegionalManager)
            ->where('assigned_region_id', $regionId)
            ->whereNull('disabled_at')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Every active BI Lead, by name: the recipients of Late Store Alerts.
     *
     * @return Collection<int, User>
     */
    public function biLeads(): Collection
    {
        return User::query()
            ->where('role', Role::BiLead)
            ->whereNull('disabled_at')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }
}
