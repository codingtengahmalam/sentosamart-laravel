<?php

use App\Models\User;
use Laravel\Fortify\Features;

test('the profile page is in Indonesian', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('<title>', false)
        ->assertSee('Pengaturan profil')
        ->assertSee('Kelola profil dan keamanan akun kamu')
        ->assertSee('Ubah nama dan alamat email kamu')
        ->assertSee('Nama')
        ->assertSee('Simpan')
        ->assertSee('Hapus akun')
        ->assertSee('Hapus akun kamu beserta semua datanya')
        ->assertSee('Yakin ingin menghapus akun?')
        ->assertDontSee('Update your name and email address')
        ->assertDontSee('Delete your account and all of its resources');
});

test('the security page is in Indonesian', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertSee('Pengaturan keamanan')
        ->assertSee('Ubah kata sandi')
        ->assertSee('Kata sandi saat ini')
        ->assertSee('Kata sandi baru')
        ->assertSee('Konfirmasi kata sandi')
        ->assertSee('Autentikasi dua faktor')
        ->assertSee('Nonaktif')
        ->assertSee('Aktifkan 2FA')
        ->assertSee('Kelola passkey untuk masuk tanpa kata sandi')
        ->assertSee('Belum ada passkey')
        ->assertSee('data-test="update-password-button"', false)
        ->assertDontSee('Update password')
        ->assertDontSee('No passkeys yet');
});

test('the settings breadcrumb leads back to settings', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertSeeInOrder(['Pengaturan', 'Profil']);
});
