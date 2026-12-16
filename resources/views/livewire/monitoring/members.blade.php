@php
    use App\Enums\ExportTable;
    use App\Livewire\Monitoring\Members;
    use App\Monitoring\Rules\BusinessDay;
    use App\Monitoring\Rules\MemberActivity;
    use App\Support\Format;
    use Illuminate\Support\Facades\Route;

    $latestPullAt = $figures['latestPullAt'] ?? null;
    $freshness = match (true) {
        $latestPullAt === null => 'Belum ada tarikan member',
        BusinessDay::of($latestPullAt) === $today => 'Tarikan member terakhir '.Format::time($latestPullAt).' · tiap 1 jam',
        default => 'Tarikan member terakhir '.Format::date($latestPullAt).', '.Format::time($latestPullAt).' · tiap 1 jam',
    };
    $preset = $this->preset();
    $periodText = match (true) {
        $period->isToday() => 'hari ini',
        $preset !== null => Format::integer($preset).' hari terakhir',
        default => Format::date(BusinessDay::start($period->from)).' sampai '.Format::date(BusinessDay::start($period->to)),
    };
    $location = ['region' => $this->regionId(), 'store' => $this->storeId()];
    $place = $this->selectedStore?->name ?? $this->selectedRegion?->name;
    $shareText = fn (?float $share): string => $share === null ? '–' : Format::percent($share * 100);
    $noMatchTitle = 'Tidak ada yang cocok dengan "'.$search.'"';
    $loadingTargets = 'region, store';
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Member card" :meta="$freshness">
        <x-slot:actions>
            <x-monitoring.location-filter id="members" :regions="$this->regions" :stores="$this->filterStores()" :region-id="$this->regionId()" :store-id="$this->storeId()" />
        </x-slot:actions>
    </x-nb.page-header>

    <x-nb.skeleton.group wire:loading wire:target="{{ $loadingTargets }}" label="Memuat member" class="flex flex-col gap-4">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach (range(1, 4) as $tile)
                <div class="flex flex-col gap-3 rounded-lg border border-stroke-primary bg-surface-primary p-4">
                    <x-nb.skeleton class="w-1/2" />
                    <x-nb.skeleton class="h-8 w-3/4" />
                    <x-nb.skeleton class="w-1/3" />
                </div>
            @endforeach
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach (range(1, 2) as $panel)
                <div class="flex flex-col gap-3 rounded-lg border border-stroke-primary bg-surface-primary p-5">
                    <x-nb.skeleton class="w-1/3" />
                    <x-nb.skeleton class="h-40" />
                </div>
            @endforeach
        </div>
    </x-nb.skeleton.group>

    <div wire:loading.remove wire:target="{{ $loadingTargets }}" class="flex flex-col gap-4">
        @if ($figures === null)
            <x-nb.card title="Member card">
                <x-nb.empty-state icon="alert-circle" title="Data member gagal dimuat" description="Server tidak merespons.">
                    <x-slot:action>
                        <x-nb.button variant="secondary" wire:click="$refresh">Coba lagi</x-nb.button>
                    </x-slot:action>
                </x-nb.empty-state>
            </x-nb.card>
        @elseif ($latestPullAt === null)
            <x-nb.breadcrumb label="Lokasi" :items="$this->locationTrail()" />

            <x-nb.card>
                @if ($place === null)
                    <x-nb.empty-state icon="database" title="Belum ada data member" description="Data member muncul setelah tarikan member pertama dari sistem toko.">
                        @can('use-control-page')
                            @if (Route::has('control.index'))
                                <x-slot:action>
                                    <x-nb.button :href="route('control.index')" wire:navigate>Jalankan tarikan di Kontrol demo</x-nb.button>
                                </x-slot:action>
                            @endif
                        @endcan
                    </x-nb.empty-state>
                @else
                    <x-nb.empty-state icon="building-store" title="Toko baru, belum ada data" :description="$place.' belum punya data member. Angka muncul setelah tarikan member pertama.'" />
                @endif
            </x-nb.card>
        @else
            @php
                $totals = $figures['members']->totals;
                $share = $figures['share'];
                $selectedShare = $figures['selectedShare'];
                $inactive = $figures['inactive'];
                $storesWithMembers = collect($figures['members']->rows)->where('total', '>', 0)->count();
                $ofTotal = fn (int $count): string => $totals->total === 0 ? '–' : Format::percent($count / $totals->total * 100);
                $sharesByStore = collect($share->stores)->keyBy('id');
                $storeRows = collect($figures['members']->rows)->sortBy([['active', 'desc'], ['storeName', 'asc']])->values();
                $shareBar = fn ($row, bool $strong = false): array => [
                    'label' => $row->name,
                    'values' => [max(0, $row->memberSales), max(0, $row->netSales - $row->memberSales)],
                    'strong' => $strong,
                ];
                $shareBars = array_values(array_filter([
                    $share->national === null ? null : [
                        'label' => 'Nasional',
                        'values' => [max(0, $share->nationalMemberSales), max(0, $share->nationalNetSales - $share->nationalMemberSales)],
                        'strong' => true,
                    ],
                    ...collect($share->regions)->filter(fn ($row): bool => $row->share !== null)->sortByDesc('share')->map(fn ($row) => $shareBar($row, $this->regionId() !== null))->all(),
                    ...($this->regionId() === null ? [] : collect($share->stores)->filter(fn ($row): bool => $row->share !== null)->sortByDesc('share')->map(fn ($row) => $shareBar($row))->all()),
                ]));
            @endphp

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-nb.kpi-tile label="Member baru" :value="Format::integer($totals->newMembers)">
                    <x-slot:sparkline>
                        <x-nb.meta>bergabung dalam {{ MemberActivity::NEW_MEMBER_DAYS }} hari terakhir</x-nb.meta>
                    </x-slot:sparkline>
                </x-nb.kpi-tile>
                <x-nb.kpi-tile label="Member aktif" :value="Format::integer($totals->active)" tone="brand">
                    <x-slot:sparkline>
                        <x-nb.meta>aktivitas dalam {{ MemberActivity::ACTIVE_MEMBER_DAYS }} hari terakhir ({{ $ofTotal($totals->active) }})</x-nb.meta>
                    </x-slot:sparkline>
                </x-nb.kpi-tile>
                <x-nb.kpi-tile label="Member tidak aktif" :value="Format::integer($totals->inactive)" :tone="$totals->inactive > 0 ? 'warning' : null">
                    <x-slot:sparkline>
                        <x-nb.meta>tanpa aktivitas lebih dari {{ MemberActivity::ACTIVE_MEMBER_DAYS }} hari ({{ $ofTotal($totals->inactive) }})</x-nb.meta>
                    </x-slot:sparkline>
                </x-nb.kpi-tile>
                <x-nb.kpi-tile label="Porsi penjualan member" :value="$shareText($selectedShare?->share ?? ($place === null ? $share->national : null))">
                    <x-slot:sparkline>
                        <x-nb.meta>{{ ucfirst($periodText) }}{{ $place === null ? ', nasional' : ' · nasional '.$shareText($share->national) }}</x-nb.meta>
                    </x-slot:sparkline>
                </x-nb.kpi-tile>
            </div>

            <x-nb.meta>
                {{ Format::integer($totals->total) }} member terdaftar di {{ Format::integer($storesWithMembers) }} toko{{ $place ? ' · '.$place : '' }}.
                Member baru dihitung terpisah dari aktif dan tidak aktif. Aktivitas terakhir adalah belanja terakhir di toko mana pun, atau tanggal bergabung bila lebih baru.
            </x-nb.meta>

            <div wire:loading.class="opacity-60" wire:target="choosePreset, applyDates" class="flex flex-wrap items-stretch gap-4 transition-opacity">
                <x-nb.card :title="'Porsi penjualan member, '.$periodText" class="flex-[1_1_420px]">
                    <x-slot:actions>
                        <x-monitoring.period-presets :presets="Members::PRESETS" :preset="$preset" :choosing-dates="$choosingDates" />
                    </x-slot:actions>

                    @if ($choosingDates)
                        <x-monitoring.period-dates id="members-period" :today="$today" />
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <x-nb.legend :items="[['label' => 'Member', 'swatch' => 'brand'], ['label' => 'Non-member', 'swatch' => 'muted']]" />
                        <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::MemberShare, [...$location, ...$this->periodFilters()])" />
                    </div>

                    @if ($shareBars === [])
                        <x-nb.empty-state icon="chart-line" title="Belum ada penjualan" :description="'Belum ada penjualan '.$periodText.($place ? ' di '.$place : '').'.'" />
                    @else
                        <x-nb.stacked-bar
                            :label="'Porsi penjualan member, '.$periodText"
                            :category-label="$this->regionId() === null ? 'Wilayah' : 'Toko'"
                            :rows="$shareBars"
                        />
                    @endif
                </x-nb.card>

                <x-nb.card title="Member per toko" :meta="'Porsi member: '.$periodText" class="flex-[1_1_480px]">
                    <x-slot:actions>
                        <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::MembersByHomeStore, $location)" />
                    </x-slot:actions>

                    @if ($storeRows->isEmpty())
                        <x-nb.empty-state icon="building-store" title="Belum ada toko" description="Toko aktif di lokasi ini muncul di sini." />
                    @else
                        <x-nb.table :min-width="480" :caption="'Member per toko'.($place ? ' di '.$place : '')">
                            <x-slot:head>
                                <tr>
                                    <x-nb.table.th>Toko</x-nb.table.th>
                                    <x-nb.table.th numeric>Baru</x-nb.table.th>
                                    <x-nb.table.th numeric>Aktif</x-nb.table.th>
                                    <x-nb.table.th numeric>Tidak aktif</x-nb.table.th>
                                    <x-nb.table.th numeric>Porsi member</x-nb.table.th>
                                </tr>
                            </x-slot:head>

                            @foreach ($storeRows as $row)
                                <x-nb.table.tr wire:key="home-store-{{ $row->storeId }}">
                                    <x-nb.table.th scope="row">
                                        {{ $row->storeName }}
                                        <x-nb.meta class="font-normal">{{ $row->storeCode }} · {{ $row->regionName }}</x-nb.meta>
                                    </x-nb.table.th>
                                    <x-nb.table.td numeric>{{ Format::integer($row->newMembers) }}</x-nb.table.td>
                                    <x-nb.table.td numeric>{{ Format::integer($row->active) }}</x-nb.table.td>
                                    <x-nb.table.td numeric>{{ Format::integer($row->inactive) }}</x-nb.table.td>
                                    <x-nb.table.td numeric>
                                        @php($storeShare = $sharesByStore->get($row->storeId)?->share)
                                        <span @class(['text-content-tertiary' => $storeShare === null])>{{ $shareText($storeShare) }}</span>
                                    </x-nb.table.td>
                                </x-nb.table.tr>
                            @endforeach

                            @if ($storeRows->count() > 1)
                                <tr class="bg-surface-secondary">
                                    <x-nb.table.th scope="row" class="border-t font-bold">{{ $place ?? 'Semua wilayah' }}</x-nb.table.th>
                                    <x-nb.table.td numeric class="border-t font-bold">{{ Format::integer($totals->newMembers) }}</x-nb.table.td>
                                    <x-nb.table.td numeric class="border-t font-bold">{{ Format::integer($totals->active) }}</x-nb.table.td>
                                    <x-nb.table.td numeric class="border-t font-bold">{{ Format::integer($totals->inactive) }}</x-nb.table.td>
                                    <x-nb.table.td numeric class="border-t font-bold">{{ $shareText($selectedShare?->share ?? ($place === null ? $share->national : null)) }}</x-nb.table.td>
                                </tr>
                            @endif
                        </x-nb.table>
                    @endif
                </x-nb.card>
            </div>

            <x-nb.card>
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="flex min-w-0 flex-col gap-1">
                        <h2 class="text-heading-md text-content-primary">Member yang tidak aktif lebih dari {{ MemberActivity::ACTIVE_MEMBER_DAYS }} hari</h2>
                        <x-nb.meta>
                            {{ Format::integer($inactive->total()) }} member{{ $search !== '' ? ' cocok dengan "'.$search.'"' : '' }}{{ $place ? ' · '.$place : '' }}
                        </x-nb.meta>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label for="members-search" class="flex items-center gap-2 text-body-sm text-content-secondary">
                            Cari
                            <x-nb.input
                                type="search"
                                id="members-search"
                                icon="search"
                                wire:model.live.debounce.400ms="search"
                                placeholder="Nama, nomor kartu atau HP"
                                maxlength="100"
                                autocomplete="off"
                                class="w-72"
                            />
                        </label>
                        <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::InactiveMembers, [...$location, 'search' => $search])" />
                    </div>
                </div>

                <div wire:loading.class="opacity-60" wire:target="search, nextPage, previousPage" class="flex flex-col gap-3 transition-opacity">
                    @if ($inactive->isEmpty())
                        @if ($search !== '')
                            <x-nb.empty-state icon="search" :title="$noMatchTitle" description="Cari pakai nama lain atau nomor HP" />
                        @else
                            <x-nb.empty-state icon="user" title="Tidak ada member tidak aktif" :description="'Semua member beraktivitas dalam '.MemberActivity::ACTIVE_MEMBER_DAYS.' hari terakhir.'" />
                        @endif
                    @else
                        <x-nb.table :min-width="760" caption="Member tidak aktif">
                            <x-slot:head>
                                <tr>
                                    <x-nb.table.th>Nama</x-nb.table.th>
                                    <x-nb.table.th>Nomor HP</x-nb.table.th>
                                    <x-nb.table.th>Toko terdaftar</x-nb.table.th>
                                    <x-nb.table.th>Aktivitas terakhir</x-nb.table.th>
                                    <x-nb.table.th numeric>Hari tanpa aktivitas</x-nb.table.th>
                                </tr>
                            </x-slot:head>

                            @foreach ($inactive->items() as $row)
                                <x-nb.table.tr wire:key="inactive-{{ $row->cardNo }}">
                                    <x-nb.table.th scope="row">
                                        {{ $row->name }}
                                        <x-nb.meta class="font-normal">{{ $row->cardNo }}</x-nb.meta>
                                    </x-nb.table.th>
                                    <x-nb.table.td class="tabular-nums">{{ Format::phone($row->phone) }}</x-nb.table.td>
                                    <x-nb.table.td>
                                        {{ $row->homeStoreName }}
                                        <x-nb.meta>{{ $row->regionName }}</x-nb.meta>
                                    </x-nb.table.td>
                                    <x-nb.table.td>
                                        {{ Format::date(BusinessDay::start($row->lastActivity)) }}
                                        @if ($row->lastPurchase === null)
                                            <x-nb.meta>bergabung, belum belanja</x-nb.meta>
                                        @endif
                                    </x-nb.table.td>
                                    <x-nb.table.td numeric>{{ Format::integer($row->daysInactive) }}</x-nb.table.td>
                                </x-nb.table.tr>
                            @endforeach
                        </x-nb.table>
                    @endif

                    @if ($inactive->lastPage() > 1)
                        <nav aria-label="Halaman member tidak aktif" class="flex flex-wrap items-center justify-between gap-3">
                            <x-nb.meta>
                                {{ Format::integer($inactive->firstItem() ?? 0) }}–{{ Format::integer($inactive->lastItem() ?? 0) }} dari {{ Format::integer($inactive->total()) }} member · halaman {{ Format::integer($inactive->currentPage()) }} dari {{ Format::integer($inactive->lastPage()) }}
                            </x-nb.meta>
                            <div class="flex items-center gap-2">
                                <x-nb.button variant="secondary" size="sm" wire:click="previousPage" :disabled="$inactive->onFirstPage()">Sebelumnya</x-nb.button>
                                <x-nb.button variant="secondary" size="sm" wire:click="nextPage" :disabled="! $inactive->hasMorePages()">Berikutnya</x-nb.button>
                            </div>
                        </nav>
                    @endif
                </div>
            </x-nb.card>
        @endif
    </div>
</div>
