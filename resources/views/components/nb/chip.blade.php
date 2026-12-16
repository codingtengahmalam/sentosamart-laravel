@aware([
    'value' => null,
])

@props([
    'name' => null,
    'pressed' => null,
    'removable' => false,
    'removeLabel' => 'Hapus',
])

{{--
    A filter chip (a toggle with aria-pressed), or with `removable` a static chip with an × button,
    e.g. a chosen recipient. On a removable chip, `class` and `style` go to the chip and every other
    attribute (wire:click, x-on:click) to the remove button, whose accessible name is `remove-label`.
--}}
@php
    $isPressed = $pressed ?? ($name !== null && $value === $name);
    $chipClasses = 'inline-flex items-center gap-1 rounded-full border border-stroke-primary bg-surface-primary py-2 text-body-sm font-semibold whitespace-nowrap text-content-primary';
@endphp

@if ($removable)
    <span {{ $attributes->only(['class', 'style'])->class([$chipClasses, 'pr-2 pl-3']) }}>
        {{ $slot }}
        <button
            type="button"
            aria-label="{{ $removeLabel }}"
            {{ $attributes->except(['class', 'style'])->class('inline-flex size-5 cursor-pointer items-center justify-center rounded-full text-content-secondary transition-colors hover:bg-surface-tertiary hover:text-content-primary focus-ring') }}
        >
            <x-nb.icon name="x" :size="14" />
        </button>
    </span>
@else
    <button
        type="button"
        aria-pressed="{{ $isPressed ? 'true' : 'false' }}"
        @if ($name !== null && $pressed === null)
            x-bind:aria-pressed="selected === @js($name) ? 'true' : 'false'"
            x-on:click="selected = @js($name)"
        @endif
        {{ $attributes->class([$chipClasses, 'cursor-pointer px-3 transition-colors hover:bg-surface-secondary focus-ring aria-pressed:border-content-primary aria-pressed:bg-content-primary aria-pressed:text-surface-primary']) }}
    >{{ $slot }}</button>
@endif
