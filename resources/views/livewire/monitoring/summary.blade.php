@php
    use App\Enums\ExportTable;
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
                                <x-nb.button :href="route('control.index')" wire:navigate>Jalankan tarikan di Kontrol demo</x-nb.button>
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

            $hours = collect($figures['hours']);
            $firstHour = $hours->first(fn ($row) => $row->netSales !== 0 || ($row->weekdayAverage ?? 0) !== 0)?->hour ?? 0;
            $currentHour = intdiv(App\Services\Rules\BusinessDay::secondsIntoDay($referenceTime), 3600);
            $shownHours = $hours->filter(fn ($row) => $row->hour >= min($firstHour, $currentHour) && $row->hour <= $currentHour)->values();
            $shownHours = $shownHours->contains(fn ($row) => $row->netSales !== 0 || ($row->weekdayAverage ?? 0) !== 0) ? $shownHours : collect();
            $hasAverage = $shownHours->contains(fn ($row) => $row->weekdayAverage !== null);

            $comparisonRows = $this->regionId() === null ? $figures['regions'] : $figures['stores'];
            $hasComparisonMarker = collect($comparisonRows)->contains(fn ($row) => $row->comparison !== null);
            $alertsTo = $summary->period->today;
            $alertsFrom = App\Services\Rules\BusinessDay::addDays($alertsTo, 1 - App\Livewire\Monitoring\Summary::LATEST_ALERT_DAYS);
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

        <x-nb.card title="Penjualan per jam">
            <x-slot:actions>
                <x-nb.legend :items="array_values(array_filter([
                    ['label' => 'Hari ini', 'swatch' => 'brand'],
                    ['label' => 'Jam berjalan', 'swatch' => 'striped'],
                    $hasAverage ? ['label' => 'Rata-rata '.$weekday, 'swatch' => 'average'] : null,
                ]))" />
            </x-slot:actions>

            <x-nb.bar-chart
                label="Penjualan per jam hari ini"
                :values="$shownHours->pluck('netSales')->all()"
                :labels="$shownHours->map(fn ($row) => sprintf('%02d', $row->hour))->all()"
                :average="$hasAverage ? $shownHours->map(fn ($row) => $row->weekdayAverage ?? 0)->all() : null"
                :average-label="'Rata-rata '.$weekday"
                category-label="Jam"
                value-label="Penjualan"
                format="rupiahShort"
                current
                empty="Belum ada penjualan hari ini"
            />
        </x-nb.card>

        <div class="grid items-start gap-3 xl:grid-cols-[3fr_2fr]">
            <x-nb.card :title="$this->regionId() === null ? 'Penjualan per wilayah' : 'Penjualan per toko di '.$this->selectedRegion->name">
                <x-slot:actions>
                    <x-nb.legend :items="array_values(array_filter([
                        ['label' => 'Hari ini', 'swatch' => 'brand'],
                        $hasComparisonMarker ? ['label' => 'Rata-rata '.$weekday, 'swatch' => 'average'] : null,
                    ]))" />
                </x-slot:actions>

                <x-nb.bar-list
                    :label="$this->regionId() === null ? 'Penjualan per wilayah hari ini' : 'Penjualan per toko hari ini'"
                    :items="collect($comparisonRows)->map(fn ($row) => $this->regionId() === null
                        ? [
                            'label' => $row->name,
                            'meta' => Format::integer($row->storeCount).' toko'.($row->netSalesPerStore() === null ? '' : ' · '.Format::rupiahShort($row->netSalesPerStore()).' per toko'),
                            'value' => $row->figures->netSales,
                            'display' => Format::rupiahShort($row->figures->netSales),
                            'marker' => $row->comparison?->baselineNetSales(),
                            'delta' => $row->comparison?->netSalesChangePercent(),
                        ]
                        : [
                            'label' => $row->name,
                            'value' => $row->figures->netSales,
                            'display' => Format::rupiahShort($row->figures->netSales),
                            'marker' => $row->comparison?->baselineNetSales(),
                            'delta' => $row->isLate ? null : $row->comparison?->netSalesChangePercent(),
                        ])->all()"
                    :category-label="$this->regionId() === null ? 'Wilayah' : 'Toko'"
                    value-label="Penjualan"
                    :marker-label="'Rata-rata '.$weekday"
                    format="rupiahShort"
                />

                <div class="flex justify-end">
                    <a href="{{ $salesHref }}" wire:navigate class="rounded-sm text-body font-semibold text-content-brand hover:text-surface-brand-hover focus-ring">
                        {{ $this->regionId() === null ? 'Bandingkan wilayah' : 'Bandingkan toko' }}
                    </a>
                </div>
            </x-nb.card>

            <div class="flex min-w-0 flex-col gap-3">
                <x-nb.card title="Produk terlaris hari ini" :meta="$place">
                    <x-nb.bar-list
                        label="Produk terlaris hari ini"
                        :items="collect($figures['products'])->map(fn ($row) => [
                            'label' => $row->name,
                            'value' => $row->figures->netSales,
                            'display' => Format::rupiahShort($row->figures->netSales),
                        ])->all()"
                        category-label="Produk"
                        value-label="Penjualan"
                        format="rupiahShort"
                        empty="Belum ada penjualan hari ini"
                    />
                </x-nb.card>

                <x-nb.card title="Alert terbaru" :meta="Format::integer(App\Livewire\Monitoring\Summary::LATEST_ALERT_DAYS).' hari terakhir, semua toko'">
                    @if (Route::has('alerts.index'))
                        <x-slot:actions>
                            <a href="{{ route('alerts.index', ['from' => $alertsFrom, 'to' => $alertsTo]) }}" wire:navigate class="rounded-sm text-body font-semibold text-content-brand hover:text-surface-brand-hover focus-ring">Semua alert</a>
                        </x-slot:actions>
                    @endif

                    @if ($figures['alerts'] === [])
                        <x-nb.empty-state icon="bell" title="Belum ada alert" description="Stok habis, penjualan turun dan data telat muncul di sini." />
                    @else
                        <ul class="-mt-2 flex flex-col">
                            @foreach ($figures['alerts'] as $alert)
                                <li wire:key="latest-alert-{{ $alert->alertId }}" @class(['flex flex-col gap-1.5 py-2.5', 'border-b border-stroke-primary' => ! $loop->last])>
                                    <div class="flex items-center justify-between gap-2">
                                        <x-nb.badge :tone="$alert->kind->tone()">{{ $alert->kind->label() }}</x-nb.badge>
                                        <x-nb.meta>
                                            <time datetime="{{ $alert->occurredAt->format(DATE_ATOM) }}">{{ App\Services\Rules\BusinessDay::of($alert->occurredAt) === $alertsTo ? Format::time($alert->occurredAt) : Format::date($alert->occurredAt).', '.Format::time($alert->occurredAt) }}</time>
                                        </x-nb.meta>
                                    </div>
                                    <span class="font-medium text-content-primary">{{ $alert->headline() }}, {{ $alert->storeName }}</span>
                                    <x-nb.meta>{{ $alert->recipients === '' ? 'Tidak ada penerima' : 'Email ke '.$alert->recipients }}</x-nb.meta>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-nb.card>
            </div>
        </div>

        <x-nb.card :title="$this->regionId() === null ? 'Toko hari ini' : 'Toko di '.$this->selectedRegion->name">
            <x-slot:actions>
                <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::SalesByStore, ['region' => $this->regionId()])" />
            </x-slot:actions>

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
                            <flux:table.row wire:key="store-{{ $row->storeId }}" :selected="$row->storeId === $this->storeId()">
                                <flux:table.cell header>
                                    <a href="{{ $this->locationUrl($row->regionId, $row->storeId) }}" wire:navigate class="rounded-sm text-content-brand hover:text-surface-brand-hover focus-ring">{{ $row->name }}</a>
                                    <x-nb.meta class="font-normal">
                                        @if ($this->regionId() === null)
                                            <a href="{{ $this->locationUrl($row->regionId) }}" wire:navigate class="rounded-sm hover:text-content-brand focus-ring">{{ $row->regionName }}</a>
                                        @else
                                            {{ $row->code }}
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
        </x-nb.card>
    @endif
</div>
