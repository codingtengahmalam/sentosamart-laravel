@blaze

@props([
    'numeric' => false,
])

<td {{ $attributes->class([
    'border-b border-stroke-primary px-4 py-3 align-top',
    'text-right tabular-nums whitespace-nowrap' => $numeric,
]) }}>{{ $slot }}</td>
