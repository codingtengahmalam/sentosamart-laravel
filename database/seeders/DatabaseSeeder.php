<?php

namespace Database\Seeders;

use App\Models\User;
use App\Monitoring\Actions\SeedDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Safe to run more than once.
     */
    public function run(SeedDemoData $seedDemoData): void
    {
        $seedDemoData->handle(
            simulatorBaseUrl: config('monitoring.simulator.base_url'),
            simulatorAccessToken: config('monitoring.simulator.access_token'),
        );

        if (User::query()->where('email', 'test@example.com')->doesntExist()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }
    }
}
