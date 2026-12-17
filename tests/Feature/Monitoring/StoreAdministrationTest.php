<?php

use App\Enums\PullOutcome;
use App\Enums\StoreStatus;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\AddStore;
use App\Monitoring\Actions\ChangeStoreRegion;
use App\Monitoring\Actions\DeactivateStore;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Actions\UpdateStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

test('an admin adds a not connected store to a region', function () {
    $admin = User::factory()->admin()->create();
    $region = Region::factory()->create(['name' => 'Jawa Timur']);

    $store = app(AddStore::class)->handle(
        $admin,
        name: 'Sentosa Mart Kediri',
        address: 'Jl. Dhoho No. 5, Kediri',
        code: ' jtm-04 ',
        storeSystemUrl: 'https://kediri.toko.example/api',
        accessToken: 'rahasia-kediri',
        regionId: $region->id,
    );

    expect($store->fresh())
        ->code->toBe('JTM-04')
        ->name->toBe('Sentosa Mart Kediri')
        ->address->toBe('Jl. Dhoho No. 5, Kediri')
        ->store_system_url->toBe('https://kediri.toko.example/api')
        ->region_id->toBe($region->id)
        ->status->toBe(StoreStatus::NotConnected)
        ->connected_at->toBeNull()
        ->access_token->toBe('rahasia-kediri');
    expect(DB::table('stores')->where('id', $store->id)->value('access_token'))->not->toContain('rahasia-kediri');
});

test('a new store with invalid details is refused and nothing is added', function (array $override, string $field, string $message) {
    $admin = User::factory()->admin()->create();
    $region = Region::factory()->create();
    Store::factory()->for($region)->create(['code' => 'JTM-01']);
    $details = [
        'name' => 'Sentosa Mart Kediri',
        'address' => 'Jl. Dhoho No. 5, Kediri',
        'code' => 'JTM-04',
        'storeSystemUrl' => 'https://kediri.toko.example/api',
        'accessToken' => 'rahasia-kediri',
        'regionId' => $region->id,
        ...$override,
    ];

    expect(fn () => app(AddStore::class)->handle($admin, ...$details))
        ->toThrow(function (ValidationException $exception) use ($field, $message): void {
            expect($exception->errors())->toBe([$field => [$message]]);
        });

    expect(Store::query()->count())->toBe(1);
})->with([
    'a code already in use' => [['code' => 'jtm-01'], 'code', 'Kode toko ini sudah dipakai.'],
    'a code with spaces' => [['code' => 'JTM 04'], 'code', 'Kode toko 2–20 huruf, angka atau tanda hubung.'],
    'a blank name' => [['name' => '  '], 'name', 'Isi nama toko.'],
    'a blank address' => [['address' => ''], 'address', 'Isi alamat toko.'],
    'a Store System address that is not http or https' => [['storeSystemUrl' => 'ftp://kediri.toko.example'], 'store_system_url', 'Alamat sistem toko harus berupa URL http atau https.'],
    'a blank access token' => [['accessToken' => '  '], 'access_token', 'Isi token akses sistem toko.'],
    'a Region that does not exist' => [['regionId' => 999999], 'region_id', 'Wilayah tidak ditemukan.'],
    'no Region' => [['regionId' => null], 'region_id', 'Pilih wilayah.'],
]);

test('an admin edits a store and a blank access token keeps the saved one', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->create(['code' => 'JTM-04', 'access_token' => 'rahasia-kediri-1']);

    app(UpdateStore::class)->handle(
        $admin,
        $store,
        name: 'Sentosa Mart Kediri Kota',
        address: 'Jl. Dhoho No. 7, Kediri',
        storeSystemUrl: 'https://kediri.toko.example/v2',
        accessToken: '',
    );

    expect($store->fresh())
        ->code->toBe('JTM-04')
        ->name->toBe('Sentosa Mart Kediri Kota')
        ->address->toBe('Jl. Dhoho No. 7, Kediri')
        ->store_system_url->toBe('https://kediri.toko.example/v2')
        ->access_token->toBe('rahasia-kediri-1');
});

test('an admin replaces the access token of a store', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->create(['access_token' => 'rahasia-kediri-1']);

    app(UpdateStore::class)->handle(
        $admin,
        $store,
        name: $store->name,
        address: $store->address,
        storeSystemUrl: $store->store_system_url,
        accessToken: ' rahasia-kediri-2 ',
    );

    expect($store->fresh()->access_token)->toBe('rahasia-kediri-2');
});

