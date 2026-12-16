@blaze

{{-- How many stores sent data on time (positive) and how many are late (warning). --}}
@props([
    'label',
    'fresh' => 0,
    'total' => 0,
    'unit' => 'toko',
    'meta' => null,
])

@php
    use App\Support\Chart;

    $late = max(0, $total - $fresh);
    $freshShare = Chart::percent($fresh, $total);
@endphp

<div {{ $attributes->class('flex min-w-0 flex-col gap-2 text-body') }}>
    <div class="flex justify-between gap-2">
        <span class="font-medium text-content-primary">{{ $label }}</span>
        <span class="tabular-nums text-content-primary"><span class="font-bold">{{ number_format($fresh, 0, ',', '.') }}</span> / {{ number_format($total, 0, ',', '.') }} {{ $unit }}</span>
    </div>
    <div aria-hidden="true" class="flex h-2 gap-0.5 rounded-base bg-surface-tertiary">
        @if ($fresh > 0)
            <div data-chart-segment @class(['bg-positive-solid', $late > 0 ? 'rounded-l-base' : 'rounded-base']) style="width: {{ $freshShare }}%"></div>
        @endif
        @if ($late > 0)
            <div data-chart-segment @class(['flex-1 bg-warning-solid', $fresh > 0 ? 'rounded-r-base' : 'rounded-base'])></div>
        @endif
    </div>
    <span class="sr-only">{{ $fresh }} dari {{ $total }} {{ $unit }} tepat waktu, {{ $late }} telat</span>
    @if ($meta)
        <x-nb.meta>{{ $meta }}</x-nb.meta>
    @endif
</div>
