<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state: an active BI Analyst, the Role with no assignment.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'role' => Role::BiAnalyst,
            'assigned_region_id' => null,
            'assigned_store_id' => null,
            'disabled_at' => null,
            'last_visited_at' => null,
        ];
    }

    /**
     * A user with the given Role, with an Assigned Region or Store when the Role needs one.
     */
    public function withRole(Role $role): static
    {
        return match ($role) {
            Role::Admin => $this->admin(),
            Role::BiLead => $this->biLead(),
            Role::BiAnalyst => $this->biAnalyst(),
            Role::RegionalManager => $this->regionalManager(),
            Role::StoreManager => $this->storeManager(),
        };
    }

    /**
     * Manages users, Regions and Stores and uses Kontrol demo.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => Role::Admin]);
    }

    /**
     * Manages Scheduled Reports and receives Late Store Alerts.
     */
    public function biLead(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => Role::BiLead]);
    }

    /**
     * Uses dashboards, drill-downs, PDF Reports and exports.
     */
    public function biAnalyst(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => Role::BiAnalyst]);
    }

    /**
     * Receives Stockout and Sales Drop Alerts for the Stores of the Assigned Region.
     */
    public function regionalManager(?Region $assignedRegion = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => Role::RegionalManager,
            'assigned_region_id' => $assignedRegion ?? Region::factory(),
            'assigned_store_id' => null,
        ]);
    }

    /**
     * Starts the dashboards from the Assigned Store.
     */
    public function storeManager(?Store $assignedStore = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => Role::StoreManager,
            'assigned_region_id' => null,
            'assigned_store_id' => $assignedStore ?? Store::factory(),
        ]);
    }

    /**
     * A user an Admin has disabled: they can no longer log in.
     */
    public function disabled(): static
    {
        return $this->state(fn (array $attributes): array => ['disabled_at' => now()]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
