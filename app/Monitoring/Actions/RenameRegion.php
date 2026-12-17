<?php

namespace App\Monitoring\Actions;

use App\Concerns\LocationValidationRules;
use App\Models\Region;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * An Admin renames a Region so that names stay correct. Region names are unique.
 */
class RenameRegion
{
    use LocationValidationRules;

    public function handle(User $admin, Region $region, string $name): Region
    {
        Gate::forUser($admin)->authorize('manage-locations');

        $input = Validator::make(['name' => trim($name)], $this->regionRules($region), $this->regionMessages())->validate();

        $region->update(['name' => $input['name']]);

        return $region;
    }
}
