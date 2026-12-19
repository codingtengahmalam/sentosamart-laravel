<?php

use App\Models\User;
use App\Services\Actions\SetUserPassword;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

test('an admin sets a user password the user can sign in with', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->biAnalyst()->create();

    app(SetUserPassword::class)->handle($admin, $user, 'kata-sandi-baru', 'kata-sandi-baru');

    expect(Hash::check('kata-sandi-baru', $user->fresh()->password))->toBeTrue();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'kata-sandi-baru'])
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

test('setting a password ends the user sessions, remember me and unused invite link', function () {
    config(['session.driver' => 'database']);
    $admin = User::factory()->admin()->create();
    $user = User::factory()->biAnalyst()->create(['remember_token' => 'token-lama']);
    $otherUser = User::factory()->biAnalyst()->create();
    foreach ([$user, $otherUser] as $owner) {
        DB::table('sessions')->insert(['id' => 'session-'.$owner->id, 'user_id' => $owner->id, 'payload' => '', 'last_activity' => now()->timestamp]);
    }
    $inviteToken = Password::broker(config('fortify.passwords'))->createToken($user);

    app(SetUserPassword::class)->handle($admin, $user, 'kata-sandi-baru', 'kata-sandi-baru');

    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    $this->assertDatabaseHas('sessions', ['user_id' => $otherUser->id]);
    expect($user->fresh()->remember_token)->not->toBe('token-lama');
    expect(Password::broker(config('fortify.passwords'))->tokenExists($user->fresh(), $inviteToken))->toBeFalse();
});

test('a password that does not match its confirmation is refused', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->biAnalyst()->create();
    $oldPassword = $user->password;

    try {
        app(SetUserPassword::class)->handle($admin, $user, 'kata-sandi-baru', 'kata-sandi-lain');
        $this->fail('The mismatched confirmation was accepted.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toBe(['password' => ['Konfirmasi kata sandi tidak cocok.']]);
    }

    expect($user->fresh()->password)->toBe($oldPassword);
});

test('an admin may not set their own password here', function () {
    $admin = User::factory()->admin()->create();
    $oldPassword = $admin->password;

    expect(fn () => app(SetUserPassword::class)->handle($admin, $admin, 'kata-sandi-baru', 'kata-sandi-baru'))
        ->toThrow(AuthorizationException::class);

    expect($admin->fresh()->password)->toBe($oldPassword);
});
