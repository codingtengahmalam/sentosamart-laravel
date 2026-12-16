@props([
    'status',
])

@if ($status)
    <x-nb.alert tone="positive" {{ $attributes }}>{{ $status }}</x-nb.alert>
@endif
