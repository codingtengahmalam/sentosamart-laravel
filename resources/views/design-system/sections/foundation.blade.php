@php
    /**
     * Swatch groups. Class names are written out in full so Tailwind can detect them.
     *
     * @var array<string, list<array{0: string, 1: string, 2: string}>> $colorGroups
     */
    $colorGroups = [
        'Brand' => [
            ['bg-brand-50', 'brand-50', '#f0f7f8'],
            ['bg-brand-100', 'brand-100', '#e4f1f3'],
            ['bg-brand-200', 'brand-200', '#b6dae1'],
            ['bg-brand-300', 'brand-300', '#82bfcb'],
            ['bg-brand-400', 'brand-400', '#3f93a4'],
            ['bg-brand-500', 'brand-500', '#1a7486'],
            ['bg-brand-600', 'brand-600', '#0f5c6b'],
            ['bg-brand-700', 'brand-700', '#0c4855'],
            ['bg-brand-800', 'brand-800', '#0a3740'],
            ['bg-brand-900', 'brand-900', '#072529'],
        ],
        'Neutral (zinc dipetakan ke nilai yang sama)' => [
            ['bg-neutral-25', 'neutral-25', '#ffffff'],
            ['bg-neutral-50', 'neutral-50', '#f8f8f7'],
            ['bg-neutral-100', 'neutral-100', '#f2f2f2'],
            ['bg-neutral-200', 'neutral-200', '#e5e5e5'],
            ['bg-neutral-300', 'neutral-300', '#d4d4d4'],
            ['bg-neutral-400', 'neutral-400', '#a3a3a3'],
            ['bg-neutral-500', 'neutral-500', '#737373'],
            ['bg-neutral-600', 'neutral-600', '#525252'],
            ['bg-neutral-700', 'neutral-700', '#404040'],
            ['bg-neutral-800', 'neutral-800', '#1f1f1f'],
            ['bg-neutral-900', 'neutral-900', '#141414'],
            ['bg-neutral-1000', 'neutral-1000', '#050505'],
        ],
        'Surface (bg-surface-*)' => [
            ['bg-surface-primary', 'surface-primary', '#ffffff'],
            ['bg-surface-secondary', 'surface-secondary', '#f8f8f7'],
            ['bg-surface-tertiary', 'surface-tertiary', '#f2f2f2'],
            ['bg-surface-overlay', 'surface-overlay', '#1f1f1f7a'],
            ['bg-surface-brand', 'surface-brand', '#0f5c6b'],
            ['bg-surface-brand-hover', 'surface-brand-hover', '#1a7486'],
            ['bg-surface-brand-subtle', 'surface-brand-subtle', '#e4f1f3'],
        ],
        'Content (text-content-*)' => [
            ['bg-content-primary', 'content-primary', '#1f1f1f'],
            ['bg-content-secondary', 'content-secondary', '#525252'],
            ['bg-content-tertiary', 'content-tertiary', '#6b6b6b'],
            ['bg-content-brand', 'content-brand', '#0f5c6b'],
            ['bg-content-on-brand', 'content-on-brand', '#ffffff'],
        ],
        'Stroke (border-stroke-*)' => [
            ['bg-stroke-primary', 'stroke-primary', '#e5e5e5'],
            ['bg-stroke-secondary', 'stroke-secondary', '#a3a3a3'],
            ['bg-stroke-focus', 'stroke-focus', '#1f1f1f'],
        ],
        'Status' => [
            ['bg-positive-bg', 'positive-bg', '#edfded'],
            ['bg-positive-fg', 'positive-fg', '#1b561a'],
            ['bg-positive-solid', 'positive-solid', '#288034'],
            ['bg-warning-bg', 'warning-bg', '#fff9eb'],
            ['bg-warning-fg', 'warning-fg', '#855f00'],
            ['bg-warning-solid', 'warning-solid', '#eebb04'],
            ['bg-negative-bg', 'negative-bg', '#fdeded'],
            ['bg-negative-fg', 'negative-fg', '#b00909'],
            ['bg-negative-solid', 'negative-solid', '#f02d2d'],
            ['bg-info-bg', 'info-bg', '#ecf3fe'],
            ['bg-info-fg', 'info-fg', '#0049b8'],
        ],
    ];

    /**
     * @var list<array{0: string, 1: string, 2: string}> $typeScale
     */
    $typeScale = [
        ['text-display-lg', 'display-lg', '700 36/40'],
        ['text-display-md', 'display-md', '700 30/36'],
        ['text-heading-xl', 'heading-xl', '700 24/32'],
        ['text-heading-md', 'heading-md', '600 16/24'],
        ['text-heading-sm', 'heading-sm', '600 14/20'],
        ['text-body-lg', 'body-lg', '400 16/24'],
        ['text-body', 'body', '400 14/20'],
        ['text-body-sm', 'body-sm', '400 13/18'],
        ['text-caption', 'caption', '400 12/16'],
        ['text-label', 'label', '500 14/20'],
        ['text-button', 'button', '600 14/20'],
    ];

    /**
     * @var list<array{0: string, 1: string, 2: string}> $radii
     */
    $radii = [
        ['rounded-sm', 'sm', '2px'],
        ['rounded-base', 'base', '4px'],
        ['rounded-md', 'md', '6px'],
        ['rounded-button', 'button', '7px'],
        ['rounded-lg', 'lg', '8px'],
        ['rounded-xl', 'xl', '12px'],
        ['rounded-full', 'full', '9999px'],
    ];

    /**
     * @var list<array{0: string, 1: string}> $shadows
     */
    $shadows = [
        ['shadow-sm', 'sm'],
        ['shadow-md', 'md'],
        ['shadow-lg', 'lg'],
        ['shadow-xl', 'xl'],
    ];
