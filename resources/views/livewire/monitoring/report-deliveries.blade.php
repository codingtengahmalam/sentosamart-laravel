@php
    use App\Enums\ExportTable;
    use App\Enums\ReportCoverageKind;
    use App\Enums\ReportDeliveryStatus;
    use App\Services\Rules\BusinessDay;
    use App\Support\Format;

    $at = fn ($moment): string => Format::date($moment).', '.Format::time($moment);
    $pdfLink = fn ($delivery): string => route('reports.download', array_filter([
        'coverage' => $delivery->coverage_kind->value,
        'region' => $delivery->coverage_kind === ReportCoverageKind::Region ? $delivery->region_id : null,
        'store' => $delivery->coverage_kind === ReportCoverageKind::Store ? $delivery->store_id : null,
        'from' => $delivery->period_from,
        'to' => $delivery->period_to,
    ], fn (mixed $value): bool => $value !== null));
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Riwayat pengiriman" meta="Setiap laporan terjadwal yang terkirim, gagal atau masih dalam antrean, terbaru di atas">
        <x-slot:actions>
            <x-monitoring.export-buttons :links="$this->exportLinks(ExportTable::ReportDeliveries, [])" />
            @can('manage-scheduled-reports')
                <x-nb.button variant="secondary" :href="route('scheduled-reports.index')" wire:navigate>Jadwal laporan</x-nb.button>
            @endcan
        </x-slot:actions>
    </x-nb.page-header>

    <div wire:loading.class="opacity-60" wire:target="previousPage,nextPage" class="flex flex-col gap-3 transition-opacity">
            @if ($deliveries === null)
                <x-nb.empty-state icon="alert-circle" title="Riwayat pengiriman gagal dimuat" description="Server tidak merespons.">
                    <x-slot:action>
                        <x-nb.button variant="secondary" wire:click="$refresh">Coba lagi</x-nb.button>
                    </x-slot:action>
                </x-nb.empty-state>
            @elseif ($deliveries->isEmpty())
                <x-nb.empty-state
                    icon="file"
                    title="Belum ada pengiriman"
                    description="Laporan terjadwal dikirim pukul 07.00 WIB pada hari jatuh temponya, lalu tercatat di sini."
                />
            @else
                <flux:table caption="Riwayat pengiriman laporan terjadwal" min-width="960">
                    <flux:table.columns>
                        <flux:table.column>Waktu kirim</flux:table.column>
                        <flux:table.column>Laporan</flux:table.column>
                        <flux:table.column>Periode</flux:table.column>
                        <flux:table.column>Cakupan</flux:table.column>
                        <flux:table.column>Penerima</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column align="end">Percobaan</flux:table.column>
                        <flux:table.column>Keterangan</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($deliveries as $delivery)
                            @php($recipients = collect($delivery->recipients))
                            <flux:table.row wire:key="delivery-{{ $delivery->id }}">
                                <flux:table.cell header class="font-normal! whitespace-nowrap">
                                    <span class="block">{{ $at($delivery->sent_at ?? $delivery->failed_at ?? $delivery->reference_time) }}</span>
                                    <x-nb.meta>Jadwal {{ $at($delivery->reference_time) }}</x-nb.meta>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <span class="block font-semibold">{{ $delivery->report_name }}</span>
                                    <x-nb.meta>{{ $delivery->frequency->label() }}</x-nb.meta>
                                </flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap">{{ Format::dateRange(BusinessDay::start($delivery->period_from), BusinessDay::start($delivery->period_to), long: false) }}</flux:table.cell>
                                <flux:table.cell>{{ $delivery->coverage()->label() }}</flux:table.cell>
                                <flux:table.cell>
                                    <span class="block">{{ Format::integer($recipients->count()) }} email</span>
                                    <x-nb.meta class="line-clamp-2">{{ $recipients->pluck('name')->join(', ') }}</x-nb.meta>
                                </flux:table.cell>
                                <flux:table.cell><x-monitoring.report-delivery-status :delivery="$delivery" /></flux:table.cell>
                                <flux:table.cell align="end">{{ Format::integer($delivery->attempts) }}</flux:table.cell>
                                <flux:table.cell @class(['text-negative-fg' => $delivery->status === ReportDeliveryStatus::Failed])>
                                    @if ($delivery->status === ReportDeliveryStatus::Sent)
                                        <a href="{{ $pdfLink($delivery) }}" class="rounded-sm font-semibold text-content-brand hover:text-surface-brand-hover focus-ring">Lihat PDF</a>
                                    @else
                                        {{ $delivery->error }}
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>

                <x-nb.pagination :paginator="$deliveries" label="Halaman riwayat pengiriman" noun="pengiriman" />
            @endif
    </div>
</div>
