@blaze

@props([
    'selected' => false,
])

<tr
    @if ($selected) aria-current="true" @endif
    {{ $attributes->class([
        'bg-surface-brand-subtle' => $selected,
        'hover:bg-surface-secondary' => ! $selected,
    ]) }}
>{{ $slot }}</tr>
