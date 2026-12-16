@aware([
    'value' => null,
])

@props([
    'name' => null,
    'pressed' => null,
])

@php
    $isPressed = $pressed ?? ($name !== null && $value === $name);
@endphp

<button
    type="button"
    aria-pressed="{{ $isPressed ? 'true' : 'false' }}"
    @if ($name !== null && $pressed === null)
        x-bind:aria-pressed="selected === @js($name) ? 'true' : 'false'"
        x-on:click="selected = @js($name)"
    @endif
    {{ $attributes->class('inline-flex cursor-pointer items-center gap-1 rounded-full border border-stroke-primary bg-surface-primary px-3 py-2 text-body-sm font-semibold whitespace-nowrap text-content-primary transition-colors hover:bg-surface-secondary focus-ring aria-pressed:border-content-primary aria-pressed:bg-content-primary aria-pressed:text-surface-primary') }}
>{{ $slot }}</button>
