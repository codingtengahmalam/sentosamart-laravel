@php
    use Carbon\CarbonImmutable;

    /**
     * The full menu from the design, with dummy hrefs and counts. The app's real menu lives in App\Support\Navigation.
     *
     * @var list<array<string, mixed>> $menu
     */
    $menu = [
        ['label' => 'Beranda', 'icon' => 'home', 'href' => '#shell'],
        ['label' => 'Monitoring', 'icon' => 'chart-line', 'children' => [
            ['label' => 'Ringkasan', 'href' => '#shell', 'active' => true],
            ['label' => 'Penjualan', 'href' => '#shell'],
            ['label' => 'Stok', 'href' => '#shell', 'count' => 27],
            ['label' => 'Member card', 'href' => '#shell'],
            ['label' => 'Laporan', 'href' => '#shell'],
            ['label' => 'Alert', 'href' => '#shell', 'count' => 7],
            ['label' => 'Status data toko', 'href' => '#shell', 'count' => 3],
        ]],
        ['label' => 'Toko dan wilayah', 'icon' => 'building-store', 'href' => '#shell'],
        ['label' => 'Katalog produk', 'icon' => 'tag', 'href' => '#shell'],
        ['label' => 'Pengguna', 'icon' => 'user', 'href' => '#shell'],
        ['label' => 'Disembunyikan', 'href' => '#shell', 'visible' => fn ($user): bool => false],
    ];
@endphp

<x-design-system.section id="shell" title="App shell" description="x-nb.sidebar (menu dari App\Support\Navigation, aria-current dari route aktif, grup yang bisa dilipat, count pill, aturan visible per item) dan x-nb.topbar (breadcrumb, slot freshness, menu pengguna Flux). Di bawah lg sidebar menjadi drawer yang dibuka tombol menu di topbar.">
    <div class="overflow-hidden rounded-xl border border-stroke-primary bg-surface-secondary shadow-sm">
        <div class="flex flex-col md:flex-row">
            <div class="w-full shrink-0 border-b border-stroke-primary md:w-58 md:border-r md:border-b-0">
                <x-nb.sidebar :items="$menu" id-prefix="ds-nav" class="min-h-140" />
            </div>
            <div class="flex min-w-0 flex-1 flex-col">
                <x-nb.topbar
                    :breadcrumbs="[['label' => 'Monitoring'], ['label' => 'Ringkasan']]"
                    name="Dewi Lestari"
                    initials="DL"
                    email="dewi@sentosamart.test"
                    role="BI lead"
                    :drawer="null"
                >
                    <x-slot:freshness>
                        <x-nb.freshness-pill :at="CarbonImmutable::parse('2026-12-12 16:45:00', 'UTC')" subject="Penjualan" />
                    </x-slot:freshness>
                </x-nb.topbar>
                <div class="flex flex-col gap-4 p-6">
                    <x-nb.page-header title="Ringkasan hari ini" meta="Sabtu, 12 Desember 2026 · 5 wilayah, 142 toko" />
                    <x-nb.skeleton.group class="flex flex-col gap-3">
                        <x-nb.skeleton class="h-24 rounded-lg" />
                        <x-nb.skeleton class="h-40 rounded-lg" />
                    </x-nb.skeleton.group>
                </div>
            </div>
        </div>
    </div>
</x-design-system.section>
