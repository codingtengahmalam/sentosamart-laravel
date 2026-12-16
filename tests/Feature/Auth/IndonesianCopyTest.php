<?php

use App\Models\User;
use Laravel\Fortify\Features;

test('the login page is in Indonesian', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Masuk ke akun kamu')
        ->assertSee('Masukkan email dan kata sandi kamu untuk masuk')
        ->assertSee('Alamat email')
        ->assertSee('Kata sandi')
        ->assertSee('Lupa kata sandi?')
        ->assertSee('Ingat saya')
        ->assertSee('Tampilkan kata sandi')
        ->assertSee('data-test="login-button"', false)
        ->assertDontSee('Log in to your account');
});

test('a failed login explains the error in Indonesian', function () {
    $user = User::factory()->create();

    $this->from(route('login'))
        ->followingRedirects()
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSee('Email atau kata sandi tidak cocok dengan data kami.')
        ->assertSee('aria-invalid="true"', false);
});

test('the registration page is in Indonesian', function () {
    $this->skipUnlessFortifyHas(Features::registration());

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Buat akun')
        ->assertSee('Isi data di bawah ini untuk membuat akun')
        ->assertSee('Nama lengkap')
        ->assertSee('Konfirmasi kata sandi')
        ->assertSee('Sudah punya akun?')
        ->assertSee('data-test="register-user-button"', false);
});

test('the forgot and reset password pages are in Indonesian', function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Lupa kata sandi')
        ->assertSee('Kirim tautan atur ulang kata sandi');

    $this->get(route('password.reset', ['token' => 'token']))
        ->assertOk()
        ->assertSee('Atur ulang kata sandi')
        ->assertSee('Masukkan kata sandi baru kamu di bawah ini');
});

test('the confirm password page is in Indonesian', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee('Ini area aman. Konfirmasi kata sandi kamu sebelum melanjutkan.')
        ->assertSee('data-test="confirm-password-button"', false);
});

test('the two-factor challenge is in Indonesian', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertSee('Kode autentikasi')
        ->assertSee('Masukkan kode dari aplikasi autentikator kamu.')
        ->assertSee('masuk dengan kode pemulihan');
});
