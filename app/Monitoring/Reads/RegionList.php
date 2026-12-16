<?php

namespace App\Monitoring\Reads;

use App\Models\Region;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every Region by name, with its number of Stores (Deactivated ones included).
 */
class RegionList
{
    /**
     * @return Collection<int, Region> Each with `stores_count`.
     */
    public function handle(): Collection
    {
        return Region::query()->withCount('stores')->orderBy('name')->get();
    }
}
