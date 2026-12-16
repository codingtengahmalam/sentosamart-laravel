{{--
    The PDF Report (design screen 10, A4), printed by Gotenberg (App\Monitoring\Reports\RenderReportPdf).
    Renders only from `report` (ReportData): no queries here. `stylesheet` is the inlined app CSS
    (ReportStylesheet), since Gotenberg's Chromium cannot reach the app. The page footer with the
    page numbers is reports/pdf-footer.
--}}
@php
    use App\Enums\ReportCoverageKind;
    use App\Monitoring\Reads\ExpiringSoon;
    use App\Monitoring\Rules\BusinessDay;
    use App\Support\Format;

    /** @var \App\Monitoring\Reads\ReportData $report */
    $period = Format::dateRange(BusinessDay::start($report->from), BusinessDay::start($report->to));
    $previousPeriod = Format::dateRange(BusinessDay::start($report->previousFrom), BusinessDay::start($report->previousTo), long: false);
    $madeAt = Format::date($report->generatedAt).', '.Format::time($report->generatedAt).($report->generatedBy !== null ? ', '.$report->generatedBy : '');
    $toneOf = fn (?float $change): string => match ($change === null ? null : Format::deltaDirection($change)->tone()) {
        'positive' => 'text-positive-fg',
        'negative' => 'text-negative-fg',
        default => 'text-content-secondary',
    };
    $perRegion = $report->coverage->kind === ReportCoverageKind::AllStores;
    $shareText = fn (?float $share): string => $share === null ? '–' : Format::percent($share * 100);
    $productLists = [
        ['title' => '10 produk terlaris', 'products' => $report->bestProducts, 'empty' => 'Belum ada penjualan pada periode ini.'],
        ['title' => '10 produk paling sepi', 'products' => $report->slowestProducts, 'empty' => 'Belum ada produk yang dijual toko pada periode ini.'],
    ];
    $th = 'border-b border-stroke-primary bg-surface-secondary px-2.5 py-1.5 text-left text-caption font-semibold text-content-secondary';
    $td = 'border-b border-stroke-primary px-2.5 py-1.5';
    $num = 'text-right tabular-nums whitespace-nowrap';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Laporan monitoring {{ $report->coverage->label() }}, {{ $period }}</title>
    <style>{!! $stylesheet !!}</style>
    <style>
        html, body { background: #ffffff; }
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        thead { display: table-header-group; }
        tr, [data-keep] { break-inside: avoid; }
        tbody > tr:last-child > * { border-bottom: 0; }
    </style>
</head>
<body class="font-sans text-caption text-content-primary antialiased">
    <article class="flex flex-col gap-3.5">
        <header class="flex items-start justify-between gap-4 border-b-2 border-surface-brand pb-3.5">
            <div class="flex items-center gap-2.5">
                <x-nb.logo :size="32" />
                <div class="flex flex-col">
                    <span class="text-[18px] leading-6 font-bold">Laporan monitoring</span>
                    <span class="text-content-tertiary">Sentosa Mart</span>
                </div>
            </div>
            <dl class="grid grid-cols-[auto_auto] gap-x-3 gap-y-0.5">
                <dt class="text-content-tertiary">Cakupan</dt>
                <dd class="font-semibold">{{ $report->coverage->label() }}</dd>
                <dt class="text-content-tertiary">Periode</dt>
                <dd class="font-semibold">{{ $period }}</dd>
                <dt class="text-content-tertiary">Dibuat</dt>
                <dd>{{ $madeAt }}</dd>
            </dl>
        </header>

        @if ($report->lateNowCount > 0)
            <x-nb.alert tone="warning">{{ Format::integer($report->lateNowCount) }} toko datanya telat saat laporan dibuat. Angka periode ini belum lengkap.</x-nb.alert>
        @endif

        <div class="grid grid-cols-4 gap-2.5" data-keep>
            <div class="flex flex-col gap-0.5 rounded-lg border border-stroke-primary px-3 py-2.5">
                <span class="text-content-secondary">Total penjualan</span>
                <span class="text-[18px] leading-6 font-bold tabular-nums">{{ Format::rupiahShort($report->netSales) }}</span>
                @if ($report->netSalesChangePercent === null)
                    <span class="text-content-tertiary">Periode lalu belum ada penjualan</span>
                @else
                    <span class="{{ $toneOf($report->netSalesChangePercent) }}">{{ Format::delta($report->netSalesChangePercent) }} <span class="text-content-tertiary">dari {{ $previousPeriod }}</span></span>
                @endif
            </div>
            <div class="flex flex-col gap-0.5 rounded-lg border border-stroke-primary px-3 py-2.5">
                <span class="text-content-secondary">Kejadian stockout</span>
                <span class="text-[18px] leading-6 font-bold tabular-nums">{{ Format::integer($report->stockoutCount) }}</span>
                <span class="text-content-tertiary">{{ Format::integer($report->expiringSoonBatchCount()) }} batch kedaluwarsa ≤ {{ ExpiringSoon::DAYS }} hari</span>
            </div>
            <div class="flex flex-col gap-0.5 rounded-lg border border-stroke-primary px-3 py-2.5">
                <span class="text-content-secondary">Member aktif</span>
                <span class="text-[18px] leading-6 font-bold tabular-nums">{{ Format::integer($report->members->active) }}</span>
                <span class="text-content-tertiary">{{ Format::integer($report->members->newMembers) }} baru · {{ Format::integer($report->members->inactive) }} tidak aktif</span>
            </div>
            <div class="flex flex-col gap-0.5 rounded-lg border border-stroke-primary px-3 py-2.5">
                <span class="text-content-secondary">Porsi penjualan member</span>
                <span class="text-[18px] leading-6 font-bold tabular-nums">{{ $shareText($report->memberShare) }}</span>
                <span class="text-content-tertiary">non-member {{ $report->memberShare === null ? '–' : Format::percent((1 - $report->memberShare) * 100) }}</span>
            </div>
        </div>

        @if ($report->breakdown !== [])
            <section class="flex flex-col gap-1.5">
                <h2 class="text-body-sm font-semibold">{{ $perRegion ? 'Penjualan per wilayah' : 'Penjualan per toko' }}</h2>
                <table class="w-full border-separate border-spacing-0">
                    <thead>
                        <tr>
                            <th scope="col" class="{{ $th }} w-[34%]">{{ $perRegion ? 'Wilayah' : 'Toko' }}</th>
                            @if ($perRegion)
                                <th scope="col" class="{{ $th }} {{ $num }} w-[12%]">Toko</th>
                            @endif
                            <th scope="col" class="{{ $th }} {{ $num }} w-[26%]">Penjualan</th>
                            <th scope="col" class="{{ $th }} {{ $num }} w-[14%]">Porsi</th>
                            <th scope="col" class="{{ $th }} {{ $num }} w-[14%]">vs periode lalu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report->breakdown as $row)
                            <tr>
                                <th scope="row" class="{{ $td }} text-left font-medium">{{ $row->name }}</th>
                                @if ($perRegion)
                                    <td class="{{ $td }} {{ $num }}">{{ Format::integer($row->storeCount) }}</td>
                                @endif
                                <td class="{{ $td }} {{ $num }}">{{ Format::rupiah($row->netSales) }}</td>
                                <td class="{{ $td }} {{ $num }}">{{ $shareText($row->share) }}</td>
                                <td class="{{ $td }} {{ $num }} {{ $toneOf($row->changePercent) }}">{{ $row->changePercent === null ? '–' : Format::delta($row->changePercent) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        <div class="grid grid-cols-2 gap-4">
            @foreach ($productLists as $list)
                <section class="flex flex-col gap-1.5" data-keep>
                    <h2 class="text-body-sm font-semibold">{{ $list['title'] }}</h2>
                    @if ($list['products'] === [])
                        <p class="rounded-lg bg-surface-secondary px-2.5 py-2 text-content-tertiary">{{ $list['empty'] }}</p>
                    @else
                        <table class="w-full border-separate border-spacing-0 text-micro font-normal">
                            <thead>
                                <tr>
                                    <th scope="col" class="{{ $th }} w-[58%] px-2 py-1 text-micro">Produk</th>
                                    <th scope="col" class="{{ $th }} {{ $num }} w-[42%] px-2 py-1 text-micro">Penjualan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($list['products'] as $product)
                                    <tr>
                                        <th scope="row" class="border-b border-stroke-primary px-2 py-1 text-left font-normal">{{ $product->name }}</th>
                                        <td class="border-b border-stroke-primary px-2 py-1 {{ $num }}">{{ Format::rupiah($product->netSales) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
            @endforeach
        </div>

        <section class="flex flex-col gap-1.5">
            <h2 class="text-body-sm font-semibold">Produk hampir kedaluwarsa</h2>
            @if ($report->expiringSoon === [])
                <p class="rounded-lg bg-surface-secondary px-2.5 py-2 text-content-tertiary">Tidak ada produk yang kedaluwarsa dalam {{ ExpiringSoon::DAYS }} hari saat laporan dibuat.</p>
            @else
                <table class="w-full border-separate border-spacing-0">
                    <thead>
                        <tr>
                            <th scope="col" class="{{ $th }} w-[40%]">Produk</th>
                            <th scope="col" class="{{ $th }} {{ $num }} w-[15%]">Batch</th>
                            <th scope="col" class="{{ $th }} {{ $num }} w-[15%]">Unit</th>
                            <th scope="col" class="{{ $th }} {{ $num }} w-[12%]">Toko</th>
                            <th scope="col" class="{{ $th }} {{ $num }} w-[18%]">Kedaluwarsa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report->expiringSoon as $product)
                            <tr>
                                <th scope="row" class="{{ $td }} text-left font-medium">{{ $product->name }}</th>
                                <td class="{{ $td }} {{ $num }}">{{ Format::integer($product->batches) }}</td>
                                <td class="{{ $td }} {{ $num }}">{{ Format::integer($product->quantity) }}</td>
                                <td class="{{ $td }} {{ $num }}">{{ Format::integer($product->stores) }}</td>
                                <td class="{{ $td }} {{ $num }}">{{ Format::date(BusinessDay::start($product->earliestExpiry)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="flex flex-col gap-1.5">
            <h2 class="text-body-sm font-semibold">Toko dengan data telat</h2>
            @if ($report->lateStores === [])
                <p class="rounded-lg bg-surface-secondary px-2.5 py-2 text-content-tertiary">Tidak ada toko yang datanya telat selama periode ini.</p>
            @else
                <table class="w-full border-separate border-spacing-0">
                    <thead>
                        <tr>
                            <th scope="col" class="{{ $th }} w-[36%]">Toko</th>
                            <th scope="col" class="{{ $th }} w-[34%]">Wilayah</th>
                            <th scope="col" class="{{ $th }} {{ $num }} w-[30%]">Kali telat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report->lateStores as $store)
                            <tr>
                                <th scope="row" class="{{ $td }} text-left font-medium">{{ $store->name }}</th>
                                <td class="{{ $td }}">{{ $store->regionName }}</td>
                                <td class="{{ $td }} {{ $num }}">{{ Format::integer($store->latePeriods) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </article>
</body>
</html>
