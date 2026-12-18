{{--
    Flux table row, published and restyled to Nabita (ADR 0001).
    selected highlights the row and marks it aria-current; other rows highlight on hover.
--}}
@props([
    'key' => null,
    'sticky' => false,
    'selected' => false,
])

@php
$classes = Flux::classes()
    ->add($selected ? 'bg-surface-brand-subtle' : 'hover:bg-surface-secondary')
    ->add($sticky ? 'last:sticky last:bottom-0 last:z-20' : '')
    ;
@endphp

<tr @if ($key) wire:key="table-{{ $key }}" @endif @if ($selected) aria-current="true" @endif {{ $attributes->class($classes) }} data-flux-row>
    {{ $slot }}
</tr>
