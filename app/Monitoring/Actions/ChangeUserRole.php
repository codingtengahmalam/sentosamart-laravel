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

    public function handle(
        User $admin,
        User $user,
        Role $role,
        ?int $assignedRegionId = null,
        ?int $assignedStoreId = null,
    ): User {
        Gate::forUser($admin)->authorize('changeRole', $user);

        $input = Validator::make([
            'role' => $role->value,
            'assigned_region_id' => $assignedRegionId,
            'assigned_store_id' => $assignedStoreId,
        ], $this->roleAssignmentRules(), $this->roleAssignmentMessages())->validate();

        $user->forceFill([
            'role' => $role,
            'assigned_region_id' => $input['assigned_region_id'],
            'assigned_store_id' => $input['assigned_store_id'],
        ])->save();

        return $user;
    }
}
