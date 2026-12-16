<?php

namespace App\Concerns;

use App\Enums\Role;
use App\Models\Region;
use App\Models\Store;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * A Regional Manager has exactly an Assigned Region and no Store, a Store Manager exactly an
 * Assigned Store and no Region, and every other Role has neither (ADR 0007).
 */
trait RoleAssignmentValidationRules
{
    /**
     * Get the validation rules for a Role and its assignment.
     *
     * @return array<string, array<int, ValidationRule|string|object>>
     */
    protected function roleAssignmentRules(): array
    {
        return [
            'role' => ['required', Rule::enum(Role::class)],
            'assigned_region_id' => [
                'nullable',
                'integer',
                'required_if:role,'.Role::RegionalManager->value,
                'prohibited_unless:role,'.Role::RegionalManager->value,
                Rule::exists(Region::class, 'id'),
            ],
            'assigned_store_id' => [
                'nullable',
                'integer',
                'required_if:role,'.Role::StoreManager->value,
                'prohibited_unless:role,'.Role::StoreManager->value,
                Rule::exists(Store::class, 'id'),
            ],
        ];
    }

    /**
     * Get the messages shown when a Role and its assignment don't fit together.
     *
     * @return array<string, string>
     */
    protected function roleAssignmentMessages(): array
    {
        return [
            'assigned_region_id.required_if' => 'Pilih wilayah untuk Regional Manager.',
            'assigned_region_id.prohibited_unless' => 'Hanya Regional Manager yang punya wilayah.',
            'assigned_region_id.exists' => 'Wilayah tidak ditemukan.',
            'assigned_store_id.required_if' => 'Pilih toko untuk Store Manager.',
            'assigned_store_id.prohibited_unless' => 'Hanya Store Manager yang punya toko.',
            'assigned_store_id.exists' => 'Toko tidak ditemukan.',
        ];
    }
}
