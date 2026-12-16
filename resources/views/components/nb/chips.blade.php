@props([
    'value' => null,
])

{{--
    Single-select filter chips. Selection is held outside the component: bind it with wire:model
    or x-model (x-modelable), or pass an initial :value for client-only use.
--}}
<div
    role="group"
    x-data="{ selected: @js($value) }"
    x-modelable="selected"
    {{ $attributes->class('flex flex-wrap gap-2') }}
>
    {{ $slot }}
</div>
