@php
    use App\Enums\ExportTable;
    use App\Enums\ReportCoverageKind;
    use App\Enums\ReportDeliveryStatus;
    use App\Monitoring\Rules\BusinessDay;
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
                <x-nb.table caption="Riwayat pengiriman laporan terjadwal" min-width="960">
                    <x-slot:head>
                        <tr>
                            <x-nb.table.th>Waktu kirim</x-nb.table.th>
                            <x-nb.table.th>Laporan</x-nb.table.th>
                            <x-nb.table.th>Periode</x-nb.table.th>
                            <x-nb.table.th>Cakupan</x-nb.table.th>
                            <x-nb.table.th>Penerima</x-nb.table.th>
                            <x-nb.table.th>Status</x-nb.table.th>
                            <x-nb.table.th numeric>Percobaan</x-nb.table.th>
                            <x-nb.table.th>Keterangan</x-nb.table.th>
                        </tr>
                    </x-slot:head>

                    @foreach ($deliveries as $delivery)
                        @php($recipients = collect($delivery->recipients))
                        <x-nb.table.tr wire:key="delivery-{{ $delivery->id }}">
                            <x-nb.table.th scope="row" class="font-normal! whitespace-nowrap">
                                <span class="block">{{ $at($delivery->sent_at ?? $delivery->failed_at ?? $delivery->reference_time) }}</span>
                                <x-nb.meta>Jadwal {{ $at($delivery->reference_time) }}</x-nb.meta>
                            </x-nb.table.th>
                            <x-nb.table.td>
                                <span class="block font-semibold">{{ $delivery->report_name }}</span>
                                <x-nb.meta>{{ $delivery->frequency->label() }}</x-nb.meta>
                            </x-nb.table.td>
                            <x-nb.table.td class="whitespace-nowrap">{{ Format::dateRange(BusinessDay::start($delivery->period_from), BusinessDay::start($delivery->period_to), long: false) }}</x-nb.table.td>
                            <x-nb.table.td>{{ $delivery->coverage()->label() }}</x-nb.table.td>
                            <x-nb.table.td>
                                <span class="block">{{ Format::integer($recipients->count()) }} email</span>
                                <x-nb.meta class="line-clamp-2">{{ $recipients->pluck('name')->join(', ') }}</x-nb.meta>
                            </x-nb.table.td>
                            <x-nb.table.td><x-monitoring.report-delivery-status :delivery="$delivery" /></x-nb.table.td>
                            <x-nb.table.td numeric>{{ Format::integer($delivery->attempts) }}</x-nb.table.td>
                            <x-nb.table.td @class(['text-negative-fg' => $delivery->status === ReportDeliveryStatus::Failed])>
                                @if ($delivery->status === ReportDeliveryStatus::Sent)
                                    <a href="{{ $pdfLink($delivery) }}" class="rounded-sm font-semibold text-content-brand hover:text-surface-brand-hover focus-ring">Lihat PDF</a>
                                @else
                                    {{ $delivery->error }}
                                @endif
                            </x-nb.table.td>
                        </x-nb.table.tr>
                    @endforeach
                </x-nb.table>

                @if ($deliveries->lastPage() > 1)
                    <nav aria-label="Halaman riwayat pengiriman" class="flex flex-wrap items-center justify-between gap-3">
                        <x-nb.meta>
                            {{ Format::integer($deliveries->firstItem() ?? 0) }}–{{ Format::integer($deliveries->lastItem() ?? 0) }} dari {{ Format::integer($deliveries->total()) }} pengiriman · halaman {{ Format::integer($deliveries->currentPage()) }} dari {{ Format::integer($deliveries->lastPage()) }}
                        </x-nb.meta>
                        <div class="flex items-center gap-2">
                            <x-nb.button variant="secondary" size="sm" wire:click="previousPage" :disabled="$deliveries->onFirstPage()">Sebelumnya</x-nb.button>
                            <x-nb.button variant="secondary" size="sm" wire:click="nextPage" :disabled="! $deliveries->hasMorePages()">Berikutnya</x-nb.button>
                        </div>
                    </nav>
                @endif
            @endif
    </div>
</div>
