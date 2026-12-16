{{-- A Store row's data state: the Late marker, a new or deactivated Store, or complete. --}}
@props([
    'row',
])

@php
    use App\Enums\StoreStatus;
    use App\Support\Format;
@endphp

@if ($row->isLate)
    <x-nb.badge tone="warning" {{ $attributes }}>Telat{{ $row->lastSalesPullAt ? ' · data '.Format::time($row->lastSalesPullAt) : '' }}</x-nb.badge>
@elseif ($row->status === StoreStatus::NotConnected)
    <x-nb.badge {{ $attributes }}>Toko baru</x-nb.badge>
@elseif ($row->status === StoreStatus::Deactivated)
    <x-nb.badge {{ $attributes }}>Nonaktif</x-nb.badge>
@else
    <x-nb.badge tone="positive" {{ $attributes }}>Lengkap</x-nb.badge>
@endif
