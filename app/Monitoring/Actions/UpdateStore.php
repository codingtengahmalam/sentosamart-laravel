<?php

namespace App\Monitoring\Actions;

use App\Concerns\LocationValidationRules;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * An Admin edits a Store's name, address and Store System connection. The access token is
 * write-only: a blank token keeps the saved one, so a form never needs to show it. The code
 * and the Region don't change here (see ChangeStoreRegion).
 */
class UpdateStore
{
    use LocationValidationRules;

    public function handle(
        User $admin,
        Store $store,
        string $name,
        string $address,
        string $storeSystemUrl,
        ?string $accessToken = null,
    ): Store {
        Gate::forUser($admin)->authorize('manage-locations');

        $input = Validator::make([
            'name' => trim($name),
            'address' => trim($address),
            'store_system_url' => trim($storeSystemUrl),
            'access_token' => $accessToken === null ? null : trim($accessToken),
        ], $this->storeUpdateRules(), $this->storeMessages())->validate();

        if (blank($input['access_token'] ?? null)) {
            unset($input['access_token']);
        }

        $store->update($input);

        return $store;
    }
}
