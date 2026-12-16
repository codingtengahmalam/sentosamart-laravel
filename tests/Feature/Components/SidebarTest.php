<?php

/**
 * @param  list<array<string, mixed>>  $items
 */
function renderSidebar(array $items, ?string $current = 'dashboard'): string
{
    return (string) test()->blade('<x-nb.sidebar :items="$items" :current="$current" />', [
        'items' => $items,
        'current' => $current,
    ]);
}

test('the item for the current route is marked as the current page', function () {
    $html = renderSidebar([
        ['label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard'],
        ['label' => 'Profil', 'route' => 'profile.edit'],
    ]);

    expect($html)->toMatch('/<a\b[^>]*aria-current="page"[^>]*>(?:(?!<\/a>).)*Beranda/s');
    expect($html)->not->toMatch('/<a\b[^>]*aria-current="page"[^>]*>(?:(?!<\/a>).)*Profil/s');
    expect(substr_count($html, 'aria-current="page"'))->toBe(1);
});

test('an active pattern matches child routes', function () {
    $html = renderSidebar([['label' => 'Pengaturan', 'route' => 'profile.edit', 'active' => 'profile.*']], 'profile.edit');

    expect($html)->toContain('aria-current="page"');
});

test('items whose visibility rule fails are not rendered', function () {
    $html = renderSidebar([
        ['label' => 'Beranda', 'route' => 'dashboard'],
        ['label' => 'Pengguna', 'href' => '/pengguna', 'visible' => fn ($user): bool => false],
        ['label' => 'Katalog produk', 'href' => '/katalog', 'visible' => fn ($user): bool => true],
    ]);

    expect($html)->toContain('Katalog produk')->not->toContain('Pengguna');
});

test('items for routes that do not exist are not rendered', function () {
    $html = renderSidebar([
        ['label' => 'Beranda', 'route' => 'dashboard'],
        ['label' => 'Halaman belum ada', 'route' => 'route-that-does-not-exist'],
    ]);

    expect($html)->toContain('Beranda')->not->toContain('Halaman belum ada');
});

test('count pills render next to their item', function () {
    $html = renderSidebar([
        ['label' => 'Monitoring', 'icon' => 'chart-line', 'children' => [
            ['label' => 'Stok', 'href' => '/stok', 'count' => 27],
            ['label' => 'Alert', 'href' => '/alert', 'count' => 7],
            ['label' => 'Laporan', 'href' => '/laporan'],
        ]],
    ]);

    expect($html)->toMatch('/Stok<\/span>\s*<span[^>]*data-nav-count[^>]*>27</');
    expect($html)->toMatch('/Alert<\/span>\s*<span[^>]*data-nav-count[^>]*>7</');
    expect(substr_count($html, 'data-nav-count'))->toBe(2);
});

test('a group with the current page starts expanded', function () {
    $html = renderSidebar([
        ['label' => 'Monitoring', 'open' => false, 'children' => [
            ['label' => 'Ringkasan', 'route' => 'dashboard'],
        ]],
    ]);

    expect($html)->toContain('aria-expanded="true"');
});

test('a collapsed group renders its toggle as collapsed', function () {
    $html = renderSidebar([
        ['label' => 'Monitoring', 'open' => false, 'children' => [
            ['label' => 'Stok', 'href' => '/stok'],
        ]],
    ]);

    expect($html)->toContain('aria-expanded="false"');
});
