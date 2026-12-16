<?php

namespace App\Monitoring\Actions;

use App\Enums\StoreStatus;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * An Admin moves a Store to another Region, only while it is a Not Connected Store: from its
 * first successful Pull on, the Region is locked so past sales are never regrouped (ADR 0002).
 * The move is checked in the same statement that makes it, so a first Pull that succeeds in
 * the meantime still wins.
 */
class ChangeStoreRegion
{
    public function handle(User $admin, Store $store, int $regionId): Store
    {
        Gate::forUser($admin)->authorize('manage-locations');

        Validator::make(
            ['region_id' => $regionId],
            ['region_id' => ['required', 'integer', Rule::exists(Region::class, 'id')]],
            ['region_id.exists' => 'Wilayah tidak ditemukan.'],
        )->validate();

        $moved = Store::query()
            ->whereKey($store->id)
            ->where('status', StoreStatus::NotConnected)
            ->whereNull('connected_at')
            ->update(['region_id' => $regionId]) > 0;

        if (! $moved) {
            throw ValidationException::withMessages([
                'region_id' => 'Wilayah hanya bisa diubah selama toko belum terhubung. Setelah tarikan pertama, wilayah terkunci.',
            ]);
        }

        return $store->refresh();
    }
}
