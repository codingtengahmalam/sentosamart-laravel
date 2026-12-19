@php
    use App\Support\Format;
@endphp

<div class="flex flex-col gap-4">
    @if ($products === null)
        @include('livewire.monitoring.summary.read-failed')
    @else
        <x-nb.meta>Produk dengan penjualan tertinggi hari ini{{ $this->place() ? ' · '.$this->place() : '' }}</x-nb.meta>

        <x-nb.bar-list
            label="Produk terlaris hari ini"
            :items="collect($products)->map(fn ($row) => [
                'label' => $row->name,
                'value' => $row->figures->netSales,
                'display' => Format::rupiahShort($row->figures->netSales),
            ])->all()"
            category-label="Produk"
            value-label="Penjualan"
            format="rupiahShort"
            empty="Belum ada penjualan hari ini"
        />
    @endif
</div>
