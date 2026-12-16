@blaze

@props([
    'tone' => 'info',
    'title' => null,
])

@php
    $icon = match ($tone) {
        'positive' => 'check',
        'warning' => 'alert-triangle',
        default => 'alert-circle',
    };
@endphp

<div
    role="{{ in_array($tone, ['warning', 'negative'], true) ? 'alert' : 'status' }}"
    {{ $attributes->class([
        'flex items-start gap-3 rounded-lg border px-3.5 py-3 text-body',
        match ($tone) {
            'positive' => 'border-positive-fg bg-positive-bg text-positive-fg',
            'warning' => 'border-warning-solid bg-warning-bg text-warning-fg',
            'negative' => 'border-negative-solid bg-negative-bg text-negative-fg',
            default => 'border-info-fg bg-info-bg text-info-fg',
        },
    ]) }}
>
    <x-nb.icon :name="$icon" :size="20" />

    <div class="flex min-w-0 flex-col">
        @if ($title)
            <span class="font-semibold">{{ $title }}</span>
        @endif
        <span class="text-content-primary">{{ $slot }}</span>
    </div>
</div>
