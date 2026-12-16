@props([
    'value' => null,
])

{{--
    Underline tabs. Selection is held outside the component: bind it with wire:model or x-model
    (x-modelable), or pass an initial :value for client-only use.
--}}
<div
    role="tablist"
    x-data="{ selected: @js($value) }"
    x-modelable="selected"
    {{ $attributes->class('flex flex-wrap gap-1 border-b border-stroke-primary') }}
>
    {{ $slot }}
</div>
