<?php

namespace Database\Seeders;

use App\Monitoring\Actions\SeedDemoData;
use App\Monitoring\Actions\SeedDemoUsers;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Safe to run more than once.
     */
    public function run(SeedDemoData $seedDemoData, SeedDemoUsers $seedDemoUsers): void
    {
        $seedDemoData->handle(
            simulatorBaseUrl: config('monitoring.simulator.base_url'),
            simulatorAccessToken: config('monitoring.simulator.access_token'),
        );

        $seedDemoUsers->handle(
            password: config('monitoring.seed_user_password'),
        );
    }
}
