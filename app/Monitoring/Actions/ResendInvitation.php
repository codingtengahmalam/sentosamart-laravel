<?php

namespace App\Monitoring\Actions;

use App\Mail\UserInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

/**
 * An Admin sends a user a fresh invite, for example when the first one expired or got lost.
 * It is the same email as on creation, with a new set-password link that replaces the old one.
 * A disabled user gets nothing until they are enabled again.
 */
class ResendInvitation
{
    public function handle(User $admin, User $user): void
    {
        Gate::forUser($admin)->authorize('resendInvitation', $user);

        Mail::to($user)->send(UserInvitation::for($user));
    }
}
