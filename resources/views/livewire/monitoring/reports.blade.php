@php
    use App\Enums\ReportCoverageKind;
    use App\Enums\StoreStatus;
    use App\Support\Format;

    $coverages = [
        ReportCoverageKind::AllStores->value => 'Semua toko',
        ReportCoverageKind::Region->value => 'Satu wilayah',
        ReportCoverageKind::Store->value => 'Satu toko',
    ];
    $contents = [
        'Total penjualan dan perubahan dari periode sebelumnya',
        'Penjualan per wilayah, atau per toko',
        '10 produk terlaris dan 10 paling sepi',
        'Kejadian stockout dan produk hampir kedaluwarsa',
        'Jumlah member dan porsi penjualan member',
        'Toko yang datanya telat selama periode',
    ];
@endphp

@php
    $showsSchedules = auth()->user()?->can('manage-scheduled-reports') ?? false;
    $showsDeliveries = auth()->user()?->can('view-report-deliveries') ?? false;
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Laporan" />

    <div class="flex flex-wrap items-start gap-4">
    <x-nb.card title="Buat laporan PDF" @class(['w-full', 'max-w-xl' => ! $showsSchedules && ! $showsDeliveries, 'flex-[1_1_340px]' => $showsSchedules || $showsDeliveries])>
        <form wire:submit="download" class="flex flex-col gap-4">
            <fieldset class="flex flex-col gap-2">
                <legend class="pb-2 text-body-sm font-semibold text-content-primary">Cakupan</legend>
                @foreach ($coverages as $value => $label)
                    <x-nb.radio-card name="coverage" wire:model.live="coverage" :value="$value" :label="$label" />
                @endforeach
                @error('coverage')
                    <p class="text-caption text-negative-fg" data-field-error>{{ $message }}</p>
                @enderror
            </fieldset>

            @if ($coverage === ReportCoverageKind::Region->value)
                <x-nb.field label="Wilayah" for="report-region" name="region">
                    <x-nb.select id="report-region" wire:model="region">
                        <option value="">Pilih wilayah</option>
                        @foreach ($this->regions as $region)
                            <option value="{{ $region->id }}">{{ $region->name }}</option>
                        @endforeach
                    </x-nb.select>
                </x-nb.field>
            @elseif ($coverage === ReportCoverageKind::Store->value)
                <x-nb.field label="Toko" for="report-store" name="store">
                    <x-nb.select id="report-store" wire:model="store">
                        <option value="">Pilih toko</option>
                        @foreach ($this->stores as $store)
                            <option value="{{ $store->id }}">{{ $store->name }}{{ $store->status === StoreStatus::Deactivated ? ' ('.StoreStatus::Deactivated->label().')' : '' }}</option>
                        @endforeach
                    </x-nb.select>
                </x-nb.field>
            @endif

            <div class="grid grid-cols-2 gap-2.5">
                <x-nb.field label="Dari" for="report-from" name="from">
                    <x-nb.input type="date" id="report-from" wire:model="from" :max="$today" />
                </x-nb.field>
                <x-nb.field label="Sampai" for="report-to" name="to">
                    <x-nb.input type="date" id="report-to" wire:model="to" :max="$today" />
                </x-nb.field>
            </div>
            <p class="-mt-2 text-caption text-content-tertiary">Paling panjang 3 bulan.</p>

            <div class="rounded-lg bg-surface-secondary px-3.5 py-3 text-body-sm text-content-secondary">
                <p class="pb-1 font-semibold text-content-primary">Isi laporan</p>
                <ol class="list-inside list-decimal">
                    @foreach ($contents as $content)
                        <li>{{ $content }}</li>
                    @endforeach
                </ol>
            </div>

            <x-nb.button type="submit" size="lg" wire:loading.attr="disabled" wire:target="download">
                <x-nb.icon name="file" :size="16" />
                Unduh PDF
            </x-nb.button>
            <p wire:loading.remove wire:target="download" class="-mt-2 text-caption text-content-tertiary">PDF dibuat saat diunduh, biasanya beberapa detik.</p>
            <p wire:loading wire:target="download" class="-mt-2 text-caption text-content-tertiary">Memeriksa pilihan…</p>
        </form>
    </x-nb.card>

    @if ($showsSchedules || $showsDeliveries)
        <div class="flex min-w-0 flex-[2_1_520px] flex-col gap-4">
            @if ($showsSchedules)
                @php($scheduledReports = $this->scheduledReports)
                <x-nb.card title="Laporan terjadwal">
                    <x-slot:actions>
                        <x-nb.button variant="secondary" size="sm" :href="route('scheduled-reports.index', ['schedule' => 'new'])" wire:navigate>
                            <x-nb.icon name="plus" :size="14" />
                            Jadwal baru
                        </x-nb.button>
                    </x-slot:actions>

                    @if ($scheduledReports->isEmpty())
                        <x-nb.empty-state icon="file" title="Belum ada laporan terjadwal" description="Laporan terjadwal terkirim ke email penerima pukul 07.00 WIB." />
                    @else
                        <flux:table caption="Laporan terjadwal" min-width="560">
                            <flux:table.columns>
                                <flux:table.column>Laporan</flux:table.column>
                                <flux:table.column>Frekuensi</flux:table.column>
                                <flux:table.column>Cakupan</flux:table.column>
                                <flux:table.column>Penerima</flux:table.column>
                                <flux:table.column>Berikutnya</flux:table.column>
                            </flux:table.columns>

                            <flux:table.rows>
                                @foreach ($scheduledPage = $this->paginateRows($scheduledReports, 'scheduledPage') as $scheduled)
                                    @php($nextRun = $scheduled->nextRunAt($now))
                                    <flux:table.row wire:key="scheduled-{{ $scheduled->id }}">
                                        <flux:table.cell header>
                                            <a href="{{ route('scheduled-reports.index', ['schedule' => $scheduled->id]) }}" wire:navigate class="rounded-sm font-semibold text-content-primary hover:text-content-brand focus-ring">{{ $scheduled->name }}</a>
                                        </flux:table.cell>
                                        <flux:table.cell class="whitespace-nowrap">{{ $scheduled->frequency->scheduleLabel() }}</flux:table.cell>
                                        <flux:table.cell>{{ $scheduled->coverage()->label() }}</flux:table.cell>
                                        <flux:table.cell class="whitespace-nowrap">{{ Format::integer($scheduled->recipients->count()) }} email</flux:table.cell>
                                        <flux:table.cell class="whitespace-nowrap">{{ $nextRun === null ? 'Nonaktif' : Format::date($nextRun).', '.Format::time($nextRun) }}</flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>

                        <x-nb.pagination :paginator="$scheduledPage" label="Halaman laporan terjadwal" noun="laporan" />
                    @endif
                </x-nb.card>
            @endif

            @if ($showsDeliveries)
                @php($deliveries = $this->recentDeliveries)
                <x-nb.card title="Riwayat pengiriman">
                    <x-slot:actions>
                        @if ($deliveryCounts !== null && $deliveryCounts['finished'] > 0)
                            <x-nb.meta>
                                30 hari terakhir: <strong class="text-content-primary">{{ Format::integer($deliveryCounts['sent']) }} dari {{ Format::integer($deliveryCounts['finished']) }} terkirim</strong>
                                ({{ Format::percent($deliveryCounts['sent'] / $deliveryCounts['finished'] * 100) }})
                            </x-nb.meta>
                        @endif
                        <x-nb.button variant="link" size="sm" :href="route('report-deliveries.index')" wire:navigate>Lihat semua</x-nb.button>
                    </x-slot:actions>

                    @if ($deliveries->isEmpty())
                        <x-nb.empty-state icon="file" title="Belum ada pengiriman" description="Setiap laporan terjadwal yang terkirim atau gagal tercatat di sini." />
                    @else
                        <flux:table caption="Pengiriman terbaru" min-width="560">
                            <flux:table.columns>
                                <flux:table.column>Waktu kirim</flux:table.column>
                                <flux:table.column>Laporan</flux:table.column>
                                <flux:table.column>Status</flux:table.column>
                                <flux:table.column><span class="sr-only">Keterangan</span></flux:table.column>
                            </flux:table.columns>

                            <flux:table.rows>
                                @foreach ($deliveries as $delivery)
                                    @php($sentAt = $delivery->sent_at ?? $delivery->failed_at ?? $delivery->reference_time)
                                    <flux:table.row wire:key="delivery-{{ $delivery->id }}">
                                        <flux:table.cell header class="font-normal! whitespace-nowrap">{{ Format::date($sentAt) }}, {{ Format::time($sentAt) }}</flux:table.cell>
                                        <flux:table.cell>
                                            <span class="block">{{ $delivery->report_name }}</span>
                                            <x-nb.meta>{{ $delivery->shortPeriodLabel() }}</x-nb.meta>
                                        </flux:table.cell>
                                        <flux:table.cell><x-monitoring.report-delivery-status :delivery="$delivery" /></flux:table.cell>
                                        <flux:table.cell @class(['text-negative-fg' => $delivery->error !== null && $delivery->status !== \App\Enums\ReportDeliveryStatus::Sent])>
                                            {{ $delivery->status === \App\Enums\ReportDeliveryStatus::Sent ? '' : $delivery->error }}
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    @endif
                </x-nb.card>
            @endif
        </div>
    @endif
    </div>
</div>