@endphp

<x-design-system.section id="foundation" title="Fondasi" description="Token Nabita sebagai token tema Tailwind v4. Font Inter, tema terang saja.">
    @foreach ($colorGroups as $group => $swatches)
        <x-design-system.example :label="$group">
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($swatches as [$class, $name, $value])
                    <li class="flex flex-col overflow-hidden rounded-lg border border-stroke-primary bg-surface-primary">
                        <span class="h-12 border-b border-stroke-primary {{ $class }}"></span>
                        <span class="flex flex-col px-2 py-1.5">
                            <span class="text-caption font-medium text-content-primary">{{ $name }}</span>
                            <span class="font-mono text-caption text-content-tertiary">{{ $value }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </x-design-system.example>
    @endforeach

    <x-design-system.example label="Skala tipe (text-*)">
        <ul class="flex flex-col divide-y divide-stroke-primary rounded-lg border border-stroke-primary bg-surface-primary">
            @foreach ($typeScale as [$class, $name, $spec])
                <li class="flex flex-wrap items-baseline justify-between gap-4 px-4 py-3">
                    <span class="{{ $class }} text-content-primary">Penjualan hari ini</span>
                    <span class="font-mono text-caption text-content-tertiary">{{ $name }} · {{ $spec }}</span>
                </li>
            @endforeach
        </ul>
    </x-design-system.example>

    <x-design-system.example label="Radius (rounded-*)">
        <ul class="flex flex-wrap gap-4">
            @foreach ($radii as [$class, $name, $value])
                <li class="flex flex-col items-center gap-2">
                    <span class="size-16 border border-brand-300 bg-surface-brand-subtle {{ $class }}"></span>
                    <span class="text-caption text-content-secondary">{{ $name }} · {{ $value }}</span>
                </li>
            @endforeach
        </ul>
    </x-design-system.example>

    <x-design-system.example label="Bayangan (shadow-*)">
        <ul class="flex flex-wrap gap-6">
            @foreach ($shadows as [$class, $name])
                <li class="flex size-28 items-center justify-center rounded-lg bg-surface-primary text-caption text-content-secondary {{ $class }}">{{ $name }}</li>
            @endforeach
        </ul>
    </x-design-system.example>
</x-design-system.section>
