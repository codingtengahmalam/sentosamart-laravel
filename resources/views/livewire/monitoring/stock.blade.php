@php
    use App\Enums\ExportTable;
    use App\Livewire\Monitoring\Stock;
    use App\Services\Reads\ExpiringSoon;
    use App\Services\Rules\BusinessDay;
    use App\Support\Format;
    use Illuminate\Support\Facades\Route;

    $overview = $figures['overview'] ?? null;
    $latestPullAt = $overview['latestPullAt'] ?? null;
    $freshness = match (true) {
        $latestPullAt === null => 'Belum ada tarikan stok',
        BusinessDay::of($latestPullAt) === $today => 'Tarikan stok terakhir '.Format::time($latestPullAt).' · tiap 15 menit',
        default => 'Tarikan stok terakhir '.Format::date($latestPullAt).', '.Format::time($latestPullAt).' · tiap 15 menit',
    };
    [$fromMonth, $toMonth] = $this->monthRange();
    $currentMonth = substr($today, 0, 7);
    $location = ['region' => $this->regionId(), 'store' => $this->storeId()];
    $place = $this->selectedStore?->name ?? $this->selectedRegion?->name;
    $loadingTargets = 'region, store, tab, fromMonth, toMonth, per';
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Stok" :meta="$freshness">
        <x-slot:actions>
            <x-monitoring.location-filter id="stock" :regions="$this->regions" :stores="$this->filterStores()" :region-id="$this->regionId()" :store-id="$this->storeId()" />
        </x-slot:actions>
    </x-nb.page-header>

    <x-nb.skeleton.group wire:loading wire:target="{{ $loadingTargets }}" label="Memuat stok" class="flex flex-col gap-4">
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
            <x-nb.skeleton class="w-1/3" />
            <x-nb.skeleton class="h-52" />
        </div>
    </x-nb.skeleton.group>

    <div wire:loading.remove wire:target="{{ $loadingTargets }}" class="flex flex-col gap-4">
        @if ($figures === null)
            <x-nb.card title="Stok">
                <x-nb.empty-state icon="alert-circle" title="Data stok gagal dimuat" description="Server tidak merespons.">
                    <x-slot:action>
                        <x-nb.button variant="secondary" wire:click="$refresh">Coba lagi</x-nb.button>
                    </x-slot:action>
                </x-nb.empty-state>
            </x-nb.card>
        @elseif ($latestPullAt === null)
            <x-nb.breadcrumb label="Lokasi" :items="$this->locationTrail()" />

            <x-nb.card>
                @if ($place === null)
                    <x-nb.empty-state icon="database" title="Belum ada data stok" description="Level stok muncul setelah tarikan stok pertama dari sistem toko.">
                        @can('use-control-page')
                            @if (Route::has('control.index'))
                                <x-slot:action>
                                    <x-nb.button :href="route('control.index')" wire:navigate>Jalankan tarikan di Data source</x-nb.button>
                                </x-slot:action>
                            @endif
                        @endcan
                    </x-nb.empty-state>
                @else
                    <x-nb.empty-state icon="building-store" title="Toko baru, belum ada data" :description="$place.' belum punya data stok. Angka muncul setelah tarikan stok pertama.'" />
                @endif
            </x-nb.card>
        @else
            @php
                $notCurrent = $overview['storeCount'] - $overview['currentStoreCount'] - $overview['neverPulledStoreCount'];
                $recent = $figures['recentStockouts'];
                $previousMonth = $recent->months[0];
                $sumMonth = fn (string $month): int => collect($recent->stores)->sum(fn ($row): int => $row->counts[$month] ?? 0);
            @endphp

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-nb.kpi-tile label="Toko dengan stok terbaru" :value="Format::integer($overview['currentStoreCount']).' / '.Format::integer($overview['storeCount'])">
                    <x-slot:sparkline>
                        @if ($notCurrent > 0 && $overview['oldestNotCurrentPullAt'])
                            <span class="text-caption text-warning-fg">{{ Format::integer($notCurrent) }} toko belum diperbarui sejak {{ BusinessDay::of($overview['oldestNotCurrentPullAt']) === $today ? Format::time($overview['oldestNotCurrentPullAt']) : Format::date($overview['oldestNotCurrentPullAt']) }}</span>
                        @elseif ($overview['neverPulledStoreCount'] > 0)
                            <x-nb.meta>{{ Format::integer($overview['neverPulledStoreCount']) }} toko belum pernah ditarik stoknya</x-nb.meta>
                        @else
                            <x-nb.meta>Semua toko sudah diperbarui</x-nb.meta>
                        @endif
                    </x-slot:sparkline>
                </x-nb.kpi-tile>
                <x-nb.kpi-tile label="Produk habis sekarang" :value="Format::integer($overview['outOfStockProducts'])" :tone="$overview['outOfStockProducts'] > 0 ? 'negative' : null">
                    <x-slot:sparkline>
                        <x-nb.meta>di {{ Format::integer($overview['outOfStockStores']) }} toko</x-nb.meta>
                    </x-slot:sparkline>
                </x-nb.kpi-tile>
                <x-nb.kpi-tile label="Kedaluwarsa dalam 7 hari" :value="Format::integer($overview['expiringBatches']).' batch'" :tone="$overview['expiringBatches'] > 0 ? 'warning' : null">
                    <x-slot:sparkline>
                        <x-nb.meta>{{ Format::integer($overview['expiringUnits']) }} unit di {{ Format::integer($overview['expiringStores']) }} toko</x-nb.meta>
                    </x-slot:sparkline>
                </x-nb.kpi-tile>
                <x-nb.kpi-tile :label="'Kejadian stockout '.Stock::monthLabel($currentMonth)" :value="Format::integer($sumMonth($currentMonth))">
                    <x-slot:sparkline>
                        <x-nb.meta>{{ Stock::monthLabel($previousMonth) }}: {{ Format::integer($sumMonth($previousMonth)) }}</x-nb.meta>
                    </x-slot:sparkline>
                </x-nb.kpi-tile>
            </div>

            <x-nb.card>
                <x-nb.tabs wire:model.live="tab" :value="$tab" aria-label="Tampilan stok">
                    @foreach (Stock::TABS as $name => $label)
                        <x-nb.tabs.tab :name="$name" :id="'tab-'.$name" aria-controls="panel-stock">
                            {{ $label }}{{ $name === 'expiring-soon' ? ' ('.Format::integer($overview['expiringBatches']).')' : '' }}
                        </x-nb.tabs.tab>
                    @endforeach
                </x-nb.tabs>

                <div id="panel-stock" role="tabpanel" aria-labelledby="tab-{{ $tab }}" class="flex flex-col gap-4">
                    @if ($tab === 'expiring-soon')
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <x-nb.meta>Batch dengan stok yang kedaluwarsa {{ Format::date(BusinessDay::start($today)) }} sampai {{ Format::date(BusinessDay::start(BusinessDay::addDays($today, ExpiringSoon::DAYS))) }}{{ $place ? ' · '.$place : '' }}</x-nb.meta>
                            <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::ExpiringSoon, $location)" />
                        </div>

                        @if ($figures['expiring'] === [])
                            <x-nb.empty-state icon="tag" title="Tidak ada batch yang kedaluwarsa dalam 7 hari" :description="$place ? 'Semua batch di '.$place.' masih jauh dari tanggal kedaluwarsa.' : 'Semua batch masih jauh dari tanggal kedaluwarsa.'" />
                        @else
                            <flux:table :min-width="760" caption="Batch kedaluwarsa dalam 7 hari">
                                <flux:table.columns>
                                    <flux:table.column>Produk</flux:table.column>
                                    <flux:table.column>Toko</flux:table.column>
                                    <flux:table.column>Batch</flux:table.column>
                                    <flux:table.column align="end">Jumlah</flux:table.column>
                                    <flux:table.column>Kedaluwarsa</flux:table.column>
                                    <flux:table.column align="end">Sisa hari</flux:table.column>
                                </flux:table.columns>

                                <flux:table.rows>
                                    @foreach ($expiringPage = $this->paginateRows($figures['expiring'], 'batchesPage') as $row)
                                        <flux:table.row wire:key="batch-{{ $row->storeId }}-{{ $row->productId }}-{{ $row->batchNo }}-{{ $loop->index }}">
                                            <flux:table.cell header>
                                                {{ $row->productName }}
                                                <x-nb.meta class="font-normal">{{ $row->productCode }}</x-nb.meta>
                                            </flux:table.cell>
                                            <flux:table.cell>
                                                {{ $row->storeName }}
                                                <x-nb.meta>{{ $row->regionName }}</x-nb.meta>
                                            </flux:table.cell>
                                            <flux:table.cell>{{ $row->batchNo }}</flux:table.cell>
                                            <flux:table.cell align="end">{{ Format::integer($row->quantity) }}</flux:table.cell>
                                            <flux:table.cell>{{ Format::date(BusinessDay::start($row->expiryDate)) }}</flux:table.cell>
                                            <flux:table.cell align="end" @class(['font-semibold', 'text-negative-fg' => $row->daysLeft <= 3, 'text-warning-fg' => $row->daysLeft > 3])>
                                                {{ $row->daysLeft === 0 ? 'Hari ini' : Format::integer($row->daysLeft) }}
                                            </flux:table.cell>
                                        </flux:table.row>
                                    @endforeach
                                </flux:table.rows>
                            </flux:table>

                            <x-nb.pagination :paginator="$expiringPage" label="Halaman batch kedaluwarsa" noun="batch" />
                        @endif
                    @elseif ($tab === 'per-month')
                        @php
                            $perMonth = $figures['perMonth'];
                            $rows = $per === 'store' ? $perMonth->stores : $perMonth->regions;
                        @endphp

                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div class="flex flex-wrap items-end gap-3">
                                <x-nb.field label="Dari" for="stock-from-month" class="w-40">
                                    <x-nb.select id="stock-from-month" wire:model.live="fromMonth">
                                        @foreach ($this->selectableMonths() as $month => $label)
                                            <option value="{{ $month }}" @selected($month === $fromMonth)>{{ $label }}</option>
                                        @endforeach
                                    </x-nb.select>
                                </x-nb.field>
                                <x-nb.field label="Sampai" for="stock-to-month" class="w-40">
                                    <x-nb.select id="stock-to-month" wire:model.live="toMonth">
                                        @foreach ($this->selectableMonths() as $month => $label)
                                            <option value="{{ $month }}" @selected($month === $toMonth)>{{ $label }}</option>
                                        @endforeach
                                    </x-nb.select>
                                </x-nb.field>
                                <x-nb.button-group aria-label="Baris tabel">
                                    @foreach (Stock::PER as $value => $label)
                                        <x-nb.button-group.item :pressed="$per === $value" wire:click="$set('per', '{{ $value }}')">{{ $label }}</x-nb.button-group.item>
                                    @endforeach
                                </x-nb.button-group>
                            </div>
                            <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::StockoutsPerMonth, [...$location, 'from_month' => $fromMonth, 'to_month' => $toMonth, 'per' => $per])" />
                        </div>

                        <flux:table :min-width="160 + 96 * (count($perMonth->months) + 1)" :caption="'Kejadian stockout '.strtolower(Stock::PER[$per])">
                            <flux:table.columns>
                                <flux:table.column>{{ $per === 'store' ? 'Toko' : 'Wilayah' }}</flux:table.column>
                                @foreach ($perMonth->months as $month)
                                    <flux:table.column align="end">{{ Stock::monthLabel($month) }}{{ $month === $currentMonth ? ' (berjalan)' : '' }}</flux:table.column>
                                @endforeach
                                <flux:table.column align="end">Total</flux:table.column>
                            </flux:table.columns>

                            <flux:table.rows>
                                @foreach ($stockoutPage = $this->paginateRows($rows, 'stockoutsPage') as $row)
                                    <flux:table.row wire:key="stockouts-{{ $per }}-{{ $row->id }}">
                                        <flux:table.cell header>
                                            {{ $row->name }}
                                            @if ($row->regionName)
                                                <x-nb.meta class="font-normal">{{ $row->regionName }}</x-nb.meta>
                                            @endif
                                        </flux:table.cell>
                                        @foreach ($perMonth->months as $month)
                                            <flux:table.cell align="end">{{ Format::integer($row->counts[$month]) }}</flux:table.cell>
                                        @endforeach
                                        <flux:table.cell align="end" class="font-semibold">{{ Format::integer($row->total) }}</flux:table.cell>
                                    </flux:table.row>
                                @endforeach

                                @if (count($rows) > 1)
                                    <flux:table.row class="bg-surface-secondary hover:bg-surface-secondary">
                                        <flux:table.cell header class="border-t font-bold">{{ $place ?? 'Semua wilayah' }}</flux:table.cell>
                                        @foreach ($perMonth->months as $month)
                                            <flux:table.cell align="end" class="border-t font-bold">{{ Format::integer(collect($rows)->sum(fn ($row): int => $row->counts[$month])) }}</flux:table.cell>
                                        @endforeach
                                        <flux:table.cell align="end" class="border-t font-bold">{{ Format::integer(collect($rows)->sum('total')) }}</flux:table.cell>
                                    </flux:table.row>
                                @endif
                            </flux:table.rows>
                        </flux:table>

                        <x-nb.pagination :paginator="$stockoutPage" :label="'Halaman kejadian stockout '.strtolower(Stock::PER[$per])" :noun="$per === 'store' ? 'toko' : 'wilayah'" />

                        <x-nb.meta>Dihitung di bulan stockout dimulai (WIB), {{ Stock::monthLabel($perMonth->months[0]) }} sampai {{ Stock::monthLabel($perMonth->months[array_key_last($perMonth->months)]) }}.</x-nb.meta>
                    @elseif ($this->storeId() !== null)
                        @php
                            $levels = $figures['levels'][0] ?? null;
                        @endphp

                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <x-nb.breadcrumb label="Lokasi" :items="$this->locationTrail()" />
                                <x-nb.meta>
                                    {{ $levels?->lastStockPullAt ? 'Stok diperbarui '.(BusinessDay::of($levels->lastStockPullAt) === $today ? Format::time($levels->lastStockPullAt) : Format::date($levels->lastStockPullAt).', '.Format::time($levels->lastStockPullAt)) : 'Belum pernah ditarik stoknya' }}
                                </x-nb.meta>
                            </div>
                            <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::StockLevels, $location)" />
                        </div>

                        @if ($levels === null || $levels->rows === [])
                            <x-nb.empty-state icon="building-store" title="Belum ada data stok" :description="$this->selectedStore->name.' belum punya data stok. Level stok muncul setelah tarikan stok pertama toko ini.'" />
                        @else
                            <flux:table :min-width="720" :caption="'Level stok di '.$levels->store->name">
                                <flux:table.columns>
                                    <flux:table.column>Produk</flux:table.column>
                                    <flux:table.column>Kategori</flux:table.column>
                                    <flux:table.column align="end">Stok</flux:table.column>
                                    <flux:table.column align="end">Batch</flux:table.column>
                                    <flux:table.column>Kedaluwarsa terdekat</flux:table.column>
                                    <flux:table.column>Status</flux:table.column>
                                </flux:table.columns>

                                <flux:table.rows>
                                    @foreach ($productPage = $this->paginateRows($levels->rows, 'productsPage') as $row)
                                        <flux:table.row wire:key="level-{{ $row->productId }}">
                                            <flux:table.cell header>
                                                {{ $row->productName }}
                                                <x-nb.meta class="font-normal">{{ $row->productCode }}</x-nb.meta>
                                            </flux:table.cell>
                                            <flux:table.cell>{{ $row->category->value }}</flux:table.cell>
                                            <flux:table.cell align="end" @class(['font-semibold text-negative-fg' => $row->outOfStock])>{{ Format::integer($row->quantity) }}</flux:table.cell>
                                            <flux:table.cell align="end">{{ Format::integer($row->batchCount) }}</flux:table.cell>
                                            <flux:table.cell>
                                                @if ($row->nearestExpiry)
                                                    {{ Format::date(BusinessDay::start($row->nearestExpiry)) }}
                                                @else
                                                    <span class="text-content-tertiary">–</span>
                                                @endif
                                            </flux:table.cell>
                                            <flux:table.cell>
                                                @if ($row->outOfStock)
                                                    <x-nb.badge tone="negative">Stok habis</x-nb.badge>
                                                @else
                                                    <x-nb.badge tone="positive">Ada</x-nb.badge>
                                                @endif
                                            </flux:table.cell>
                                        </flux:table.row>
                                    @endforeach
                                </flux:table.rows>

                                @unless (App\Support\RowsPerPage::showsPager($productPage))
                                    <x-slot:footer>{{ Format::integer(count($levels->rows)) }} produk dijual di toko ini</x-slot:footer>
                                @endunless
                            </flux:table>

                            <x-nb.pagination :paginator="$productPage" label="Halaman level stok per produk" noun="produk" />
                        @endif
                    @else
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <x-nb.breadcrumb label="Lokasi" :items="$this->locationTrail()" />
                                <x-nb.meta>Pilih toko untuk melihat stok per produk</x-nb.meta>
                            </div>
                            <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::StockLevels, $location)" />
                        </div>

                        <flux:table :min-width="880" :caption="'Level stok per toko'.($place ? ' di '.$place : '')">
                            <flux:table.columns>
                                <flux:table.column>Toko</flux:table.column>
                                <flux:table.column align="end">Produk dijual</flux:table.column>
                                <flux:table.column align="end">Stok habis</flux:table.column>
                                <flux:table.column align="end">Total unit</flux:table.column>
                                <flux:table.column class="whitespace-nowrap">Stok diperbarui</flux:table.column>
                                <flux:table.column class="whitespace-nowrap">Status data</flux:table.column>
                                <flux:table.column><span class="sr-only">Telusuri</span></flux:table.column>
                            </flux:table.columns>

                            <flux:table.rows>
                                @foreach ($storePage = $this->paginateRows($figures['levels'], 'storesPage') as $levels)
                                    @php
                                        $outOfStock = collect($levels->rows)->where('outOfStock', true)->count();
                                        $isLate = in_array($levels->store->id, $figures['lateStoreIds'], true);
                                    @endphp
                                    <flux:table.row wire:key="store-{{ $levels->store->id }}">
                                        <flux:table.cell header>
                                            {{ $levels->store->name }}
                                            <x-nb.meta class="font-normal">{{ $levels->store->code }} · {{ $levels->store->region->name }}</x-nb.meta>
                                        </flux:table.cell>
                                        <flux:table.cell align="end">{{ Format::integer(count($levels->rows)) }}</flux:table.cell>
                                        <flux:table.cell align="end" @class(['font-semibold text-negative-fg' => $outOfStock > 0])>{{ Format::integer($outOfStock) }}</flux:table.cell>
                                        <flux:table.cell align="end">{{ Format::integer(collect($levels->rows)->sum('quantity')) }}</flux:table.cell>
                                        <flux:table.cell class="whitespace-nowrap tabular-nums">
                                            @if ($levels->lastStockPullAt === null)
                                                <span class="text-content-tertiary">–</span>
                                            @else
                                                {{ BusinessDay::of($levels->lastStockPullAt) === $today ? Format::time($levels->lastStockPullAt) : Format::date($levels->lastStockPullAt).', '.Format::time($levels->lastStockPullAt) }}
                                            @endif
                                        </flux:table.cell>
                                        <flux:table.cell>
                                            @if ($levels->lastStockPullAt === null)
                                                <x-nb.badge>Belum ada data</x-nb.badge>
                                            @else
                                                @php($dataStatus = $isLate ? App\Enums\StoreDataStatus::Late : App\Enums\StoreDataStatus::OnTime)
                                                <x-nb.badge :tone="$dataStatus->tone()">{{ $dataStatus->label() }}</x-nb.badge>
                                            @endif
                                        </flux:table.cell>
                                        <flux:table.cell>
                                            <x-nb.button variant="tertiary" size="sm" :href="$this->locationUrl($levels->store->region_id, $levels->store->id)" wire:navigate :aria-label="'Lihat stok '.$levels->store->name">Lihat stok ›</x-nb.button>
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>

                        <x-nb.pagination :paginator="$storePage" label="Halaman level stok per toko" noun="toko" />
                    @endif
                </div>
            </x-nb.card>
        @endif
    </div>
</div>
