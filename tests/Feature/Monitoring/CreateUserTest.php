<?php

use App\Enums\Role;
use App\Mail\UserInvitation;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use App\Services\Actions\CreateUser;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

test('an admin creates a user who gets one invite whose link sets their password', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();

    $user = app(CreateUser::class)->handle($admin, 'Rina Anggraini', 'delivered+rina@resend.dev', Role::BiAnalyst);

    expect($user->fresh())
        ->name->toBe('Rina Anggraini')
        ->email->toBe('delivered+rina@resend.dev')
        ->role->toBe(Role::BiAnalyst)
        ->isDisabled()->toBeFalse();

    Mail::assertSentCount(1);

    $setPasswordUrl = null;
    Mail::assertSent(UserInvitation::class, function (UserInvitation $mail) use (&$setPasswordUrl): bool {
        $setPasswordUrl = $mail->setPasswordUrl;
        $mail->assertSeeInText('Rina Anggraini');
        $mail->assertSeeInText('BI Analyst');

        return $mail->hasTo('delivered+rina@resend.dev');
    });

    $this->get($setPasswordUrl)->assertOk();

    parse_str((string) parse_url($setPasswordUrl, PHP_URL_QUERY), $query);
    $token = basename((string) parse_url($setPasswordUrl, PHP_URL_PATH));

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $query['email'],
        'password' => 'kata-sandi-rina',
        'password_confirmation' => 'kata-sandi-rina',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login', absolute: false));

    expect(Hash::check('kata-sandi-rina', $user->fresh()->password))->toBeTrue();
});

test('a regional manager gets an assigned region and a store manager an assigned store', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();
    $region = Region::factory()->create();
    $store = Store::factory()->create();

    $regionalManager = app(CreateUser::class)->handle($admin, 'Bambang Setiawan', 'delivered+bambang@resend.dev', Role::RegionalManager, assignedRegionId: $region->id);
    $storeManager = app(CreateUser::class)->handle($admin, 'Fajar Nugroho', 'delivered+fajar@resend.dev', Role::StoreManager, assignedStoreId: $store->id);

    expect($regionalManager->fresh())
        ->role->toBe(Role::RegionalManager)
        ->assigned_region_id->toBe($region->id)
        ->assigned_store_id->toBeNull()
        ->and($storeManager->fresh())
        ->role->toBe(Role::StoreManager)
        ->assigned_store_id->toBe($store->id)
        ->assigned_region_id->toBeNull();
});

test('an invalid role and assignment combination is refused and nothing is created or sent', function (Role $role, bool $withRegion, bool $withStore, string $invalidField) {
    Mail::fake();
    $admin = User::factory()->admin()->create();
    $regionId = $withRegion ? Region::factory()->create()->id : null;
    $storeId = $withStore ? Store::factory()->create()->id : null;

    expect(fn () => app(CreateUser::class)->handle($admin, 'Rina Anggraini', 'delivered+rina@resend.dev', $role, $regionId, $storeId))
        ->toThrow(function (ValidationException $exception) use ($invalidField): void {
            expect($exception->errors())->toHaveKey($invalidField);
        });

    expect(User::query()->where('email', 'delivered+rina@resend.dev')->exists())->toBeFalse();
    Mail::assertNothingSent();
})->with([
    'a regional manager with no assigned region' => [Role::RegionalManager, false, false, 'assigned_region_id'],
    'a regional manager with an assigned store' => [Role::RegionalManager, true, true, 'assigned_store_id'],
    'a store manager with no assigned store' => [Role::StoreManager, false, false, 'assigned_store_id'],
    'a store manager with an assigned region' => [Role::StoreManager, true, true, 'assigned_region_id'],
    'a bi analyst with an assigned store' => [Role::BiAnalyst, false, true, 'assigned_store_id'],
    'a bi lead with an assigned region' => [Role::BiLead, true, false, 'assigned_region_id'],
    'an admin with an assigned region' => [Role::Admin, true, false, 'assigned_region_id'],
]);

test('a role that does not exist is refused on the role field and nothing is created or sent', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();

    expect(fn () => app(CreateUser::class)->handle($admin, 'Rina Anggraini', 'delivered+rina@resend.dev', 'superuser'))
        ->toThrow(function (ValidationException $exception): void {
            expect($exception->errors())->toHaveKey('role');
        });

    expect(User::query()->where('email', 'delivered+rina@resend.dev')->exists())->toBeFalse();
    Mail::assertNothingSent();
});

test('a regional manager whose assigned region does not exist is refused', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();

    expect(fn () => app(CreateUser::class)->handle($admin, 'Bambang Setiawan', 'delivered+bambang@resend.dev', Role::RegionalManager, assignedRegionId: 999_999))
        ->toThrow(ValidationException::class);

    Mail::assertNothingSent();
});

test('an email address already in use is refused', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();
    User::factory()->create(['email' => 'delivered+rina@resend.dev']);

    expect(fn () => app(CreateUser::class)->handle($admin, 'Rina Anggraini', 'Delivered+Rina@resend.dev', Role::BiAnalyst))
        ->toThrow(function (ValidationException $exception): void {
            expect($exception->errors())->toHaveKey('email');
        });

    Mail::assertNothingSent();
});

test('only an admin may create a user', function (Role $role) {
    Mail::fake();
    $actor = User::factory()->withRole($role)->create();

    expect(fn () => app(CreateUser::class)->handle($actor, 'Rina Anggraini', 'delivered+rina@resend.dev', Role::BiAnalyst))
        ->toThrow(AuthorizationException::class);

    expect(User::query()->where('email', 'delivered+rina@resend.dev')->exists())->toBeFalse();
    Mail::assertNothingSent();
})->with([
    'bi lead' => [Role::BiLead],
    'bi analyst' => [Role::BiAnalyst],
    'regional manager' => [Role::RegionalManager],
    'store manager' => [Role::StoreManager],
]);

test('a user created with a password signs in with it and gets no invite', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();

    $user = app(CreateUser::class)->handle($admin, 'Rina Anggraini', 'delivered+rina@resend.dev', Role::BiAnalyst, password: 'kata-sandi-rina', passwordConfirmation: 'kata-sandi-rina');

    expect(Hash::check('kata-sandi-rina', $user->fresh()->password))->toBeTrue();
    Mail::assertNothingSent();
});

test('no user is created when the password does not match its confirmation', function () {
    Mail::fake();
    $admin = User::factory()->admin()->create();

    expect(fn () => app(CreateUser::class)->handle($admin, 'Rina Anggraini', 'delivered+rina@resend.dev', Role::BiAnalyst, password: 'kata-sandi-rina', passwordConfirmation: 'kata-sandi-lain'))
        ->toThrow(ValidationException::class, 'Konfirmasi kata sandi tidak cocok.');

    $this->assertDatabaseMissing('users', ['email' => 'delivered+rina@resend.dev']);
});
