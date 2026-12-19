<?php

use App\Enums\Role;
use App\Livewire\Admin\Users;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

test('the users page has no side panel form', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users'))
        ->assertOk()
        ->assertDontSee('Pilih pengguna')
        ->assertDontSee('id="assignment-role"', false);
});

test('choosing atur opens the user in a modal', function () {
    $user = User::factory()->biAnalyst()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Users::class)
        ->call('selectUser', $user->id)
        ->assertDispatched('modal-show', name: 'edit-user')
        ->assertSee('id="assignment-role"', false);
});

test('saving the assignment closes the user modal', function () {
    $user = User::factory()->biAnalyst()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Users::class)
        ->call('selectUser', $user->id)
        ->set('assignment.role', Role::BiLead->value)
        ->call('saveAssignment')
        ->assertHasNoErrors()
        ->assertDispatched('modal-close', name: 'edit-user');

    expect($user->fresh()->role)->toBe(Role::BiLead);
});

test('creating a user does not open the user modal', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Users::class)
        ->set('newUser.name', 'Rina')
        ->set('newUser.email', 'rina@example.com')
        ->set('newUser.role', Role::BiAnalyst->value)
        ->call('createUser')
        ->assertHasNoErrors()
        ->assertNotDispatched('modal-show', name: 'edit-user');
});

test('setting a user password from the user modal saves it and clears the form', function () {
    $user = User::factory()->biAnalyst()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Users::class)
        ->call('selectUser', $user->id)
        ->call('openSetPasswordModal')
        ->assertDispatched('modal-show', name: 'set-user-password')
        ->set('passwordForm.password', 'kata-sandi-baru')
        ->set('passwordForm.password_confirmation', 'kata-sandi-baru')
        ->call('setPassword')
        ->assertHasNoErrors()
        ->assertSet('passwordForm.password', '')
        ->assertDispatched('modal-close', name: 'set-user-password');

    expect(Hash::check('kata-sandi-baru', $user->fresh()->password))->toBeTrue();
});

test('a mismatched password shows its error on the set password form', function () {
    $user = User::factory()->biAnalyst()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Users::class)
        ->call('selectUser', $user->id)
        ->set('passwordForm.password', 'kata-sandi-baru')
        ->set('passwordForm.password_confirmation', 'kata-sandi-lain')
        ->call('setPassword')
        ->assertHasErrors(['passwordForm.password' => 'Konfirmasi kata sandi tidak cocok.']);
});

test('creating a user with a password from the page sends no invite', function () {
    Mail::fake();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Users::class)
        ->set('newUser.name', 'Rina Anggraini')
        ->set('newUser.email', 'delivered+rina@resend.dev')
        ->set('newUser.access', 'password')
        ->set('newUser.password', 'kata-sandi-rina')
        ->set('newUser.password_confirmation', 'kata-sandi-rina')
        ->call('createUser')
        ->assertHasNoErrors();

    expect(Hash::check('kata-sandi-rina', User::query()->where('email', 'delivered+rina@resend.dev')->sole()->password))->toBeTrue();
    Mail::assertNothingSent();
});
