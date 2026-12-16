<?php

namespace App\Monitoring\Actions;

use App\Concerns\LocationValidationRules;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * An Admin adds a Store with its Store System address and access token. It is a Not Connected
 * Store until its first successful Pull, and the scheduler pulls it like every active Store.
 * The access token is stored encrypted and never read back.
 */
class AddStore
{
    use LocationValidationRules;

    public function handle(
        User $admin,
        string $name,
        string $address,
        string $code,
        string $storeSystemUrl,
        string $accessToken,
        ?int $regionId,
    ): Store {
        Gate::forUser($admin)->authorize('manage-locations');

        $input = Validator::make([
            'code' => Str::upper(trim($code)),
            'name' => trim($name),
            'address' => trim($address),
            'store_system_url' => trim($storeSystemUrl),
            'access_token' => trim($accessToken),
            'region_id' => $regionId,
        ], $this->newStoreRules(), $this->storeMessages())->validate();

        return Store::query()->create($input);
    }
}
