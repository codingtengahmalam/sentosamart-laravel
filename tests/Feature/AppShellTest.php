<?php

use App\Models\User;

test('the root url redirects to the dashboard and guests end up on login', function () {
    $this->get('/')->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('the dashboard renders inside the shell with Ringkasan as the current page', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('dashboard'))->assertOk();

    $response->assertSee('Navigasi utama');
    $response->assertSee('Semua angka dalam Rupiah. Zona waktu WIB.');
    expect($response->getContent())->toMatch('/<a\b[^>]*aria-current="page"[^>]*>(?:(?!<\/a>).)*Ringkasan/s');
});

test('the user menu offers Pengaturan and Keluar', function () {
    $user = User::factory()->create(['name' => 'Dewi Lestari']);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'))->assertOk();

    $response->assertSee('Dewi Lestari');
    $response->assertSeeInOrder(['Pengaturan', 'Keluar']);
    $response->assertSee('href="'.route('profile.edit').'"', false);
    $response->assertSee('action="'.route('logout').'"', false);
    $response->assertSee('data-test="logout-button"', false);
});

test('settings pages render inside the shell', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('profile.edit'))->assertOk()->assertSee('Navigasi utama');
});
