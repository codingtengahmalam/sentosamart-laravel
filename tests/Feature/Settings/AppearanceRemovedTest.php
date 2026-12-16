<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('the appearance settings route no longer exists', function () {
    expect(Route::has('appearance.edit'))->toBeFalse();

    $this->actingAs(User::factory()->create())
        ->get('/settings/appearance')
        ->assertNotFound();
});

test('the settings navigation links to profile and security only', function () {
    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time()]);

    foreach (['profile.edit', 'security.edit'] as $route) {
        $this->get(route($route))
            ->assertOk()
            ->assertSee('<nav aria-label="Pengaturan"', false)
            ->assertSee('href="'.route('profile.edit').'"', false)
            ->assertSee('href="'.route('security.edit').'"', false)
            ->assertDontSee('/settings/appearance', false)
            ->assertDontSee('Tampilan');
    }
});

test('the active settings section is marked as the current page', function () {
    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time()]);

    preg_match('/<nav aria-label="Pengaturan".*?<\/nav>/s', $this->get(route('security.edit'))->getContent(), $nav);
    $html = $nav[0] ?? '';
    $link = fn (string $route): string => '/<a\s[^>]*href="'.preg_quote(route($route), '/').'"[^>]*>/';

    preg_match($link('security.edit'), $html, $security);
    preg_match($link('profile.edit'), $html, $profile);

    expect($security)->not->toBeEmpty()
        ->and($profile)->not->toBeEmpty()
        ->and($security[0] ?? '')->toContain('aria-current="page"')
        ->and($profile[0] ?? '')->not->toContain('aria-current="page"');
});
