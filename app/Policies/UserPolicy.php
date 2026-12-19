<?php

namespace App\Policies;

use App\Models\User;

/**
 * Only the Admin manages users (spec #15). An Admin can't change their own Role or disable
 * themselves, so the app never loses its last way in by accident.
 */
class UserPolicy
{
    /**
     * Determine whether the user can list every user (Pengguna).
     */
    public function viewAny(User $user): bool
    {
        return $user->can('manage-users');
    }

    /**
     * Determine whether the user can create users.
     */
    public function create(User $user): bool
    {
        return $user->can('manage-users');
    }

    /**
     * Determine whether the user can change the target's Role and assignment.
     */
    public function changeRole(User $user, User $target): bool
    {
        return $user->can('manage-users') && $user->isNot($target);
    }

    /**
     * Determine whether the user can disable the target.
     */
    public function disable(User $user, User $target): bool
    {
        return $user->can('manage-users') && $user->isNot($target);
    }

    /**
     * Determine whether the user can give a disabled target their access back.
     */
    public function enable(User $user, User $target): bool
    {
        return $user->can('manage-users');
    }

    /**
     * Determine whether the user can set the target's password. Their own is changed under
     * Settings, where the current password is asked first.
     */
    public function setPassword(User $user, User $target): bool
    {
        return $user->can('manage-users') && $user->isNot($target);
    }

    /**
     * Determine whether the user can send the target a fresh invite. A disabled target can't
     * set a password they couldn't use.
     */
    public function resendInvitation(User $user, User $target): bool
    {
        return $user->can('manage-users') && ! $target->isDisabled();
    }
}
