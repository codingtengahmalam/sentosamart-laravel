@blaze

@props([
    'name' => null,
    'initials' => null,
    'size' => 32,
])

@php
    $initials ??= collect(preg_split('/\s+/', trim((string) $name)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
@endphp

<span
    aria-hidden="true"
    {{ $attributes->class([
        'inline-flex shrink-0 items-center justify-center rounded-full select-none',
        'size-10 bg-surface-brand-subtle text-label font-bold text-content-brand' => (int) $size === 40,
        'size-8 bg-surface-tertiary text-caption font-semibold text-content-primary' => (int) $size !== 40,
    ]) }}
>{{ $initials }}</span>
