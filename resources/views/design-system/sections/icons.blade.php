@php
    /**
     * @var list<string> $icons
     */
    $icons = [
        'home', 'chart-line', 'building-store', 'tag', 'user', 'chevron-down',
        'alert-triangle', 'file', 'file-x', 'lock', 'alert-circle', 'database',
        'bell', 'search', 'check', 'menu', 'x', 'settings', 'logout',
        'eye', 'eye-off', 'fingerprint', 'key', 'trash', 'plus', 'copy', 'refresh',
    ];
@endphp

<x-design-system.section id="icons" title="Ikon dan logo" description="x-nb.icon: ikon Tabler inline (MIT), 24×24, stroke 1.8, mengikuti warna teks. x-nb.logo: tanda bulat dengan titik kuning, juga dipakai sebagai favicon.">
    <x-design-system.example label="Ikon (ukuran 20, warna mengikuti teks)">
        <ul class="grid grid-cols-3 gap-3 sm:grid-cols-5 lg:grid-cols-8">
            @foreach ($icons as $icon)
                <li class="flex flex-col items-center gap-2 rounded-lg border border-stroke-primary bg-surface-primary px-2 py-4 text-content-primary">
                    <x-nb.icon :name="$icon" />
                    <span class="font-mono text-caption text-content-secondary">{{ $icon }}</span>
                </li>
            @endforeach
        </ul>
    </x-design-system.example>

    <x-design-system.example label="Ukuran dan warna">
        <div class="flex flex-wrap items-center gap-6 rounded-lg border border-stroke-primary bg-surface-primary p-6">
            <x-nb.icon name="bell" :size="16" class="text-content-secondary" />
            <x-nb.icon name="bell" :size="18" class="text-content-primary" />
            <x-nb.icon name="bell" :size="24" class="text-content-brand" />
            <x-nb.icon name="alert-triangle" :size="24" class="text-warning-fg" />
            <x-nb.icon name="alert-circle" :size="24" class="text-negative-fg" />
            <x-nb.icon name="check" :size="24" class="text-positive-fg" />
        </div>
    </x-design-system.example>

    <x-design-system.example label="Logo di latar terang">
        <div class="flex flex-wrap items-center gap-8 rounded-lg border border-stroke-primary bg-surface-primary p-6">
            @foreach ([96, 48, 36, 32, 20] as $size)
                <x-nb.logo :size="$size" />
            @endforeach
            <x-nb.logo wordmark subtitle="Back office" />
            <x-nb.logo wordmark :size="32" />
        </div>
    </x-design-system.example>

    <x-design-system.example label="Logo di latar brand">
        <div class="flex flex-wrap items-center gap-8 rounded-lg bg-surface-brand p-6">
            @foreach ([96, 48, 36, 32, 20] as $size)
                <x-nb.logo :size="$size" inverse />
            @endforeach
            <x-nb.logo wordmark subtitle="Back office" inverse />
        </div>
    </x-design-system.example>
</x-design-system.section>
