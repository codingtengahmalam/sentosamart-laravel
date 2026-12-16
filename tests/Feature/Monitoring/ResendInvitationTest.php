<?php

use App\Enums\Role;
use App\Mail\UserInvitation;
use App\Models\User;
use App\Monitoring\Actions\ResendInvitation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

test('an admin resends the invite and its new link sets the password', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();
    $user = User::factory()->biAnalyst()->create(['name' => 'Rina Anggraini', 'email' => 'delivered+rina@resend.dev']);

    app(ResendInvitation::class)->handle($admin, $user);

    Mail::assertSentCount(1);

    $setPasswordUrl = null;
    Mail::assertSent(UserInvitation::class, function (UserInvitation $mail) use (&$setPasswordUrl): bool {
        $setPasswordUrl = $mail->setPasswordUrl;
        $mail->assertSeeInText('Rina Anggraini');

        return $mail->hasTo('delivered+rina@resend.dev');
    });

    parse_str((string) parse_url($setPasswordUrl, PHP_URL_QUERY), $query);

    $this->post(route('password.update'), [
        'token' => basename((string) parse_url($setPasswordUrl, PHP_URL_PATH)),
        'email' => $query['email'],
        'password' => 'kata-sandi-rina',
        'password_confirmation' => 'kata-sandi-rina',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('kata-sandi-rina', $user->fresh()->password))->toBeTrue();
});

test('a disabled user gets no invite until they are enabled again', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();
    $user = User::factory()->biAnalyst()->disabled()->create();

    expect(fn () => app(ResendInvitation::class)->handle($admin, $user))->toThrow(AuthorizationException::class);

    Mail::assertNothingSent();
});

test('only an admin may resend an invite', function (Role $role) {
    Mail::fake();
    $actor = User::factory()->withRole($role)->create();
    $user = User::factory()->biAnalyst()->create();

    expect(fn () => app(ResendInvitation::class)->handle($actor, $user))->toThrow(AuthorizationException::class);

    Mail::assertNothingSent();
})->with([
    'bi lead' => [Role::BiLead],
    'bi analyst' => [Role::BiAnalyst],
    'regional manager' => [Role::RegionalManager],
    'store manager' => [Role::StoreManager],
]);
