<?php

use App\Models\Region;
use App\Models\User;
use App\Monitoring\Actions\CreateRegion;
use App\Monitoring\Actions\RenameRegion;
use Illuminate\Validation\ValidationException;

test('an admin creates a region and renames it', function () {
    $admin = User::factory()->admin()->create();

    $region = app(CreateRegion::class)->handle($admin, '  Bali dan Nusa Tenggara ');
    app(RenameRegion::class)->handle($admin, $region, 'Bali dan NTB');

    expect(Region::query()->pluck('name')->all())->toBe(['Bali dan NTB']);
});

test('a region name that is already taken is refused', function () {
    $admin = User::factory()->admin()->create();
    Region::factory()->create(['name' => 'Jawa Timur']);

    expect(fn () => app(CreateRegion::class)->handle($admin, 'Jawa Timur'))
        ->toThrow(function (ValidationException $exception): void {
            expect($exception->errors())->toBe(['name' => ['Nama wilayah ini sudah ada.']]);
        });

    expect(Region::query()->count())->toBe(1);
});

test('renaming a region to the name of another region is refused', function () {
    $admin = User::factory()->admin()->create();
    Region::factory()->create(['name' => 'Jawa Timur']);
    $region = Region::factory()->create(['name' => 'Jawa Barat']);

    expect(fn () => app(RenameRegion::class)->handle($admin, $region, 'Jawa Timur'))
        ->toThrow(ValidationException::class, 'Nama wilayah ini sudah ada.');

    expect($region->fresh()->name)->toBe('Jawa Barat');
});

test('a region keeps its own name when renamed to it', function () {
    $admin = User::factory()->admin()->create();
    $region = Region::factory()->create(['name' => 'Jawa Barat']);

    app(RenameRegion::class)->handle($admin, $region, 'Jawa Barat');

    expect($region->fresh()->name)->toBe('Jawa Barat');
});

test('a blank region name is refused', function () {
    $admin = User::factory()->admin()->create();

    expect(fn () => app(CreateRegion::class)->handle($admin, '   '))
        ->toThrow(ValidationException::class, 'Isi nama wilayah.');

    expect(Region::query()->count())->toBe(0);
});
