<?php

namespace App\Services\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * An Admin gives a disabled user their access back.
 */
class EnableUser
{
    public function handle(User $admin, User $user): User
    {
        Gate::forUser($admin)->authorize('enable', $user);

        $user->forceFill(['disabled_at' => null])->save();

        return $user;
    }
}
