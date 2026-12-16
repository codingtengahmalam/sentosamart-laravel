<?php

use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\AddStore;
use App\Monitoring\Actions\ChangeStoreRegion;
use App\Monitoring\Actions\CreateRegion;
use App\Monitoring\Actions\DeactivateStore;
use App\Monitoring\Actions\RenameRegion;
use App\Monitoring\Actions\UpdateStore;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

test('only an active admin may manage regions and stores', function (Closure $makeUser, Closure $action) {
    $user = $makeUser();
    $region = Region::factory()->create(['name' => 'Jawa Timur']);
    $otherRegion = Region::factory()->create(['name' => 'Jawa Barat']);
    $store = Store::factory()->for($region)->create(['code' => 'JTM-01']);
    $before = [DB::table('regions')->orderBy('id')->get(), DB::table('stores')->orderBy('id')->get()];

    expect(fn () => $action($user, $region, $otherRegion, $store))->toThrow(AuthorizationException::class);

    expect([DB::table('regions')->orderBy('id')->get(), DB::table('stores')->orderBy('id')->get()])->toEqual($before);
})->with([
    'a BI Lead' => fn () => User::factory()->biLead()->create(),
    'a BI Analyst' => fn () => User::factory()->biAnalyst()->create(),
    'a Regional Manager' => fn () => User::factory()->regionalManager()->create(),
    'a Store Manager' => fn () => User::factory()->storeManager()->create(),
    'a disabled Admin' => fn () => User::factory()->admin()->disabled()->create(),
])->with([
    'create a Region' => fn (User $user) => app(CreateRegion::class)->handle($user, 'Bali'),
    'rename a Region' => fn (User $user, Region $region) => app(RenameRegion::class)->handle($user, $region, 'Bali'),
    'add a Store' => fn (User $user, Region $region) => app(AddStore::class)->handle($user, 'Sentosa Mart Kediri', 'Jl. Dhoho No. 5, Kediri', 'JTM-04', 'https://kediri.toko.example/api', 'rahasia-kediri', $region->id),
    'edit a Store' => fn (User $user, Region $region, Region $otherRegion, Store $store) => app(UpdateStore::class)->handle($user, $store, 'Sentosa Mart Kediri', 'Jl. Dhoho No. 5, Kediri', 'https://kediri.toko.example/api', 'rahasia-kediri'),
    'change a Store\'s Region' => fn (User $user, Region $region, Region $otherRegion, Store $store) => app(ChangeStoreRegion::class)->handle($user, $store, $otherRegion->id),
    'deactivate a Store' => fn (User $user, Region $region, Region $otherRegion, Store $store) => app(DeactivateStore::class)->handle($user, $store, wib('2026-12-17 09:30')),
]);
