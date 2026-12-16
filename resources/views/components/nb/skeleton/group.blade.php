@blaze

@props([
    'label' => 'Memuat',
])

<div role="status" aria-busy="true" aria-live="polite" {{ $attributes }}>
    <span class="sr-only">{{ $label }}</span>
    {{ $slot }}
</div>
