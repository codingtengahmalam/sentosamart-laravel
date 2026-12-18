@blaze

@props([
    'variant' => 'primary',
    'size' => 'md',
    'iconOnly' => false,
    'href' => null,
    'type' => 'button',
    'pending' => null,
])

{{--
    pending: the Livewire action(s) this button waits on, e.g. pending="save". While the request runs the
    button is disabled (no double submit) but keeps its colors; it only dims if the request takes over 150ms.
--}}

@php
    $disabled = (bool) $attributes->get('disabled', false);

    if ($pending) {
        $attributes = $attributes->merge([
            'wire:loading.attr' => 'disabled',
            'wire:loading.class' => 'is-pending',
            'wire:target' => $pending,
        ]);
    }

    $classes = [
        'inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 whitespace-nowrap border font-semibold transition-[color,background-color,border-color,scale,opacity] duration-150 ease-out motion-safe:not-disabled:active:scale-[0.97] focus-ring [&_svg]:size-4 [&_svg]:shrink-0',
        '[&:disabled:not(.is-pending)]:cursor-not-allowed [&:disabled:not(.is-pending)]:border-transparent [&:disabled:not(.is-pending)]:bg-surface-tertiary [&:disabled:not(.is-pending)]:text-content-tertiary',
        '[&.is-pending]:cursor-progress [&.is-pending]:opacity-70 [&.is-pending]:[transition-delay:0s,0s,0s,0s,150ms]',
        'aria-disabled:pointer-events-none aria-disabled:border-transparent aria-disabled:bg-surface-tertiary aria-disabled:text-content-tertiary',
        match ($size) {
            'sm' => 'h-8 rounded-md text-body-sm font-semibold',
            'lg' => 'h-11 rounded-lg text-body-lg font-semibold',
            default => 'h-10 rounded-button text-button',
        },
        match (true) {
            $iconOnly && $size === 'sm' => 'w-8 px-0',
            $iconOnly && $size === 'lg' => 'w-11 px-0',
            $iconOnly => 'w-10 px-0',
            $variant === 'link' => 'px-0.5',
            $size === 'sm' => 'px-2.5',
            $size === 'lg' => 'px-4',
            default => 'px-3',
        },
        match ($variant) {
            'secondary' => 'border-stroke-primary bg-surface-primary text-content-primary hover:bg-surface-secondary',
            'tertiary' => 'border-transparent bg-transparent text-content-primary hover:bg-surface-tertiary',
            'link' => 'border-transparent bg-transparent text-content-brand underline underline-offset-3',
            'danger' => 'border-transparent bg-negative-solid text-content-on-brand hover:bg-negative-fg',
            default => 'border-transparent bg-surface-brand text-content-on-brand hover:bg-surface-brand-hover',
        },
    ];
@endphp

@if ($href)
    <a
        @unless ($disabled) href="{{ $href }}" @endunless
        @if ($disabled) aria-disabled="true" @endif
        {{ $attributes->except('disabled')->class($classes) }}
    >{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
