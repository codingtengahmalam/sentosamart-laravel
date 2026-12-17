{{-- The chosen-dates form of a page using FiltersByPeriod (`customFrom`, `customTo`, `applyDates`); `today` (Y-m-d) is the latest day it allows. --}}
@props([
    'today',
    'id' => 'period',
])

<form wire:submit="applyDates" {{ $attributes->class('flex flex-wrap items-end gap-3') }}>
    <x-nb.field label="Dari" :for="$id.'-from'" name="customFrom" class="w-full sm:w-48">
        <x-nb.input type="date" :id="$id.'-from'" wire:model="customFrom" :max="$today" />
    </x-nb.field>
    <x-nb.field label="Sampai" :for="$id.'-to'" name="customTo" class="w-full sm:w-48">
        <x-nb.input type="date" :id="$id.'-to'" wire:model="customTo" :max="$today" />
    </x-nb.field>
    <x-nb.button type="submit">Terapkan</x-nb.button>
</form>
