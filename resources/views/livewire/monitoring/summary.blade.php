@php
    use App\Support\Format;
    use Illuminate\Support\Facades\Route;

    $summary = $figures['summary'] ?? null;
    $weekday = Format::weekday($referenceTime);
    $versus = 'vs rata-rata '.$weekday;
    $place = $this->selectedStore?->name ?? $this->selectedRegion?->name;
    $statusHref = Route::has('data-status.index') ? route('data-status.index') : null;
    $salesHref = route('sales.index', ['region' => $this->regionId() ?? '', 'store' => $this->storeId()]);
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header
        title="Ringkasan hari ini"
        :meta="Format::date($referenceTime, long: true).($summary ? ' · '.Format::integer($summary->regionCount).' wilayah, '.Format::integer($summary->storeCount).' toko' : '')"
    >
        <x-slot:actions>
            @if ($summary)
                <x-monitoring.freshness :summary="$summary" />
            @endif
            <x-nb.button variant="secondary" :href="$salesHref" wire:navigate>Telusuri penjualan</x-nb.button>
            @if (Route::has('reports.index'))
                @can('download-reports')
                    <x-nb.button :href="route('reports.index')" wire:navigate>Buat laporan PDF</x-nb.button>
                @endcan
            @endif
        </x-slot:actions>
    </x-nb.page-header>

    <x-nb.breadcrumb label="Lokasi" :items="$this->locationTrail()" />

    @if ($figures === null)
        <x-nb.card title="Ringkasan hari ini">
            <x-nb.empty-state icon="alert-circle" title="Data penjualan gagal dimuat" description="Server tidak merespons.">
                <x-slot:action>
                    <x-nb.button variant="secondary" wire:click="$refresh">Coba lagi</x-nb.button>
                </x-slot:action>
            </x-nb.empty-state>
        </x-nb.card>
    @elseif ($summary->connectedStoreCount === 0)
        <x-nb.card>
            @if ($place === null)
                <x-nb.empty-state icon="database" title="Belum ada toko yang terhubung" description="Angka penjualan muncul setelah tarikan pertama dari sistem toko.">
                    @can('use-control-page')
                        @if (Route::has('control.index'))
                            <x-slot:action>
                                <x-nb.button :href="route('control.index')" wire:navigate>Jalankan tarikan di Data source</x-nb.button>
                            </x-slot:action>
                        @endif
                    @endcan
                </x-nb.empty-state>
            @else
                <x-nb.empty-state icon="building-store" title="Toko baru, belum ada data" :description="$place.' belum terhubung. Angka penjualan muncul setelah tarikan pertama.'" />
            @endif
        </x-nb.card>
    @else
        @php
            $comparison = $summary->comparison;
            $days = collect($figures['days']);
            $dayLabels = $days->keys()->map(fn (string $day): string => Format::date(App\Services\Rules\BusinessDay::start($day)))->all();
        @endphp

        @if ($summary->lateStoreCount > 0)
            <x-nb.alert tone="warning" title="Data belum lengkap">
                {{ Format::integer($summary->lateStoreCount) }} toko telat lebih dari 2 jam. Angka hari ini belum lengkap.
                @if ($statusHref)
                    <a href="{{ $statusHref }}" wire:navigate class="rounded-sm font-semibold text-content-brand underline underline-offset-3 focus-ring">Lihat toko</a>
                @endif
            </x-nb.alert>
        @endif

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-nb.kpi-tile label="Penjualan" :value="Format::rupiahShort($summary->figures->netSales)" :delta="$comparison?->netSalesChangePercent()" :comparison="$versus">
                <x-slot:sparkline>
                    <x-nb.sparkline label="Penjualan 7 hari" :values="$days->map->netSales->values()->all()" :labels="$dayLabels" format="rupiahShort" current />
                </x-slot:sparkline>
            </x-nb.kpi-tile>
            <x-nb.kpi-tile label="Transaksi" :value="Format::integer($summary->figures->transactions)" :delta="$comparison?->transactionsChangePercent()" :comparison="$versus">
                <x-slot:sparkline>
                    <x-nb.sparkline label="Transaksi 7 hari" :values="$days->map->transactions->values()->all()" :labels="$dayLabels" current />
                </x-slot:sparkline>
            </x-nb.kpi-tile>
            <x-nb.kpi-tile
                label="Rata-rata per transaksi"
                :value="$summary->figures->averagePerTransaction() === null ? '–' : Format::rupiah($summary->figures->averagePerTransaction())"
                :delta="$comparison?->averagePerTransactionChangePercent()"
                :comparison="$versus"
            >
                <x-slot:sparkline>
                    <x-nb.sparkline label="Rata-rata per transaksi 7 hari" :values="$days->map(fn ($day) => $day->averagePerTransaction() ?? 0)->values()->all()" :labels="$dayLabels" format="rupiahShort" current />
                </x-slot:sparkline>
            </x-nb.kpi-tile>
            <x-nb.kpi-tile
                label="Porsi penjualan member"
                :value="$summary->figures->memberShare() === null ? '–' : Format::percent($summary->figures->memberShare() * 100)"
                :delta="$comparison?->memberSharePoints()"
                unit="points"
                :comparison="$versus"
            >
                <x-slot:sparkline>
                    <x-nb.sparkline label="Porsi penjualan member 7 hari" :values="$days->map(fn ($day) => ($day->memberShare() ?? 0) * 100)->values()->all()" :labels="$dayLabels" :format="fn ($value) => Format::percent($value)" current />
                </x-slot:sparkline>
            </x-nb.kpi-tile>
        </div>

        <x-nb.card>
            <x-nb.tabs wire:model.live="tab" :value="$tab" aria-label="Rincian ringkasan">
                @foreach (App\Livewire\Monitoring\Summary::TABS as $name => $label)
                    <x-nb.tabs.tab :name="$name" :id="'tab-'.$name" aria-controls="panel-summary">{{ $label }}</x-nb.tabs.tab>
                @endforeach
            </x-nb.tabs>

            <div id="panel-summary" role="tabpanel" aria-labelledby="tab-{{ $tab }}">
                @switch ($tab)
                    @case ('locations')
                        <livewire:monitoring.summary.locations-tab :region-id="$this->regionId()" :store-id="$this->storeId()" :key="'summary-locations-'.$this->regionId().'-'.$this->storeId()" />
                        @break
                    @case ('products')
                        <livewire:monitoring.summary.products-tab :region-id="$this->regionId()" :store-id="$this->storeId()" :key="'summary-products-'.$this->regionId().'-'.$this->storeId()" />
                        @break
                    @case ('alerts')
                        <livewire:monitoring.summary.alerts-tab :region-id="$this->regionId()" :store-id="$this->storeId()" :key="'summary-alerts-'.$this->regionId().'-'.$this->storeId()" />
                        @break
                    @default
                        <livewire:monitoring.summary.hourly-tab :region-id="$this->regionId()" :store-id="$this->storeId()" :key="'summary-hourly-'.$this->regionId().'-'.$this->storeId()" />
                @endswitch
            </div>
        </x-nb.card>
    @endif
</div>
