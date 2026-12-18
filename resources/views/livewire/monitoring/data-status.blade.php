@php
    use App\Enums\ExportTable;
    use App\Enums\PullKind;
    use App\Enums\StoreDataStatus;
    use App\Services\Rules\BusinessDay;
    use App\Services\Rules\LateStore;
    use App\Support\Format;
    use Illuminate\Support\Facades\Route;

    $today = BusinessDay::of($referenceTime);
    $lateAfter = Format::duration(LateStore::LATE_AFTER_SECONDS);
    $when = fn ($at): string => BusinessDay::of($at) === $today ? Format::time($at) : Format::date($at).', '.Format::time($at);
    $kindLabels = [PullKind::Sales->value => 'penjualan', PullKind::Stock->value => 'stok', PullKind::Members->value => 'member'];
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Status data toko" :meta="'Telat = data berumur lebih dari '.$lateAfter">
        <x-slot:actions>
            <label for="data-status-filter" class="flex items-center gap-2 text-body-sm text-content-secondary">
                Status
                <x-nb.select id="data-status-filter" wire:model.live="status" class="w-auto min-w-44">
                    <option value="">Semua status</option>
                    @foreach (StoreDataStatus::cases() as $case)
                        <option value="{{ $case->value }}" @selected($selectedStatus === $case)>{{ $case->label() }}</option>
                    @endforeach
                </x-nb.select>
            </label>
        </x-slot:actions>
    </x-nb.page-header>

    @if ($rows === null)
        <x-nb.card title="Tarikan terakhir per toko">
            <x-nb.empty-state icon="alert-circle" title="Status data toko gagal dimuat" description="Server tidak merespons.">
                <x-slot:action>
                    <x-nb.button variant="secondary" wire:click="$refresh">Coba lagi</x-nb.button>
                </x-slot:action>
            </x-nb.empty-state>
        </x-nb.card>
    @else
        @php
            $all = collect($rows);
            $count = fn (StoreDataStatus $status): int => $all->where('status', $status)->count();
            $activeCount = $all->where('status', '!=', StoreDataStatus::Deactivated)->count();
            $newCount = $count(StoreDataStatus::NotConnected);
            $lateCount = $count(StoreDataStatus::Late);
            $shown = $all->filter(fn ($row): bool => $this->isShown($row))->values();
        @endphp

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-nb.kpi-tile label="Toko terhubung" :value="Format::integer($activeCount - $newCount).' / '.Format::integer($activeCount)">
                <x-slot:sparkline>
                    <x-nb.meta>{{ $newCount > 0 ? Format::integer($newCount).' toko baru belum ditarik' : 'Semua toko aktif sudah terhubung' }}</x-nb.meta>
                </x-slot:sparkline>
            </x-nb.kpi-tile>
            <x-nb.kpi-tile label="Tepat waktu" :value="Format::integer($count(StoreDataStatus::OnTime))" tone="positive">
                <x-slot:sparkline>
                    <x-nb.meta>data berumur {{ $lateAfter }} atau kurang</x-nb.meta>
                </x-slot:sparkline>
            </x-nb.kpi-tile>
            <x-nb.kpi-tile :label="'Telat lebih dari '.$lateAfter" :value="Format::integer($lateCount)" :tone="$lateCount > 0 ? 'warning' : null">
                <x-slot:sparkline>
                    <x-nb.meta>{{ $lateCount > 0 ? 'alert sudah dikirim ke BI lead' : 'tidak ada toko yang telat' }}</x-nb.meta>
                </x-slot:sparkline>
            </x-nb.kpi-tile>
            <x-nb.kpi-tile label="Tarikan berikutnya" :value="$nextPullAt ? Format::time($nextPullAt) : 'Manual'">
                <x-slot:sparkline>
                    <x-nb.meta>{{ $nextPullAt ? 'penjualan dan stok tiap 15 menit, member tiap 1 jam' : 'mode demo: tarikan dijalankan dari Kontrol demo' }}</x-nb.meta>
                </x-slot:sparkline>
            </x-nb.kpi-tile>
        </div>

        <x-nb.card title="Tarikan terakhir per toko" :meta="$selectedStatus ? Format::integer($shown->count()).' toko '.mb_strtolower($selectedStatus->label()) : Format::integer($all->count()).' toko'">
            <x-slot:actions>
                <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::DataStatus, ['status' => $status])" />
            </x-slot:actions>

            <div wire:loading.class="opacity-60" wire:target="status" class="transition-opacity">
                @if ($all->isEmpty())
                    <x-nb.empty-state icon="building-store" title="Belum ada toko" description="Toko yang ditambahkan Admin muncul di sini.">
                        @can('manage-locations')
                            @if (Route::has('admin.locations'))
                                <x-slot:action>
                                    <x-nb.button :href="route('admin.locations')" wire:navigate>Tambah toko</x-nb.button>
                                </x-slot:action>
                            @endif
                        @endcan
                    </x-nb.empty-state>
                @elseif ($shown->isEmpty())
                    <x-nb.empty-state icon="search" title="Tidak ada toko dengan status ini">
                        <x-slot:action>
                            <x-nb.button variant="secondary" wire:click="$set('status', '')">Tampilkan semua status</x-nb.button>
                        </x-slot:action>
                    </x-nb.empty-state>
                @else
                    <flux:table :min-width="820" caption="Tarikan terakhir per toko">
                        <flux:table.columns>
                            <flux:table.column>Toko</flux:table.column>
                            <flux:table.column>Wilayah</flux:table.column>
                            <flux:table.column>Penjualan</flux:table.column>
                            <flux:table.column>Stok</flux:table.column>
                            <flux:table.column>Member</flux:table.column>
                            <flux:table.column>Status</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($storePage = $this->paginateRows($shown, 'storesPage') as $row)
                                <flux:table.row wire:key="data-status-{{ $row->storeId }}">
                                    <flux:table.cell header>
                                        {{ $row->storeName }}
                                        <x-nb.meta class="font-normal">{{ $row->storeCode }}</x-nb.meta>
                                    </flux:table.cell>
                                    <flux:table.cell>{{ $row->regionName }}</flux:table.cell>
                                    @foreach (PullKind::cases() as $kind)
                                        @php($pulledAt = $row->lastSuccessfulPullAt($kind))
                                        <flux:table.cell class="tabular-nums">
                                            @if ($pulledAt)
                                                <time datetime="{{ $pulledAt->format(DATE_ATOM) }}">{{ $when($pulledAt) }}</time>
                                            @else
                                                <span class="text-content-tertiary">belum ada</span>
                                            @endif
                                        </flux:table.cell>
                                    @endforeach
                                    <flux:table.cell>
                                        <div class="flex flex-col items-start gap-1">
                                            <x-nb.badge :tone="$row->status->tone()">
                                                @switch($row->status)
                                                    @case(StoreDataStatus::Late)
                                                        @php($oldest = $row->oldestLastSuccessfulPullAt())
                                                        {{ $oldest ? 'Telat '.Format::duration($referenceTime->getTimestamp() - $oldest->getTimestamp()) : 'Telat, data belum lengkap' }}
                                                        @break
                                                    @case(StoreDataStatus::NotConnected)
                                                        Toko baru, ditambahkan {{ $when($row->addedAt) }}
                                                        @break
                                                    @case(StoreDataStatus::Deactivated)
                                                        Nonaktif{{ $row->deactivatedAt ? ' sejak '.Format::date($row->deactivatedAt) : '' }}
                                                        @break
                                                    @default
                                                        Tepat waktu
                                                @endswitch
                                            </x-nb.badge>
                                            @if ($row->lastError !== null && $row->lastFailedPullAt !== null)
                                                <span class="text-caption text-negative-fg">
                                                    Tarikan {{ $kindLabels[$row->lastFailedPullKind?->value] ?? '' }} gagal {{ $when($row->lastFailedPullAt) }}: {{ $row->lastError }}
                                                </span>
                                            @endif
                                        </div>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>

                    <x-nb.pagination :paginator="$storePage" label="Halaman tarikan terakhir per toko" noun="toko" />
                @endif
            </div>
        </x-nb.card>
    @endif
</div>
