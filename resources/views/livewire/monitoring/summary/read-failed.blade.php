{{-- A Ringkasan tab whose read failed: the KPI tiles above still stand, and "Coba lagi" re-reads only this tab. --}}
<x-nb.empty-state icon="alert-circle" title="Data gagal dimuat" description="Server tidak merespons.">
    <x-slot:action>
        <x-nb.button variant="secondary" wire:click="$refresh">Coba lagi</x-nb.button>
    </x-slot:action>
</x-nb.empty-state>
