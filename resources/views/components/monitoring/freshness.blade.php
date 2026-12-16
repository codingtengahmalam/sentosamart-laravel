{{-- The data-freshness pill of a sales read: the Late Stores when there are any, otherwise the oldest last sales Pull (with its date when it was before today). --}}
@props([
    'summary',
])

@php
    use App\Monitoring\Rules\BusinessDay;
    use App\Support\Format;

    $oldest = $summary->oldestLastSalesPullAt;
@endphp

@if ($summary->lateStoreCount > 0)
    <x-nb.badge tone="warning" {{ $attributes }}>
        <span aria-hidden="true" class="size-1.5 shrink-0 rounded-full bg-warning-solid"></span>
        <span>{{ Format::integer($summary->lateStoreCount) }} toko telat</span>
    </x-nb.badge>
@elseif ($oldest && BusinessDay::of($oldest) === $summary->period->today)
    <x-nb.freshness-pill :at="$oldest" subject="Penjualan" {{ $attributes }} />
@elseif ($oldest)
    <x-nb.freshness-pill {{ $attributes }}>
        <span>Penjualan per <time datetime="{{ $oldest->format(DATE_ATOM) }}">{{ Format::date($oldest) }}, {{ Format::time($oldest) }}</time></span>
    </x-nb.freshness-pill>
@endif
