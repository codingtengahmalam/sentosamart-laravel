<?php

namespace App\Monitoring\Actions;

use App\Concerns\ProfileValidationRules;
use App\Concerns\RoleAssignmentValidationRules;
use App\Enums\Role;
use App\Mail\UserInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * An Admin creates a user with one Role and its assignment. The user then gets the invite: a
 * link through the password-reset flow to set their own password, so nobody else ever knows
 * it. Nothing is created when the invite can't be sent, so the Admin can simply try again.
 */
class CreateUser
{
    use ProfileValidationRules, RoleAssignmentValidationRules;

    /**
     * @param  Role|string  $role  A Role or its value, as a form sent it; any other value is a validation error on `role`.
     */
    public function handle(
        User $admin,
        string $name,
        string $email,
        Role|string $role,
        ?int $assignedRegionId = null,
        ?int $assignedStoreId = null,
    ): User {
        Gate::forUser($admin)->authorize('create', User::class);

        $input = Validator::make([
            'name' => trim($name),
            'email' => Str::lower(trim($email)),
            'role' => $role instanceof Role ? $role->value : $role,
            'assigned_region_id' => $assignedRegionId,
            'assigned_store_id' => $assignedStoreId,
        ], [
            ...$this->profileRules(),
            ...$this->roleAssignmentRules(),
        ], $this->roleAssignmentMessages())->validate();

        $role = Role::from($input['role']);

        return DB::transaction(function () use ($input, $role): User {
            $user = new User([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => Str::random(64),
            ]);
            $user->forceFill([
                'role' => $role,
                'assigned_region_id' => $input['assigned_region_id'],
                'assigned_store_id' => $input['assigned_store_id'],
            ])->save();

            Mail::to($user)->send(UserInvitation::for($user));

            return $user;
        });
    }
}
