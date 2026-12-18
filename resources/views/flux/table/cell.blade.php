{{--
    Flux table cell, published and restyled to the Nabita table cell (ADR 0001).
    - align="end": right-aligned numbers with tabular figures.
    - variant="strong": emphasised text.
    - header: renders <th scope="row"> for the row's identifying cell (Nabita addition).
--}}
@props([
    'align' => 'start',
    'variant' => null,
    'sticky' => false,
    'header' => false,
])

@php
$classes = Flux::classes()
    ->add('border-b border-stroke-primary px-4 py-3 align-top')
    ->add(match($align) {
        'center' => 'text-center',
        'end', 'right' => 'text-right tabular-nums whitespace-nowrap',
        default => $header ? 'text-left' : '',
    })
    ->add($header ? 'font-semibold text-content-primary' : '')
    ->add($variant === 'strong' ? 'font-semibold text-content-primary' : '')
    ->add($sticky ? 'z-10 bg-surface-primary first:sticky first:left-0 last:sticky last:right-0' : '')
    ;
@endphp

@if ($header)
    <th scope="row" {{ $attributes->class($classes) }} data-flux-cell>{{ $slot }}</th>
@else
    <td {{ $attributes->class($classes) }} data-flux-cell>{{ $slot }}</td>
@endif
