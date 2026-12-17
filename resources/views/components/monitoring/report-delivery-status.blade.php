@props(['delivery'])

@php
    use App\Enums\ReportDeliveryStatus;

    $label = $delivery->status === ReportDeliveryStatus::Failed && $delivery->attempts > 0
        ? $delivery->status->label().' setelah '.$delivery->attempts.' kali'
        : $delivery->status->label();
@endphp

<x-nb.badge :tone="$delivery->status->tone()" {{ $attributes }}>{{ $label }}</x-nb.badge>
