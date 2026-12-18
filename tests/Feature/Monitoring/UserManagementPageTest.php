<?php

use App\Enums\Role;
use App\Livewire\Admin\Users;
use App\Models\User;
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
