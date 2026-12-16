<?php

namespace App\Monitoring\Reads;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every user by name, with their Assigned Region or Store, for Pengguna. Disabled users are
 * listed too, so an Admin can enable them again.
 */
class UserList
{
    /**
     * @return Collection<int, User>
     */
    public function handle(): Collection
    {
        return User::query()
            ->with(['assignedRegion:id,name', 'assignedStore:id,code,name'])
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }
}
