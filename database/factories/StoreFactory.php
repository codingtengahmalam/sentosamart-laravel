<?php

namespace Database\Factories;

use App\Enums\StoreStatus;
use App\Models\Region;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Store>
 */
class StoreFactory extends Factory
{
    /**
     * Define the model's default state: a Not Connected Store.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('???-##'),
            'name' => 'Sentosa Mart '.fake()->city(),
            'address' => fake()->streetAddress(),
            'region_id' => Region::factory(),
            'status' => StoreStatus::NotConnected,
            'store_system_url' => fake()->url(),
            'access_token' => Str::random(40),
            'connected_at' => null,
            'deactivated_at' => null,
        ];
    }

    /**
     * A Store whose first successful Pull has happened, so its Region is locked.
     */
    public function connected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StoreStatus::Connected,
            'connected_at' => now(),
        ]);
    }

    /**
     * A closed Store: no longer monitored, history kept.
     */
    public function deactivated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StoreStatus::Deactivated,
            'deactivated_at' => now(),
        ]);
    }
}
