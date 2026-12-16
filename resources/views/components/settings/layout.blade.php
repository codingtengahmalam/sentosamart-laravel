@props([
    'current',
])

{{--
    Settings frame (issue #13): page header, a link-based section navigation and a single content column.
    `current` is the active section key (profile or security). It is passed in rather than read from the
    request so the active state survives Livewire updates, which are served from a different route.
--}}
@php
    /**
     * @var list<array{key: string, label: string, route: string}> $sections
     */
    $sections = [
        ['key' => 'profile', 'label' => __('Profile'), 'route' => 'profile.edit'],
        ['key' => 'security', 'label' => __('Security'), 'route' => 'security.edit'],
    ];
@endphp

<div {{ $attributes->class('flex flex-col gap-5') }}>
    <x-nb.page-header :title="__('Settings')" :meta="__('Manage your profile and account settings')" />

    <nav aria-label="{{ __('Settings') }}" class="flex flex-wrap gap-1 border-b border-stroke-primary">
        @foreach ($sections as $section)
            <a
                href="{{ route($section['route']) }}"
                wire:navigate
                @if ($section['key'] === $current) aria-current="page" @endif
                class="-mb-px rounded-t-md border-b-2 border-transparent px-3 py-2 text-heading-sm whitespace-nowrap text-content-secondary transition-colors hover:text-content-primary focus-ring aria-[current=page]:border-content-brand aria-[current=page]:text-content-brand"
            >{{ $section['label'] }}</a>
        @endforeach
    </nav>

    <div class="flex w-full max-w-2xl flex-col gap-4">
        {{ $slot }}
    </div>
</div>
