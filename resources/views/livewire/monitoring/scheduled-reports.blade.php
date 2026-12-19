@php
    use App\Enums\ReportCoverageKind;
    use App\Enums\ReportFrequency;
    use App\Support\Format;

    $coverages = [
        ReportCoverageKind::AllStores->value => 'Semua toko',
        ReportCoverageKind::Region->value => 'Satu wilayah',
        ReportCoverageKind::Store->value => 'Satu toko',
    ];
    $coverageLabel = fn ($report): string => match ($report->coverage_kind) {
        ReportCoverageKind::AllStores => 'Semua toko',
        ReportCoverageKind::Region => $report->region?->name ?? '–',
        ReportCoverageKind::Store => ($report->store?->name ?? '–').($report->store?->status === \App\Enums\StoreStatus::Deactivated ? ' (nonaktif)' : ''),
    };
    $nextRun = fn (?\Carbon\CarbonImmutable $at): string => $at === null ? 'Tidak dikirim' : Format::date($at).', '.Format::time($at);
@endphp

<div class="flex flex-col gap-4">
    @if ($title === null)
        @php($reports = $this->reports)

        <x-nb.page-header title="Jadwal laporan" meta="Laporan PDF yang dikirim otomatis lewat email pukul 07.00 WIB">
            <x-slot:actions>
                <x-nb.button variant="secondary" :href="route('report-deliveries.index')" wire:navigate>Riwayat pengiriman</x-nb.button>
                <x-nb.button wire:click="create">
                    <x-nb.icon name="plus" :size="16" />
                    Jadwal baru
                </x-nb.button>
            </x-slot:actions>
        </x-nb.page-header>

        @if ($reports->isEmpty())
            <x-nb.card>
                <x-nb.empty-state
                    icon="file"
                    title="Belum ada laporan terjadwal"
                    description="Buat jadwal agar laporan harian, mingguan atau bulanan terkirim ke email penerima tanpa disusun manual."
                >
                    <x-slot:action>
                        <x-nb.button wire:click="create">Jadwal baru</x-nb.button>
                    </x-slot:action>
                </x-nb.empty-state>
            </x-nb.card>
        @else
            <flux:table caption="Laporan terjadwal" min-width="760">
                <flux:table.columns>
                    <flux:table.column>Laporan</flux:table.column>
                    <flux:table.column>Frekuensi</flux:table.column>
                    <flux:table.column>Cakupan</flux:table.column>
                    <flux:table.column>Penerima</flux:table.column>
                    <flux:table.column>Berikutnya</flux:table.column>
                    <flux:table.column><span class="sr-only">Aksi</span></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($reportPage = $this->paginateRows($reports, 'reportsPage') as $report)
                        <flux:table.row wire:key="scheduled-report-{{ $report->id }}">
                            <flux:table.cell header>
                                <span class="block">{{ $report->name }}</span>
                                @unless ($report->is_active)
                                    <x-nb.badge tone="neutral" class="mt-1">Nonaktif</x-nb.badge>
                                @endunless
                            </flux:table.cell>
                            <flux:table.cell>
                                <span class="block">{{ $report->frequency->label() }}</span>
                                <x-nb.meta>{{ $report->frequency->scheduleLabel() }}</x-nb.meta>
                            </flux:table.cell>
                            <flux:table.cell>{{ $coverageLabel($report) }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="block">{{ Format::integer($report->recipients->count()) }} email</span>
                                <x-nb.meta class="line-clamp-2">{{ $report->recipients->pluck('name')->join(', ') }}</x-nb.meta>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $nextRun($report->nextRunAt($now)) }}</flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="inline-flex gap-1">
                                    <flux:button variant="ghost" size="sm" icon="pencil-square" inset="top bottom" wire:click="edit({{ $report->id }})" tooltip="Ubah" aria-label="Ubah {{ $report->name }}" />
                                    <flux:button variant="ghost" size="sm" color="red" icon="trash" inset="top bottom" wire:click="confirmDelete({{ $report->id }})" tooltip="Hapus" aria-label="Hapus {{ $report->name }}" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>

                @unless (App\Support\RowsPerPage::showsPager($reportPage))
                    <x-slot:footer>{{ Format::integer($reports->count()) }} laporan terjadwal</x-slot:footer>
                @endunless
            </flux:table>

            <x-nb.pagination :paginator="$reportPage" label="Halaman laporan terjadwal" noun="laporan" />
        @endif
    @else
        @php($users = $this->activeUsers)
        @php($chosen = collect($form['recipient_ids'])->map(fn (int $id) => $users->firstWhere('id', $id))->filter())
        @php($recipientError = $errors->first('form.recipient_ids') ?: $errors->first('form.recipient_ids.*'))

        <div class="flex flex-col gap-1">
            <div>
                <x-nb.button variant="link" wire:click="cancel">‹ Jadwal laporan</x-nb.button>
            </div>
            <x-nb.page-header :title="$title" />
        </div>

        <div class="flex flex-wrap items-start gap-3">
            <form wire:submit="save" class="flex min-w-0 flex-[2_1_520px] flex-col gap-5 rounded-lg border border-stroke-primary bg-surface-primary p-5">
                <x-nb.field label="Nama laporan" for="report-name" name="form.name" required>
                    <x-nb.input id="report-name" wire:model="form.name" placeholder="Penjualan harian Jawa Timur" autocomplete="off" />
                </x-nb.field>

                <div class="flex flex-col gap-1.5">
                    <span id="report-frequency" class="text-label text-content-primary">Frekuensi</span>
                    <div>
                        <x-nb.button-group aria-labelledby="report-frequency">
                            @foreach (ReportFrequency::cases() as $option)
                                <x-nb.button-group.item :pressed="$form['frequency'] === $option->value" wire:click="chooseFrequency('{{ $option->value }}')" wire:key="frequency-{{ $option->value }}">
                                    {{ $option->label() }}
                                </x-nb.button-group.item>
                            @endforeach
                        </x-nb.button-group>
                    </div>
                    <p class="text-caption text-content-secondary">Dikirim {{ $frequency->scheduleDescription() }}.</p>
                    @error('form.frequency')
                        <p class="text-caption text-negative-fg" data-field-error>{{ $message }}</p>
                    @enderror
                </div>

                <fieldset class="flex flex-col gap-2.5">
                    <legend class="pb-2 text-label text-content-primary">Cakupan</legend>
                    @foreach ($coverages as $value => $label)
                        <x-nb.radio name="coverage_kind" wire:model.live="form.coverage_kind" :value="$value" :label="$label" wire:key="coverage-{{ $value }}" />
                    @endforeach
                </fieldset>

                @if ($form['coverage_kind'] === ReportCoverageKind::Region->value)
                    <x-nb.field label="Wilayah" for="report-region" name="form.region_id" required>
                        <x-nb.select id="report-region" wire:model="form.region_id">
                            <option value="">Pilih wilayah</option>
                            @foreach ($this->regions as $region)
                                <option value="{{ $region->id }}" wire:key="region-{{ $region->id }}">{{ $region->name }}</option>
                            @endforeach
                        </x-nb.select>
                    </x-nb.field>
                @elseif ($form['coverage_kind'] === ReportCoverageKind::Store->value)
                    <x-nb.field label="Toko" for="report-store" name="form.store_id" required>
                        <x-nb.select id="report-store" wire:model="form.store_id">
                            <option value="">Pilih toko</option>
                            @foreach ($this->stores as $store)
                                <option value="{{ $store->id }}" wire:key="store-{{ $store->id }}">{{ $store->name }}</option>
                            @endforeach
                        </x-nb.select>
                    </x-nb.field>
                @endif

                <x-nb.field label="Penerima" for="report-recipient" required :error="$recipientError ?: null">
                    @if ($chosen->isNotEmpty())
                        <ul class="flex flex-wrap gap-2" aria-label="Penerima terpilih">
                            @foreach ($chosen as $user)
                                <li wire:key="recipient-{{ $user->id }}">
                                    <x-nb.chip removable :remove-label="'Hapus '.$user->name.' dari penerima'" wire:click="removeRecipient({{ $user->id }})">{{ $user->name }}</x-nb.chip>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <x-nb.select id="report-recipient" wire:model.live="recipientToAdd">
                        <option value="">Tambah penerima</option>
                        @foreach ($users as $user)
                            @unless (in_array($user->id, $form['recipient_ids'], true))
                                <option value="{{ $user->id }}" wire:key="recipient-option-{{ $user->id }}">{{ $user->name }} ({{ $user->role->label() }}) · {{ $user->email }}</option>
                            @endunless
                        @endforeach
                    </x-nb.select>
                </x-nb.field>

                <x-nb.toggle wire:model="form.active" label="Aktif" description="Jadwal nonaktif tidak dikirim sampai diaktifkan lagi." />

                <div class="flex flex-wrap gap-2 pt-1">
                    <x-nb.button type="submit" wire:loading.attr="disabled" wire:target="save">Simpan jadwal</x-nb.button>
                    <x-nb.button variant="secondary" wire:click="cancel">Batal</x-nb.button>
                    @if ($this->editingReport !== null)
                        <x-nb.button variant="danger" class="ml-auto" wire:click="confirmDelete({{ $this->editingReport->id }})">Hapus jadwal</x-nb.button>
                    @endif
                </div>
            </form>

            <x-nb.card title="Ringkasan jadwal" class="flex-[1_1_280px] gap-0!">
                <dl class="flex flex-col text-body">
                    <div class="flex justify-between gap-3 border-b border-stroke-primary py-2.5">
                        <dt class="text-content-secondary">Data</dt>
                        <dd class="text-right font-medium">{{ $frequency->periodLabel() }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-stroke-primary py-2.5">
                        <dt class="text-content-secondary">Kiriman pertama</dt>
                        <dd class="text-right font-medium">{{ Format::date($firstRun, long: true) }}, {{ Format::time($firstRun) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-content-secondary">Format</dt>
                        <dd class="text-right font-medium">PDF lewat email</dd>
                    </div>
                </dl>
            </x-nb.card>
        </div>
    @endif

    <x-nb.modal
        name="confirm-delete-scheduled-report"
        title="Hapus jadwal laporan?"
        description="Laporan ini tidak dikirim lagi. Riwayat pengirimannya tetap tersimpan."
    >
        <x-slot:footer>
            <flux:modal.close>
                <x-nb.button variant="secondary">Batal</x-nb.button>
            </flux:modal.close>
            <x-nb.button variant="danger" wire:click="delete">Hapus jadwal</x-nb.button>
        </x-slot:footer>
    </x-nb.modal>
</div>
