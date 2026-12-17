{{-- The period buttons of a page using FiltersByPeriod: the presets and "Pilih tanggal". --}}
@props([
    'presets',
    'preset' => null,
    'choosingDates' => false,
])

<x-nb.button-group aria-label="Periode" {{ $attributes }}>
    @foreach ($presets as $days => $label)
        <x-nb.button-group.item :pressed="! $choosingDates && $preset === $days" wire:click="choosePreset({{ $days }})">{{ $label }}</x-nb.button-group.item>
    @endforeach
    <x-nb.button-group.item :pressed="$choosingDates" wire:click="chooseDates">Pilih tanggal</x-nb.button-group.item>
</x-nb.button-group>
