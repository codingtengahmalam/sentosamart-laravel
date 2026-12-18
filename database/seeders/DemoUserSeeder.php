<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds one demo user per Role at `{role}@example.com`, all with the password `password` and no
 * invite. The Regional Manager gets the first Region and the Store Manager the first
 * Store, so run it after DemoDataSeeder. Safe to run more than once: existing users are left as
 * they are.
 */
class DemoUserSeeder extends Seeder
{
    private const string PASSWORD = 'password';

    /**
     * @var array<string, array{name: string, role: Role}>
     */
    private const array USERS = [
        'admin@example.com' => ['name' => 'Putu Wirawan', 'role' => Role::Admin],
        'bi_lead@example.com' => ['name' => 'Dewi Lestari', 'role' => Role::BiLead],
        'bi_analyst@example.com' => ['name' => 'Rina Anggraini', 'role' => Role::BiAnalyst],
        'regional_manager@example.com' => ['name' => 'Yohana Simatupang', 'role' => Role::RegionalManager],
        'store_manager@example.com' => ['name' => 'Fajar Nugroho', 'role' => Role::StoreManager],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $firstRegionId = Region::query()->orderBy('id')->value('id');
            $firstStoreId = Store::query()->orderBy('id')->value('id');

            foreach (self::USERS as $email => $demoUser) {
                if (User::query()->where('email', $email)->exists()) {
                    continue;
                }

                $user = new User(['name' => $demoUser['name'], 'email' => $email, 'password' => self::PASSWORD]);
                $user->forceFill([
                    'email_verified_at' => now(),
                    'role' => $demoUser['role'],
                    'assigned_region_id' => $demoUser['role'] === Role::RegionalManager ? $firstRegionId : null,
                    'assigned_store_id' => $demoUser['role'] === Role::StoreManager ? $firstStoreId : null,
                ])->save();
            }
        });
    }
}
