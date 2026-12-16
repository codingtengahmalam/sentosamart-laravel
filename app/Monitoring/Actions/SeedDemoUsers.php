<?php

namespace App\Monitoring\Actions;

use App\Enums\Role;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Seeds one demo user per Role at a Resend test address, all with the given password and no
 * invite. The Regional Manager gets the first Region and the Store Manager the first Store, so
 * run it after SeedDemoData. Safe to run more than once: existing users are left as they are.
 */
class SeedDemoUsers
{
    /**
     * @var array<string, array{name: string, role: Role}>
     */
    private const array USERS = [
        'delivered+admin@resend.dev' => ['name' => 'Putu Wirawan', 'role' => Role::Admin],
        'delivered+bilead@resend.dev' => ['name' => 'Dewi Lestari', 'role' => Role::BiLead],
        'delivered+bianalyst@resend.dev' => ['name' => 'Rina Anggraini', 'role' => Role::BiAnalyst],
        'delivered+regionalmanager@resend.dev' => ['name' => 'Yohana Simatupang', 'role' => Role::RegionalManager],
        'delivered+storemanager@resend.dev' => ['name' => 'Fajar Nugroho', 'role' => Role::StoreManager],
    ];

    public function handle(string $password): void
    {
        DB::transaction(function () use ($password): void {
            $firstRegionId = Region::query()->orderBy('id')->value('id');
            $firstStoreId = Store::query()->orderBy('id')->value('id');

            foreach (self::USERS as $email => $demoUser) {
                if (User::query()->where('email', $email)->exists()) {
                    continue;
                }

                $user = new User(['name' => $demoUser['name'], 'email' => $email, 'password' => $password]);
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
