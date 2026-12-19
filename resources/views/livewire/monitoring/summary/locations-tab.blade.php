@php
    use App\Enums\ExportTable;
    use App\Support\Format;

    $weekday = Format::weekday($referenceTime);
    $versus = 'vs rata-rata '.$weekday;
    $atRegion = $this->regionId !== null;
    $regionName = $this->selectedRegion?->name;
@endphp

<div class="flex flex-col gap-6">
    @if ($figures === null)
        @include('livewire.monitoring.summary.read-failed')
    @else
        @php
            $comparisonRows = $atRegion ? $figures['stores'] : $figures['regions'];
            $hasComparisonMarker = collect($comparisonRows)->contains(fn ($row) => $row->comparison !== null);
            $salesHref = route('sales.index', ['region' => $this->regionId ?? '', 'store' => $this->storeId]);
        @endphp

        <section class="flex flex-col gap-4" aria-labelledby="summary-comparison-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="summary-comparison-title" class="text-heading-md text-content-primary">{{ $atRegion ? 'Penjualan per toko di '.$regionName : 'Penjualan per wilayah' }}</h2>
                <x-nb.legend :items="array_values(array_filter([
                    ['label' => 'Hari ini', 'swatch' => 'brand'],
                    $hasComparisonMarker ? ['label' => 'Rata-rata '.$weekday, 'swatch' => 'average'] : null,
                ]))" />
            </div>

            <x-nb.bar-list
                :label="$atRegion ? 'Penjualan per toko hari ini' : 'Penjualan per wilayah hari ini'"
                :items="collect($comparisonRows)->map(fn ($row) => $atRegion
                    ? [
                        'label' => $row->name,
                        'value' => $row->figures->netSales,
                        'display' => Format::rupiahShort($row->figures->netSales),
                        'marker' => $row->comparison?->baselineNetSales(),
                        'delta' => $row->isLate ? null : $row->comparison?->netSalesChangePercent(),
                    ]
                    : [
                        'label' => $row->name,
                        'meta' => Format::integer($row->storeCount).' toko'.($row->netSalesPerStore() === null ? '' : ' · '.Format::rupiahShort($row->netSalesPerStore()).' per toko'),
                        'value' => $row->figures->netSales,
                        'display' => Format::rupiahShort($row->figures->netSales),
                        'marker' => $row->comparison?->baselineNetSales(),
                        'delta' => $row->comparison?->netSalesChangePercent(),
                    ])->all()"
                :category-label="$atRegion ? 'Toko' : 'Wilayah'"
                value-label="Penjualan"
                :marker-label="'Rata-rata '.$weekday"
                format="rupiahShort"
            />

            <div class="flex justify-end">
                <a href="{{ $salesHref }}" wire:navigate class="rounded-sm text-body font-semibold text-content-brand hover:text-surface-brand-hover focus-ring">
                    {{ $atRegion ? 'Bandingkan toko' : 'Bandingkan wilayah' }}
                </a>
            </div>
        </section>

        <section class="flex flex-col gap-4 border-t border-stroke-primary pt-6" aria-labelledby="summary-stores-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="summary-stores-title" class="text-heading-md text-content-primary">{{ $atRegion ? 'Toko di '.$regionName : 'Toko hari ini' }}</h2>
                <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::SalesByStore, ['region' => $this->regionId])" />
            </div>

            @if ($figures['stores'] === [])
                <x-nb.empty-state icon="building-store" title="Belum ada toko" />
            @else
                <flux:table :min-width="640" :caption="'Penjualan toko hari ini'">
                    <flux:table.columns>
                        <flux:table.column>Toko</flux:table.column>
                        <flux:table.column align="end">Penjualan hari ini</flux:table.column>
                        <flux:table.column align="end">{{ $versus }}</flux:table.column>
                        <flux:table.column align="end">Porsi member</flux:table.column>
                        <flux:table.column>Data</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($storePage = $this->paginateRows($figures['stores'], 'storesPage') as $row)
                            <flux:table.row wire:key="store-{{ $row->storeId }}" :selected="$row->storeId === $this->storeId">
                                <flux:table.cell header>
                                    <a href="{{ $this->summaryUrl($row->regionId, $row->storeId, 'locations') }}" wire:navigate class="rounded-sm text-content-brand hover:text-surface-brand-hover focus-ring">{{ $row->name }}</a>
                                    <x-nb.meta class="font-normal">
                                        @if ($atRegion)
                                            {{ $row->code }}
                                        @else
                                            <a href="{{ $this->summaryUrl($row->regionId, tab: 'locations') }}" wire:navigate class="rounded-sm hover:text-content-brand focus-ring">{{ $row->regionName }}</a>
                                        @endif
                                    </x-nb.meta>
                                </flux:table.cell>
                                <flux:table.cell align="end">{{ Format::rupiah($row->figures->netSales) }}</flux:table.cell>
                                <flux:table.cell align="end">
                                    @if ($row->isLate)
                                        <span class="text-content-tertiary">belum lengkap</span>
                                    @else
                                        <x-nb.delta :value="$row->comparison?->netSalesChangePercent()" />
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell align="end">{{ $row->figures->memberShare() === null ? '–' : Format::percent($row->figures->memberShare() * 100) }}</flux:table.cell>
                                <flux:table.cell><x-monitoring.data-badge :row="$row" /></flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>

                <x-nb.pagination :paginator="$storePage" label="Halaman penjualan toko hari ini" noun="toko" />
            @endif
        </section>
    @endif
</div>
