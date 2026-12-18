@php
    use App\Enums\ExportTable;
    use App\Livewire\Monitoring\Sales;
    use App\Services\Rules\BusinessDay;
    use App\Support\Format;
    use Illuminate\Support\Facades\Route;

    $summary = $figures['summary'] ?? null;
    $isToday = $period->isToday();
    $weekday = Format::weekday($period->referenceTime);
    $versus = $isToday ? 'vs rata-rata '.$weekday : 'vs periode sebelumnya';
    $periodFilters = $isToday ? [] : ['from' => $period->from, 'to' => $period->to];
    $periodLabel = $isToday
        ? Format::date($period->referenceTime, long: true)
        : Format::date(BusinessDay::start($period->from)).' sampai '.Format::date(BusinessDay::start($period->to)).' · '.Format::integer($period->dayCount()).' hari';
    $preset = $this->preset();
    $place = $this->selectedStore?->name ?? $this->selectedRegion?->name;
    $statusHref = Route::has('data-status.index') ? route('data-status.index') : null;
    $series = $isToday ? ['Hari ini', 'Rata-rata '.$weekday.', 4 minggu'] : ['Periode ini', 'Periode sebelumnya'];
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Penjualan" :meta="$periodLabel">
        <x-slot:actions>
            @if ($summary)
                <x-monitoring.freshness :summary="$summary" />
            @endif
            <x-monitoring.period-presets :presets="Sales::PRESETS" :preset="$preset" :choosing-dates="$choosingDates" />
        </x-slot:actions>
    </x-nb.page-header>

    @if ($choosingDates)
        <x-nb.card>
            <x-monitoring.period-dates id="sales" :today="BusinessDay::of($period->referenceTime)" />
        </x-nb.card>
    @endif

    <x-nb.skeleton.group wire:loading wire:target="choosePreset, applyDates" label="Memuat penjualan" class="flex flex-col gap-4">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach (range(1, 4) as $tile)
                <div class="flex flex-col gap-3 rounded-lg border border-stroke-primary bg-surface-primary p-4">
                    <x-nb.skeleton class="w-1/2" />
                    <x-nb.skeleton class="h-8 w-3/4" />
                    <x-nb.skeleton class="w-1/3" />
                </div>
            @endforeach
        </div>
        <div class="flex flex-col gap-3 rounded-lg border border-stroke-primary bg-surface-primary p-5">
            <x-nb.skeleton class="w-1/4" />
            <x-nb.skeleton class="h-52" />
        </div>
    </x-nb.skeleton.group>

    <div wire:loading.remove wire:target="choosePreset, applyDates" class="flex flex-col gap-4">
        @if ($figures === null)
            <x-nb.card title="Penjualan">
                <x-nb.empty-state icon="alert-circle" title="Data penjualan gagal dimuat" description="Server tidak merespons.">
                    <x-slot:action>
                        <x-nb.button variant="secondary" wire:click="$refresh">Coba lagi</x-nb.button>
                    </x-slot:action>
                </x-nb.empty-state>
            </x-nb.card>
        @elseif (! array_key_exists('chart', $figures))
            <x-nb.breadcrumb label="Jejak drill-down" :items="$this->locationTrail()" />

            <x-nb.card>
                @if ($place === null)
                    <x-nb.empty-state icon="database" title="Belum ada toko yang terhubung" description="Angka penjualan muncul setelah tarikan pertama dari sistem toko.">
                        @can('use-control-page')
                            @if (Route::has('control.index'))
                                <x-slot:action>
                                    <x-nb.button :href="route('control.index')" wire:navigate>Jalankan tarikan di Kontrol demo</x-nb.button>
                                </x-slot:action>
                            @endif
                        @endcan
                    </x-nb.empty-state>
                @else
                    <x-nb.empty-state icon="building-store" title="Toko baru, belum ada data" :description="$place.' belum punya penjualan pada periode ini. Angka muncul setelah tarikan pertama.'" />
                @endif
            </x-nb.card>
        @else
            @php
                $comparison = $summary->comparison;
                $completeStores = max(0, $summary->connectedStoreCount - $summary->lateStoreCount);
            @endphp

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-nb.kpi-tile label="Total penjualan" :value="Format::rupiahShort($summary->figures->netSales)" :delta="$comparison?->netSalesChangePercent()" :comparison="$versus" />
                <x-nb.kpi-tile label="Jumlah transaksi" :value="Format::integer($summary->figures->transactions)" :delta="$comparison?->transactionsChangePercent()" :comparison="$versus" />
                <x-nb.kpi-tile
                    label="Rata-rata per transaksi"
                    :value="$summary->figures->averagePerTransaction() === null ? '–' : Format::rupiah($summary->figures->averagePerTransaction())"
                    :delta="$comparison?->averagePerTransactionChangePercent()"
                    :comparison="$versus"
                >
                    <x-slot:sparkline>
                        <x-nb.meta>
                            Member {{ $summary->figures->memberAveragePerTransaction() === null ? '–' : Format::rupiah($summary->figures->memberAveragePerTransaction()) }},
                            non-member {{ $summary->figures->nonMemberAveragePerTransaction() === null ? '–' : Format::rupiah($summary->figures->nonMemberAveragePerTransaction()) }}
                        </x-nb.meta>
                    </x-slot:sparkline>
                </x-nb.kpi-tile>
                <x-nb.kpi-tile label="Toko dengan data lengkap" :value="Format::integer($completeStores).' / '.Format::integer($summary->storeCount)">
                    <x-slot:sparkline>
                        @if ($summary->lateStoreCount > 0)
                            <span class="text-caption text-warning-fg">
                                {{ Format::integer($summary->lateStoreCount) }} toko telat
                                @if ($statusHref)
                                    · <a href="{{ $statusHref }}" wire:navigate class="rounded-sm font-semibold text-warning-fg underline underline-offset-3 focus-ring">lihat</a>
                                @endif
                            </span>
                        @else
                            <x-nb.meta>Semua toko terhubung mengirim data tepat waktu</x-nb.meta>
                        @endif
                    </x-slot:sparkline>
                </x-nb.kpi-tile>
            </div>

            <x-nb.card :title="$this->regionId() === null ? 'Bandingkan wilayah' : 'Bandingkan toko di '.$this->selectedRegion->name">
                <x-slot:actions>
                    <x-nb.legend :items="[['label' => $series[0], 'swatch' => 'brand'], ['label' => $series[1], 'swatch' => 'muted']]" />
                </x-slot:actions>

                <x-nb.grouped-bar-chart
                    :label="$this->regionId() === null ? 'Penjualan per wilayah' : 'Penjualan per toko'"
                    :series="$series"
                    :category-label="$this->regionId() === null ? 'Wilayah' : 'Toko'"
                    format="rupiahShort"
                    :groups="collect($figures['chart'])->map(function ($row) {
                        $change = $row->comparison?->netSalesChangePercent();

                        return [
                            'label' => $row->name,
                            'values' => [$row->figures->netSales, $row->comparison?->baselineNetSales() ?? 0],
                            'meta' => Format::rupiahShort($row->figures->netSales).($change === null ? '' : ', '.Format::delta($change)),
                            'tone' => $change !== null && Format::deltaDirection($change)->tone() === 'negative' ? 'negative' : null,
                        ];
                    })->all()"
                />
            </x-nb.card>

            <x-nb.card>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex min-w-0 flex-col gap-1.5">
                        <h2 class="text-heading-md text-content-primary">Drill-down penjualan</h2>
                        <x-nb.breadcrumb label="Jejak drill-down" :items="$this->locationTrail()" />
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($this->storeId() === null)
                            <x-nb.meta>Pilih baris untuk masuk satu level</x-nb.meta>
                        @endif
                        <x-monitoring.export-buttons :links="match (true) {
                            $this->storeId() !== null => $this->exportLinks(ExportTable::SalesByProduct, ['region' => $this->regionId(), 'store' => $this->storeId(), ...$periodFilters]),
                            $this->regionId() !== null => $this->exportLinks(ExportTable::SalesByStore, ['region' => $this->regionId(), ...$periodFilters]),
                            default => $this->exportLinks(ExportTable::SalesByRegion, $periodFilters),
                        }" />
                    </div>
                </div>

                @if ($this->storeId() !== null)
                    @if ($figures['products'] === [])
                        <x-nb.empty-state icon="tag" title="Belum ada produk terjual" :description="$this->selectedStore->name.' belum menjual apa pun pada periode ini.'" />
                    @else
                        <flux:table :min-width="720" :caption="'Produk di '.$this->selectedStore->name">
                            <flux:table.columns>
                                <flux:table.column>Produk di {{ $this->selectedStore->name }}</flux:table.column>
                                <flux:table.column>Kategori</flux:table.column>
                                <flux:table.column align="end">Terjual</flux:table.column>
                                <flux:table.column align="end">Penjualan</flux:table.column>
                                <flux:table.column align="end">{{ $isToday ? 'vs rata-rata' : 'vs sebelumnya' }}</flux:table.column>
                                <flux:table.column align="end">Stok sekarang</flux:table.column>
                            </flux:table.columns>

                            <flux:table.rows>
                                @foreach ($productPage = $this->paginateRows($figures['products'], 'productsPage') as $row)
                                    <flux:table.row wire:key="product-{{ $row->productId }}">
                                        <flux:table.cell header>
                                            {{ $row->name }}
                                            <x-nb.meta class="font-normal">{{ $row->code }}</x-nb.meta>
                                        </flux:table.cell>
                                        <flux:table.cell>{{ $row->category->value }}</flux:table.cell>
                                        <flux:table.cell align="end">{{ Format::integer($row->quantity) }}</flux:table.cell>
                                        <flux:table.cell align="end">{{ Format::rupiah($row->figures->netSales) }}</flux:table.cell>
                                        <flux:table.cell align="end"><x-nb.delta :value="$row->comparison?->netSalesChangePercent()" /></flux:table.cell>
                                        <flux:table.cell align="end">
                                            @if ($row->currentStock === null)
                                                <span class="text-content-tertiary">–</span>
                                            @elseif ($row->currentStock <= 0)
                                                <span class="font-semibold text-negative-fg">{{ Format::integer($row->currentStock) }}{{ $row->outOfStockSince ? ', habis '.Format::time($row->outOfStockSince) : '' }}</span>
                                            @else
                                                {{ Format::integer($row->currentStock) }}
                                            @endif
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>

                        <x-nb.pagination :paginator="$productPage" label="Halaman produk" noun="produk" />
                    @endif
                @elseif ($this->regionId() !== null)
                    <flux:table :min-width="720" :caption="'Toko di '.$this->selectedRegion->name">
                        <flux:table.columns>
                            <flux:table.column>Toko di {{ $this->selectedRegion->name }}</flux:table.column>
                            <flux:table.column align="end">Penjualan</flux:table.column>
                            <flux:table.column align="end">Transaksi</flux:table.column>
                            <flux:table.column align="end">{{ $isToday ? 'vs rata-rata' : 'vs sebelumnya' }}</flux:table.column>
                            <flux:table.column>Data terakhir</flux:table.column>
                            <flux:table.column><span class="sr-only">Telusuri</span></flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($storePage = $this->paginateRows($figures['chart'], 'storesPage') as $row)
                                <flux:table.row wire:key="store-{{ $row->storeId }}">
                                    <flux:table.cell header>
                                        {{ $row->name }}
                                        <x-nb.meta class="font-normal">{{ $row->code }}</x-nb.meta>
                                    </flux:table.cell>
                                    <flux:table.cell align="end">{{ Format::rupiah($row->figures->netSales) }}</flux:table.cell>
                                    <flux:table.cell align="end">{{ Format::integer($row->figures->transactions) }}</flux:table.cell>
                                    <flux:table.cell align="end"><x-nb.delta :value="$row->comparison?->netSalesChangePercent()" /></flux:table.cell>
                                    <flux:table.cell>
                                        <div class="flex flex-col items-start gap-1">
                                            <span class="tabular-nums">{{ $row->lastSalesPullAt ? Format::time($row->lastSalesPullAt) : '–' }}</span>
                                            @if ($row->isLate || $row->status !== App\Enums\StoreStatus::Connected)
                                                <x-monitoring.data-badge :row="$row" />
                                            @endif
                                        </div>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <x-nb.button variant="tertiary" size="sm" :href="$this->locationUrl($row->regionId, $row->storeId)" wire:navigate :aria-label="'Lihat produk '.$row->name">Lihat produk ›</x-nb.button>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>

                    <x-nb.pagination :paginator="$storePage" label="Halaman toko" noun="toko" />
                @else
                    <flux:table :min-width="720" caption="Penjualan per wilayah">
                        <flux:table.columns>
                            <flux:table.column>Wilayah</flux:table.column>
                            <flux:table.column align="end">Toko</flux:table.column>
                            <flux:table.column align="end">Penjualan</flux:table.column>
                            <flux:table.column align="end">{{ $isToday ? 'vs rata-rata' : 'vs sebelumnya' }}</flux:table.column>
                            <flux:table.column align="end">Porsi member</flux:table.column>
                            <flux:table.column><span class="sr-only">Telusuri</span></flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($regionPage = $this->paginateRows($figures['chart'], 'regionsPage') as $row)
                                <flux:table.row wire:key="region-{{ $row->regionId }}">
                                    <flux:table.cell header>
                                        {{ $row->name }}
                                        @if ($row->lateStoreCount > 0)
                                            <x-nb.badge tone="warning" class="ml-1">{{ Format::integer($row->lateStoreCount) }} telat</x-nb.badge>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell align="end">{{ Format::integer($row->storeCount) }}</flux:table.cell>
                                    <flux:table.cell align="end">{{ Format::rupiah($row->figures->netSales) }}</flux:table.cell>
                                    <flux:table.cell align="end"><x-nb.delta :value="$row->comparison?->netSalesChangePercent()" /></flux:table.cell>
                                    <flux:table.cell align="end">{{ $row->figures->memberShare() === null ? '–' : Format::percent($row->figures->memberShare() * 100) }}</flux:table.cell>
                                    <flux:table.cell>
                                        <x-nb.button variant="tertiary" size="sm" :href="$this->locationUrl($row->regionId)" wire:navigate :aria-label="'Lihat toko di '.$row->name">Lihat toko ›</x-nb.button>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>

                    <x-nb.pagination :paginator="$regionPage" label="Halaman wilayah" noun="wilayah" />
                @endif
            </x-nb.card>
        @endif
    </div>
</div>
