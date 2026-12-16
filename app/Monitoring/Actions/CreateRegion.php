<?php

namespace App\Monitoring\Actions;

use App\Concerns\LocationValidationRules;
use App\Models\Region;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * An Admin creates a Region so that Stores can be grouped. Region names are unique.
 */
class CreateRegion
{
    use LocationValidationRules;

    public function handle(User $admin, string $name): Region
    {
        Gate::forUser($admin)->authorize('manage-locations');

        $input = Validator::make(['name' => trim($name)], $this->regionRules(), $this->regionMessages())->validate();

        return Region::query()->create(['name' => $input['name']]);
    }
}
