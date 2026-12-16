@blaze

@props([
    'tone' => 'neutral',
])

<span {{ $attributes->class([
    'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-caption font-medium whitespace-nowrap',
    match ($tone) {
        'brand' => 'bg-surface-brand-subtle text-content-brand',
        'positive' => 'bg-positive-bg text-positive-fg',
        'warning' => 'bg-warning-bg text-warning-fg',
        'negative' => 'bg-negative-bg text-negative-fg',
        'info' => 'bg-info-bg text-info-fg',
        default => 'bg-surface-tertiary text-content-primary',
    },
]) }}>{{ $slot }}</span>
