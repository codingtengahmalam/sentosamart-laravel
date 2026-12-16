@blaze

{{-- A change against the baseline in a table cell ("▲ 3,1%"), or `empty` without a baseline. --}}
@props([
    'value' => null,
    'unit' => 'percent',
    'empty' => '–',
])

@php
    use App\Support\Format;

    $tone = $value === null ? null : Format::deltaDirection($value)->tone();
@endphp

<span {{ $attributes->class([
    'text-content-tertiary' => $value === null,
    'text-positive-fg' => $tone === 'positive',
    'font-semibold text-negative-fg' => $tone === 'negative',
    'text-content-secondary' => $value !== null && ! in_array($tone, ['positive', 'negative'], true),
]) }}>{{ $value === null ? $empty : Format::delta($value, $unit) }}</span>
