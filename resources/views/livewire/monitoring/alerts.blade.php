@php
    use App\Enums\AlertKind;
    use App\Enums\ExportTable;
    use App\Livewire\Monitoring\Alerts;
    use App\Monitoring\Rules\BusinessDay;
    use App\Monitoring\Rules\LateStore;
    use App\Monitoring\Rules\SalesDrop;
    use App\Support\Format;
    use Illuminate\Support\Facades\Route;

    $preset = $this->preset();
    $periodText = match (true) {
        $period->isToday() => 'hari ini',
        $preset !== null => Format::integer($preset).' hari terakhir',
        default => Format::date(BusinessDay::start($period->from)).' sampai '.Format::date(BusinessDay::start($period->to)),
    };
    $selectedKind = $this->selectedKind();
    $when = fn ($at): string => BusinessDay::of($at) === $today ? Format::time($at) : Format::date($at).', '.Format::time($at);
    $loadingTargets = 'chooseKind, choosePreset, applyDates, nextPage, previousPage';
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Alert" meta="Dikirim via email" />

    <div class="flex flex-wrap items-start gap-4">
        <x-nb.card :title="'Riwayat alert, '.$periodText" class="flex-[3_1_560px]">
            <x-slot:actions>
                <x-monitoring.period-presets :presets="Alerts::PRESETS" :preset="$preset" :choosing-dates="$choosingDates" />
            </x-slot:actions>

            @if ($choosingDates)
                <x-monitoring.period-dates id="alerts-period" :today="$today" />
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <x-nb.chips aria-label="Filter jenis alert">
                    <x-nb.chip :pressed="$selectedKind === null" wire:click="chooseKind('')">Semua</x-nb.chip>
                    @foreach (AlertKind::cases() as $case)
                        <x-nb.chip :pressed="$selectedKind === $case" wire:click="chooseKind('{{ $case->value }}')">{{ $case->label() }}</x-nb.chip>
                    @endforeach
                </x-nb.chips>
                <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::AlertHistory, [...$this->periodFilters(), 'kind' => $kind])" />
            </div>

            <div wire:loading.class="opacity-60" wire:target="{{ $loadingTargets }}" class="flex flex-col gap-3 transition-opacity">
                @if ($alerts === null)
                    <x-nb.empty-state icon="alert-circle" title="Riwayat alert gagal dimuat" description="Server tidak merespons.">
                        <x-slot:action>
                            <x-nb.button variant="secondary" wire:click="$refresh">Coba lagi</x-nb.button>
                        </x-slot:action>
                    </x-nb.empty-state>
                @elseif ($alerts->isEmpty())
                    <x-nb.empty-state
                        icon="bell"
                        :title="'Tidak ada alert '.($selectedKind ? mb_strtolower($selectedKind->label()).' ' : '').$periodText"
                        description="Alert muncul di sini begitu terkirim, termasuk yang tidak punya penerima."
                    />
                @else
                    <x-nb.table :min-width="720" :caption="'Riwayat alert, '.$periodText">
                        <x-slot:head>
                            <tr>
                                <x-nb.table.th>Waktu</x-nb.table.th>
                                <x-nb.table.th>Jenis</x-nb.table.th>
                                <x-nb.table.th>Kejadian</x-nb.table.th>
                                <x-nb.table.th>Email ke</x-nb.table.th>
                                <x-nb.table.th>Status</x-nb.table.th>
                            </tr>
                        </x-slot:head>

                        @foreach ($alerts->items() as $row)
                            <x-nb.table.tr wire:key="alert-{{ $row->alertId }}">
                                <x-nb.table.th scope="row" class="font-normal whitespace-nowrap tabular-nums">
                                    <time datetime="{{ $row->occurredAt->format(DATE_ATOM) }}">{{ $when($row->occurredAt) }}</time>
                                </x-nb.table.th>
                                <x-nb.table.td><x-nb.badge :tone="$row->kind->tone()">{{ $row->kind->label() }}</x-nb.badge></x-nb.table.td>
                                <x-nb.table.td>
                                    <span class="font-semibold text-content-primary">{{ $row->headline() }}</span>
                                    <x-nb.meta>{{ $row->storeName }}, {{ $row->regionName }}</x-nb.meta>
                                </x-nb.table.td>
                                <x-nb.table.td class="text-content-secondary">
                                    @if ($row->recipients !== '')
                                        {{ $row->recipients }}
                                    @else
                                        <span class="text-content-tertiary">
                                            Tidak ada penerima ({{ $row->kind === AlertKind::LateStore ? 'belum ada BI Lead aktif' : 'wilayah tanpa Regional Manager' }})
                                        </span>
                                    @endif
                                </x-nb.table.td>
                                <x-nb.table.td>
                                    @if ($row->statusLabel() === '')
                                        <span class="text-content-tertiary">–</span>
                                    @else
                                        <span @class([
                                            'text-caption font-semibold',
                                            'text-negative-fg' => $row->recovered === false,
                                            'text-positive-fg' => $row->recovered === true,
                                        ])>{{ $row->statusLabel() }}</span>
                                    @endif
                                </x-nb.table.td>
                            </x-nb.table.tr>
                        @endforeach
                    </x-nb.table>

                    @if ($alerts->lastPage() > 1)
                        <nav aria-label="Halaman riwayat alert" class="flex flex-wrap items-center justify-between gap-3">
                            <x-nb.meta>
                                {{ Format::integer($alerts->firstItem() ?? 0) }}–{{ Format::integer($alerts->lastItem() ?? 0) }} dari {{ Format::integer($alerts->total()) }} alert · halaman {{ Format::integer($alerts->currentPage()) }} dari {{ Format::integer($alerts->lastPage()) }}
                            </x-nb.meta>
                            <div class="flex items-center gap-2">
                                <x-nb.button variant="secondary" size="sm" wire:click="previousPage" :disabled="$alerts->onFirstPage()">Sebelumnya</x-nb.button>
                                <x-nb.button variant="secondary" size="sm" wire:click="nextPage" :disabled="! $alerts->hasMorePages()">Berikutnya</x-nb.button>
                            </div>
                        </nav>
                    @else
                        <x-nb.meta>{{ Format::integer($alerts->total()) }} alert</x-nb.meta>
                    @endif
                @endif
            </div>
        </x-nb.card>

        <x-nb.card title="Aturan alert" class="flex-[1_1_300px]">
            <dl class="flex flex-col">
                @foreach ([
                    [AlertKind::Stockout, 'Stok satu produk di satu toko menyentuh nol. Terkirim paling lambat 15 menit.', 'regional manager wilayah toko'],
                    [AlertKind::SalesDrop, 'Penjualan harian toko turun '.SalesDrop::THRESHOLD_PERCENT.'% atau lebih dari rata-rata '.SalesDrop::BASELINE_DAYS.' hari yang sama sebelumnya, dicek mulai pukul 10.00.', 'regional manager wilayah toko'],
                    [AlertKind::LateStore, 'Data terbaru sebuah toko berumur lebih dari '.Format::duration(LateStore::LATE_AFTER_SECONDS).'.', 'BI lead'],
                ] as [$ruleKind, $rule, $recipients])
                    <div @class(['flex flex-col gap-1 py-3.5 first:pt-0', 'border-b border-stroke-primary' => ! $loop->last])>
                        <dt class="text-body font-semibold text-content-primary">{{ $ruleKind->label() }}</dt>
                        <dd class="text-body-sm text-content-secondary">{{ $rule }}</dd>
                        <dd class="text-body-sm text-content-secondary">Ke: {{ $recipients }}</dd>
                    </div>
                @endforeach
            </dl>
            @can('manage-users')
                @if (Route::has('admin.users'))
                    <a href="{{ route('admin.users') }}" wire:navigate class="rounded-sm text-body-sm font-semibold text-content-brand hover:text-surface-brand-hover focus-ring">Atur penerima di Pengguna</a>
                @endif
            @endcan
        </x-nb.card>
    </div>
</div>
