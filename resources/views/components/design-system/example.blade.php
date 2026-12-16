@props([
    'label',
])

<div {{ $attributes->class('flex flex-col gap-3') }}>
    <h3 class="text-heading-sm text-content-secondary">{{ $label }}</h3>
    {{ $slot }}
</div>
