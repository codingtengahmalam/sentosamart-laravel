<?php

use App\Models\User;

test('the registration page does not exist', function () {
    $this->get('/register')->assertNotFound();
});

test('nobody can sign up', function () {
    $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    expect(User::query()->where('email', 'test@example.com')->exists())->toBeFalse();
    $this->assertGuest();
});
