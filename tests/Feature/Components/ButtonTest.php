<?php

test('a pending button is disabled and marked pending while its Livewire action runs', function () {
    $view = $this->blade('<x-nb.button type="submit" form="create-user-form" pending="createUser">Simpan</x-nb.button>');

    $view->assertSee('wire:loading.attr="disabled"', false);
    $view->assertSee('wire:loading.class="is-pending"', false);
    $view->assertSee('wire:target="createUser"', false);
});

test('a button without pending carries no loading directives', function () {
    $view = $this->blade('<x-nb.button>Simpan</x-nb.button>');

    $view->assertDontSee('wire:loading', false);
    $view->assertDontSee('wire:target', false);
});
