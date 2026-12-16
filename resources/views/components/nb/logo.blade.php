@blaze

@props([
    'size' => 36,
    'wordmark' => false,
    'subtitle' => null,
    'inverse' => false,
])

@php
    $name = 'Sentosa Mart';
@endphp

<span {{ $attributes->class('inline-flex items-center gap-3') }}>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 48 48"
        width="{{ $size }}"
        height="{{ $size }}"
        class="shrink-0"
        @if ($wordmark) aria-hidden="true" @else role="img" aria-label="{{ $name }}" @endif
    >
        <rect width="48" height="48" rx="24" @class(['fill-surface-brand' => ! $inverse, 'fill-surface-primary' => $inverse]) />
        <path
            d="M31 15.5c-1.6-1.6-4-2.5-7-2.5-4.4 0-7.5 2.4-7.5 5.8 0 7.4 15 4.2 15 11.4 0 3.6-3.3 5.8-7.8 5.8-3.2 0-5.9-1-7.7-2.8"
            fill="none"
            stroke-width="3.4"
            stroke-linecap="round"
            @class(['stroke-content-on-brand' => ! $inverse, 'stroke-content-brand' => $inverse])
        />
        <circle cx="33.5" cy="14" r="2.6" class="fill-brand-accent" />
    </svg>

    @if ($wordmark)
        <span class="flex flex-col">
            <span @class(['text-heading-sm', 'text-content-primary' => ! $inverse, 'text-content-on-brand' => $inverse])>{{ $name }}</span>
            @if ($subtitle)
                <span @class(['text-caption', 'text-content-tertiary' => ! $inverse, 'text-brand-200' => $inverse])>{{ $subtitle }}</span>
            @endif
        </span>
    @endif
</span>
