@blaze

@props([
    'at' => null,
    'subject' => 'Data',
])

@php
    use App\Support\Format;
@endphp

<x-nb.badge tone="positive" {{ $attributes }}>
    <span aria-hidden="true" class="size-1.5 shrink-0 rounded-full bg-positive-solid"></span>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif ($at)
        <span>{{ $subject }} per <time datetime="{{ $at->format(DATE_ATOM) }}">{{ Format::time($at) }}</time></span>
    @endif
</x-nb.badge>
