{{--
    Akses ditolak (Nabita screen 14): a feature the user's Role can't use. Every Role sees every
    Store (ADR 0007), so the copy is about the feature, never about a location.
--}}
@php
    $user = auth()->user();
    $roleLabel = $user?->role?->label();
@endphp

@if ($user)
    <x-layouts::app title="Akses ditolak" :breadcrumbs="[['label' => 'Akses ditolak']]">
        <div class="flex justify-center px-0 py-12 sm:py-24">
            @include('errors.partials.access-denied', ['roleLabel' => $roleLabel])
        </div>
    </x-layouts::app>
@else
    <x-layouts::auth.simple title="Akses ditolak">
        @include('errors.partials.access-denied', ['roleLabel' => null])
    </x-layouts::auth.simple>
@endif
