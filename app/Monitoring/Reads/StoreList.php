<?php

namespace App\Monitoring\Reads;

use App\Models\Store;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every Store by code, with its Region, status and Store System address. The access token is
 * write-only: it is not even loaded, so it can't leak from a row.
 */
class StoreList
{
    /**
     * @return Collection<int, Store>
     */
    public function handle(): Collection
    {
        return Store::query()
            ->select([
                'id', 'code', 'name', 'address', 'region_id', 'status', 'store_system_url',
                'connected_at', 'deactivated_at', 'last_sales_pull_at', 'last_stock_pull_at',
                'last_members_pull_at', 'created_at', 'updated_at',
            ])
            ->with('region')
            ->orderBy('code')
            ->get();
    }
}
