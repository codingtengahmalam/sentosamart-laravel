<?php

use App\Livewire\Admin\Users;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
    User::factory()->count(30)->create();
});

test('a table shows its first page of 25 rows with the pager', function () {
    $this->get(route('admin.users'))
        ->assertOk()
        ->assertSee('1–25 dari 31 pengguna · halaman 1 dari 2')
        ->assertSee('Baris per halaman');
});

test('the rows per page comes from the URL, and an unknown value falls back to 25', function (string $per, string $expected) {
    $this->get(route('admin.users', ['per' => $per]))
        ->assertOk()
        ->assertSee($expected);
})->with([
    'an option' => ['10', '1–10 dari 31 pengguna · halaman 1 dari 4'],
    'not an option' => ['7', '1–25 dari 31 pengguna · halaman 1 dari 2'],
    'not a number' => ['abc', '1–25 dari 31 pengguna · halaman 1 dari 2'],
]);

test('next page moves the table on by its own page name', function () {
    Livewire::test(Users::class)
        ->call('nextPage', 'usersPage')
        ->assertSee('26–31 dari 31 pengguna · halaman 2 dari 2');
});

test('choosing a new rows per page starts the table on its first page', function () {
    Livewire::test(Users::class)
        ->call('nextPage', 'usersPage')
        ->set('perPage', 10)
        ->assertSee('1–10 dari 31 pengguna · halaman 1 dari 4');
});

test('the row count footer gives way to the pager once the table pages', function () {
    $this->get(route('admin.users'))->assertDontSee('31 pengguna</div>', false);

    User::query()->whereKeyNot(auth()->id())->delete();

    $this->get(route('admin.users'))->assertSee('1 pengguna');
});

test('a page past the end shows the last page', function () {
    $this->get(route('admin.users', ['usersPage' => 9]))
        ->assertOk()
        ->assertSee('26–31 dari 31 pengguna · halaman 2 dari 2');
});

describe('pagination component', function () {
    test('it renders nothing when the rows fit the smallest page', function () {
        $paginator = new LengthAwarePaginator(range(1, 8), 8, 25, 1);

        expect(trim((string) $this->blade('<x-nb.pagination :paginator="$paginator" />', ['paginator' => $paginator])))->toBe('');
    });

    test('on one page it offers only the rows per page select', function () {
        $paginator = new LengthAwarePaginator(range(1, 20), 20, 25, 1);

        $this->blade('<x-nb.pagination :paginator="$paginator" />', ['paginator' => $paginator])
            ->assertSee('Baris per halaman')
            ->assertSee('h-8', false)
            ->assertDontSee('Berikutnya');
    });

    test('its buttons page the paginator\'s own page name', function () {
        $paginator = new LengthAwarePaginator(range(1, 25), 60, 25, 1, ['pageName' => 'storesPage']);

        $this->blade('<x-nb.pagination :paginator="$paginator" />', ['paginator' => $paginator])
            ->assertSee('wire:click="previousPage(\'storesPage\')"', false)
            ->assertSee('wire:click="nextPage(\'storesPage\')"', false);
    });
});