test('an edit with invalid details is refused and the store is unchanged', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->create(['store_system_url' => 'https://kediri.toko.example/api']);

    expect(fn () => app(UpdateStore::class)->handle(
        $admin,
        $store,
        name: 'Sentosa Mart Kediri Kota',
        address: $store->address,
        storeSystemUrl: 'kediri.toko.example',
        accessToken: '',
    ))->toThrow(ValidationException::class, 'Alamat sistem toko harus berupa URL http atau https.');

    expect($store->fresh())
        ->name->toBe($store->name)
        ->store_system_url->toBe('https://kediri.toko.example/api');
});

test('an admin moves a not connected store to another region', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->create();
    $jawaBarat = Region::factory()->create(['name' => 'Jawa Barat']);

    app(ChangeStoreRegion::class)->handle($admin, $store, $jawaBarat->id);

    expect($store->fresh()->region_id)->toBe($jawaBarat->id);
});

test('the region of a store that is no longer not connected is locked', function (Store $store) {
    $admin = User::factory()->admin()->create();
    $originalRegionId = $store->region_id;
    $jawaBarat = Region::factory()->create(['name' => 'Jawa Barat']);

    expect(fn () => app(ChangeStoreRegion::class)->handle($admin, $store, $jawaBarat->id))
        ->toThrow(function (ValidationException $exception): void {
            expect($exception->errors())->toBe(['region_id' => ['Wilayah hanya bisa diubah selama toko belum terhubung. Setelah tarikan pertama, wilayah terkunci.']]);
        });

    expect($store->fresh()->region_id)->toBe($originalRegionId);
})->with([
    'a connected store' => fn () => Store::factory()->connected()->create(),
    'a deactivated store that was connected' => fn () => Store::factory()->connected()->deactivated()->create(),
    'a deactivated store that never connected' => fn () => Store::factory()->deactivated()->create(),
]);

test('a store whose first pull succeeded in the meantime keeps its region', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->create();
    $originalRegionId = $store->region_id;
    Store::query()->whereKey($store->id)->update(['status' => StoreStatus::Connected, 'connected_at' => wib('2026-12-15 10:00')]);
    $jawaBarat = Region::factory()->create(['name' => 'Jawa Barat']);

    expect(fn () => app(ChangeStoreRegion::class)->handle($admin, $store, $jawaBarat->id))
        ->toThrow(ValidationException::class);

    expect($store->fresh()->region_id)->toBe($originalRegionId);
});

test('moving a store to a region that does not exist is refused', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->create();

    expect(fn () => app(ChangeStoreRegion::class)->handle($admin, $store, 999999))
        ->toThrow(ValidationException::class, 'Wilayah tidak ditemukan.');
});

test('an admin deactivates a closed store at the given time', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->connected()->create();
    $deactivatedAt = wib('2026-12-17 09:30');

    app(DeactivateStore::class)->handle($admin, $store, $deactivatedAt);

    expect($store->fresh())
        ->status->toBe(StoreStatus::Deactivated)
        ->deactivated_at->toEqual($deactivatedAt);
});

test('deactivating a store again keeps the time it was first deactivated', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->create();
    $firstDeactivatedAt = wib('2026-12-17 09:30');

    app(DeactivateStore::class)->handle($admin, $store, $firstDeactivatedAt);
    app(DeactivateStore::class)->handle($admin, $store, $firstDeactivatedAt->addDay());

    expect($store->fresh()->deactivated_at)->toEqual($firstDeactivatedAt);
});

test('a deactivated store is no longer pulled or monitored but keeps its history', function () {
    givenDemoStores();
    config(['monitoring.pulls.sales_history_days' => 3]);
    $admin = User::factory()->admin()->create();
    $store = demoStore('JKT-01');
    app(PullSales::class)->handle($store, wib('2026-12-15 10:00'));
    $saleLineCount = $store->saleLines()->count();

    app(DeactivateStore::class)->handle($admin, $store, wib('2026-12-15 12:00'));
    $result = app(PullSales::class)->handle($store, wib('2026-12-15 13:00'));

    expect($result->outcome)->toBe(PullOutcome::Skipped);
    expect($store->pulls()->count())->toBe(1);
    expect($store->saleLines()->count())->toBe($saleLineCount)->toBeGreaterThan(0);
    expect(Store::query()->active()->pluck('code'))
        ->toHaveCount(8)
        ->not->toContain('JKT-01');
});
