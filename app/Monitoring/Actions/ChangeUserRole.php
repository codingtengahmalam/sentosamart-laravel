<?php

namespace App\Monitoring\Actions;

use App\Concerns\RoleAssignmentValidationRules;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * An Admin moves a user to another Role and assignment, for example a reassigned Regional
 * Manager. An assignment the new Role can't have is cleared. An Admin can't change their own
 * Role.
 */
class ChangeUserRole
{
    use RoleAssignmentValidationRules;

    /**
     * @param  Role|string  $role  A Role or its value, as a form sent it; any other value is a validation error on `role`.
     */
    public function handle(
        User $admin,
        User $user,
        Role|string $role,
        ?int $assignedRegionId = null,
        ?int $assignedStoreId = null,
    ): User {
        Gate::forUser($admin)->authorize('changeRole', $user);

        $input = Validator::make([
            'role' => $role instanceof Role ? $role->value : $role,
            'assigned_region_id' => $assignedRegionId,
            'assigned_store_id' => $assignedStoreId,
        ], $this->roleAssignmentRules(), $this->roleAssignmentMessages())->validate();

        $user->forceFill([
            'role' => Role::from($input['role']),
            'assigned_region_id' => $input['assigned_region_id'],
            'assigned_store_id' => $input['assigned_store_id'],
        ])->save();

        return $user;
    }
}
