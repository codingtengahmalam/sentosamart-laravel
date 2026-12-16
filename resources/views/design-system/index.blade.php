@php
    /**
     * Showcase sections, in ticket order. Each entry maps an anchor to its partial in design-system/sections.
     *
     * @var array<string, string> $sections
     */
    $sections = [
        'foundation' => 'Fondasi',
        'buttons' => 'Tombol',
        'formatting' => 'Format',
        'icons' => 'Ikon dan logo',
        'forms' => 'Formulir',
        'display' => 'Tampilan dan state',
        'navigation' => 'Navigasi dan dialog',
        'patterns' => 'Pola dashboard',
        'charts' => 'Grafik',
        'shell' => 'App shell',
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => 'Nabita Design System'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-surface-secondary">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-6 py-8">
            <header class="flex flex-col gap-2">
                <p class="text-caption text-content-tertiary">Hanya tersedia di lingkungan lokal</p>
                <h1 class="text-display-md text-content-primary">Nabita Design System</h1>
                <p class="max-w-2xl text-body-lg text-content-secondary">
                    Token, komponen <code class="font-mono text-body-sm">x-nb.*</code> dan pola yang dipakai semua layar back office Sentosa Mart.
                </p>
                <nav aria-label="Bagian showcase" class="flex flex-wrap gap-2 pt-2">
                    @foreach ($sections as $anchor => $label)
                        <a href="#{{ $anchor }}" class="rounded-full border border-stroke-primary bg-surface-primary px-3 py-1 text-caption font-medium text-content-primary hover:bg-surface-tertiary focus-ring">{{ $label }}</a>
                    @endforeach
                </nav>
            </header>

            @foreach ($sections as $anchor => $label)
                @include('design-system.sections.'.$anchor)
            @endforeach
        </div>

        @livewireScripts
        @fluxScripts
    </body>
</html>
