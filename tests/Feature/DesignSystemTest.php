<?php

use Illuminate\Support\Facades\Route;

/**
 * Re-register the web routes as if the application booted in the given environment.
 */
function bootWebRoutesIn(string $environment): void
{
    app()['env'] = $environment;

    Route::middleware('web')->group(base_path('routes/web.php'));

    Route::getRoutes()->refreshNameLookups();
    Route::getRoutes()->refreshActionLookups();
}

test('the design system showcase is available in the local environment', function () {
    bootWebRoutesIn('local');

    $this->get('/design-system')
        ->assertOk()
        ->assertSee('Nabita Design System')
        ->assertSee('Fondasi')
        ->assertSee('Tombol')
        ->assertSee('Format angka dan tanggal')
        ->assertSee('Rp21.400.000')
        ->assertSee('23.45 WIB')
        ->assertSee('Ikon dan logo')
        ->assertSee('Formulir')
        ->assertSee('Tampilan dan state')
        ->assertSee('Navigasi dan dialog')
        ->assertSee('Pola dashboard')
        ->assertSee('Grafik')
        ->assertSee('App shell')
        ->assertSeeInOrder(['Beranda', 'Monitoring', 'Ringkasan', 'Stok', '27', 'Toko dan wilayah', 'Katalog produk', 'Pengguna'])
        ->assertDontSee('Disembunyikan')
        ->assertSee('Penjualan per jam hari ini dibanding rata-rata Sabtu')
        ->assertSeeText('Data per 23.45 WIB');
});

test('the design system showcase is not available in the testing environment', function () {
    $this->get('/design-system')->assertNotFound();
});

test('the design system showcase is not available in production', function () {
    bootWebRoutesIn('production');

    $this->get('/design-system')->assertNotFound();
});
