<?php

namespace App\Monitoring\Actions;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;

/**
 * An Admin takes a user's access away, for example when they leave. The user can no longer
 * log in and is logged out on their next request. An Admin can't disable themselves.
 */
class DisableUser
{
    /**
     * @param  CarbonImmutable  $disabledAt  The Reference Time of the Admin's decision.
     */
    public function handle(User $admin, User $user, CarbonImmutable $disabledAt): User
    {
        Gate::forUser($admin)->authorize('disable', $user);

        if (! $user->isDisabled()) {
            $user->forceFill(['disabled_at' => $disabledAt])->save();
        }

        return $user;
    }
}
