@blaze

@props([
    'tone' => 'negative',
    'value',
    'href' => null,
    'link' => null,
])

<div {{ $attributes->class([
    'flex min-w-0 flex-col gap-1 rounded-lg px-4 py-3 text-body text-content-primary',
    match ($tone) {
        'warning' => 'bg-warning-bg',
        'info' => 'bg-info-bg',
        default => 'bg-negative-bg',
    },
]) }}>
    <span @class([
        'text-display-md tracking-heading tabular-nums',
        match ($tone) {
            'warning' => 'text-warning-fg',
            'info' => 'text-info-fg',
            default => 'text-negative-fg',
        },
    ])>{{ $value }}</span>
    <p>{{ $slot }}</p>

    @if ($href && $link)
        <a href="{{ $href }}" class="self-start rounded-sm font-semibold text-content-brand underline underline-offset-3 transition-colors hover:text-surface-brand-hover focus-ring">{{ $link }}</a>
    @endif
</div>
