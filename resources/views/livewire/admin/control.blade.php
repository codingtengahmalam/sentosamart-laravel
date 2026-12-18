@php
    use App\Enums\MonitoringMode;
    use App\Enums\PullKind;
    use App\Enums\PullOutcome;
    use App\Livewire\Admin\Control;
    use App\Services\Rules\BusinessDay;
    use App\Support\Format;
    use Carbon\CarbonImmutable;

    $mode = $this->mode;
    $isDemo = $mode === MonitoringMode::Demo;
    $stores = $this->stores;
    $progress = $this->batchProgress;

    $outcome = fn (?PullOutcome $outcome): array => match ($outcome) {
        PullOutcome::Success => ['positive', 'Berhasil'],
        PullOutcome::Failed => ['negative', 'Gagal'],
        PullOutcome::Skipped => ['neutral', 'Dilewati'],
        PullOutcome::Locked => ['warning', 'Terkunci'],
        null => ['info', 'Menunggu'],
    };
    $kindLabel = fn (PullKind $kind): string => match ($kind) {
        PullKind::Sales => 'penjualan',
        PullKind::Stock => 'stok',
        PullKind::Members => 'member',
    };
    $at = function (?string $iso): string {
        if ($iso === null) {
            return 'belum lengkap';
        }

        $moment = CarbonImmutable::parse($iso)->setTimezone(BusinessDay::TIMEZONE);

        return Format::date($moment).', '.Format::time($moment);
    };
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Kontrol demo" meta="Jalankan tarikan data dan cek toko telat dengan jalur yang sama seperti penjadwal">
        <x-slot:actions>
            <x-nb.badge :tone="$isDemo ? 'brand' : 'positive'">Mode {{ $isDemo ? 'demo' : 'live' }}</x-nb.badge>
        </x-slot:actions>
    </x-nb.page-header>

    @if ($isDemo)
        <x-nb.alert tone="info" title="Mode demo">
            Penjadwal tidak berjalan. Pilih waktu acuan untuk setiap tindakan agar semua skenario bisa ditunjukkan tanpa menunggu.
        </x-nb.alert>
    @else
        <x-nb.alert tone="info" title="Mode live">
            Penjadwal menjalankan tarikan dan cek toko telat otomatis. Tindakan di halaman ini selalu memakai waktu sekarang.
        </x-nb.alert>
    @endif

    <x-nb.card title="Jalankan tindakan" meta="Satu toko dijalankan langsung. Semua toko masuk antrean job, satu job per toko.">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
            <x-nb.field
                label="Waktu acuan (WIB)"
                for="reference-time"
                name="referenceTime"
                :help="$isDemo ? null : 'Mode live memakai waktu sekarang.'"
                class="lg:w-80"
            >
                <div class="flex gap-2">
                    <x-nb.input id="reference-time" type="datetime-local" step="60" wire:model="referenceTime" :disabled="! $isDemo" />
                    @if ($isDemo)
                        <x-nb.button variant="secondary" wire:click="useCurrentTime">Sekarang</x-nb.button>
                    @endif
                </div>
            </x-nb.field>

            <x-nb.field label="Toko" for="control-store" name="storeId" help="Cek toko telat dan laporan terjadwal selalu mencakup semua toko." class="lg:w-80">
                <x-nb.select id="control-store" wire:model="storeId">
                    <option value="">Semua toko aktif ({{ Format::integer($stores->count()) }})</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}" wire:key="control-store-{{ $store->id }}">{{ $store->name }} ({{ $store->code }})</option>
                    @endforeach
                </x-nb.select>
            </x-nb.field>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach (Control::ACTIONS as $action => $label)
                <x-nb.button
                    :variant="$action === 'pull-sales' ? 'primary' : 'secondary'"
                    wire:click="run('{{ $action }}')"
                    pending="run"
                    wire:key="run-{{ $action }}"
                >
                    {{ $label }}
                </x-nb.button>
            @endforeach
        </div>
    </x-nb.card>

    @if ($progress !== null)
        <div @if (! $progress->done) wire:poll.2s @endif>
        <x-nb.card
            :title="'Tarik '.$kindLabel($progress->kind).' semua toko'"
            :meta="'Waktu acuan '.Format::date($progress->referenceTime).', '.Format::time($progress->referenceTime)"
        >
            <div class="flex flex-col gap-2" role="status">
                <span class="text-body font-semibold text-content-primary">
                    {{ Format::integer($progress->processedJobs) }} dari {{ Format::integer($progress->totalJobs) }} toko selesai
                    @if ($progress->done)
                        · selesai
                    @endif
                </span>
                <x-nb.progress :value="$progress->percent()" label="Progres tarikan" />
            </div>

            @if ($progress->waitingForWorker)
                <x-nb.alert tone="warning" title="Menunggu worker">
                    Belum ada job yang diproses. Jalankan <code>php artisan queue:work</code> agar tarikan berjalan.
                </x-nb.alert>
            @endif

            <flux:table caption="Hasil per toko" min-width="640">
                <flux:table.columns>
                    <flux:table.column>Toko</flux:table.column>
                    <flux:table.column>Hasil</flux:table.column>
                    <flux:table.column align="end">Baris</flux:table.column>
                    <flux:table.column>Keterangan</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($batchRowPage = $this->paginateRows($progress->rows, 'batchPage') as $row)
                        @php([$tone, $label] = $outcome($row->outcome))
                        <flux:table.row wire:key="batch-row-{{ $row->store->id }}">
                            <flux:table.cell header>
                                <span class="block">{{ $row->store->name }}</span>
                                <x-nb.meta class="font-normal">{{ $row->store->code }}</x-nb.meta>
                            </flux:table.cell>
                            <flux:table.cell><x-nb.badge :tone="$tone">{{ $label }}</x-nb.badge></flux:table.cell>
                            <flux:table.cell align="end">{{ $row->outcome === null ? '–' : Format::integer($row->recordCount) }}</flux:table.cell>
                            <flux:table.cell @class(['text-negative-fg' => $row->outcome === PullOutcome::Failed])>
                                {{ $row->error ?? ($row->outcome === PullOutcome::Locked ? 'Dicoba lagi sebentar lagi' : '') }}
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>

            <x-nb.pagination :paginator="$batchRowPage" label="Halaman hasil per toko" noun="toko" />
        </x-nb.card>
        </div>
    @elseif ($lastRun !== null)
        <x-nb.card :title="Control::ACTIONS[$lastRun['action']] ?? $lastRun['action']" :meta="'Waktu acuan '.$at($lastRun['referenceTime'])">
            @if ($lastRun['action'] === 'send-due-reports')
                @php($queued = collect($lastRun['reports'] ?? [])->where('skipped', false))
                @if (($lastRun['reports'] ?? []) === [])
                    <x-nb.empty-state icon="file" title="Tidak ada laporan jatuh tempo" description="Laporan harian jatuh tempo setiap hari, mingguan setiap Senin, bulanan setiap tanggal 1." />
                @else
                    <x-nb.alert :tone="$queued->isEmpty() ? 'info' : 'positive'" :title="$queued->isEmpty() ? 'Semua periode sudah pernah dikirim' : Format::integer($queued->count()).' pengiriman masuk antrean'">
                        Pengiriman berjalan di worker antrean. Lihat hasilnya di riwayat pengiriman.
                    </x-nb.alert>

                    <flux:table caption="Laporan jatuh tempo" min-width="640">
                        <flux:table.columns>
                            <flux:table.column>Laporan</flux:table.column>
                            <flux:table.column>Periode</flux:table.column>
                            <flux:table.column align="end">Penerima</flux:table.column>
                            <flux:table.column>Hasil</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($dueReportPage = $this->paginateRows($lastRun['reports'], 'dueReportsPage') as $report)
                                <flux:table.row wire:key="due-report-{{ $report['id'] }}">
                                    <flux:table.cell header>{{ $report['name'] }}</flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap">{{ Format::dateRange(BusinessDay::start($report['from']), BusinessDay::start($report['to']), long: false) }}</flux:table.cell>
                                    <flux:table.cell align="end">{{ Format::integer($report['recipients']) }}</flux:table.cell>
                                    <flux:table.cell>
                                        <x-nb.badge :tone="$report['skipped'] ? 'neutral' : 'info'">{{ $report['skipped'] ? 'Sudah ada, dilewati' : 'Masuk antrean' }}</x-nb.badge>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>

                    <x-nb.pagination :paginator="$dueReportPage" label="Halaman laporan jatuh tempo" noun="laporan" />
                @endif
            @elseif ($lastRun['action'] === 'check-late')
                @php($late = collect($lastRun['lateChecks'])->where('late', true))
                @if ($lastRun['lateChecks'] === [])
                    <x-nb.empty-state icon="building-store" title="Belum ada toko terhubung" description="Toko baru terhubung setelah tarikan pertamanya berhasil." />
                @else
                    <x-nb.alert :tone="$late->isEmpty() ? 'positive' : 'warning'" :title="$late->isEmpty() ? 'Tidak ada toko telat' : Format::integer($late->count()).' toko telat lebih dari 2 jam'">
                        {{ Format::integer(count($lastRun['lateChecks'])) }} toko terhubung diperiksa.
                    </x-nb.alert>

                    <flux:table caption="Hasil cek toko telat" min-width="640">
                        <flux:table.columns>
                            <flux:table.column>Toko</flux:table.column>
                            <flux:table.column>Status</flux:table.column>
                            <flux:table.column>Tarikan berhasil tertua</flux:table.column>
                            <flux:table.column>Keterangan</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($lateCheckPage = $this->paginateRows($lastRun['lateChecks'], 'lateChecksPage') as $check)
                                <flux:table.row wire:key="late-{{ $check['code'] }}">
                                    <flux:table.cell header>
                                        <span class="block">{{ $check['store'] }}</span>
                                        <x-nb.meta class="font-normal">{{ $check['code'] }}</x-nb.meta>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <x-nb.badge :tone="$check['late'] ? 'warning' : 'positive'">{{ $check['late'] ? 'Telat' : 'Tepat waktu' }}</x-nb.badge>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap">{{ $at($check['oldestLastSuccessfulPull']) }}</flux:table.cell>
                                    <flux:table.cell>{{ $check['opened'] ? 'Periode telat dibuka, alert dikirim ke BI lead' : '' }}</flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>

                    <x-nb.pagination :paginator="$lateCheckPage" label="Halaman hasil cek toko telat" noun="toko" />
                @endif
            @else
                <flux:table caption="Hasil per toko" min-width="640">
                    <flux:table.columns>
                        <flux:table.column>Toko</flux:table.column>
                        <flux:table.column>Hasil</flux:table.column>
                        <flux:table.column align="end">Baris</flux:table.column>
                        <flux:table.column>Keterangan</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($pullPage = $this->paginateRows($lastRun['pulls'], 'pullsPage') as $pull)
                            @php([$tone, $label] = $outcome(PullOutcome::from($pull['outcome'])))
                            <flux:table.row wire:key="pull-{{ $pull['code'] }}">
                                <flux:table.cell header>
                                    <span class="block">{{ $pull['store'] }}</span>
                                    <x-nb.meta class="font-normal">{{ $pull['code'] }}</x-nb.meta>
                                </flux:table.cell>
                                <flux:table.cell><x-nb.badge :tone="$tone">{{ $label }}</x-nb.badge></flux:table.cell>
                                <flux:table.cell align="end">{{ Format::integer($pull['recordCount']) }}</flux:table.cell>
                                <flux:table.cell @class(['text-negative-fg' => $pull['outcome'] === PullOutcome::Failed->value])>{{ $pull['note'] }}</flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>

                <x-nb.pagination :paginator="$pullPage" label="Halaman hasil tarikan per toko" noun="toko" />
            @endif
        </x-nb.card>
    @endif

    @if ($this->simulatorEnabled)
        @php($scenarioProducts = $this->scenarioProducts)
        @php($activeScenarios = $this->activeScenarios)

        <x-nb.card title="Skenario simulator" meta="Ubah perilaku sistem toko simulasi. Skenario bertahan sampai dihapus.">
            <x-nb.field label="Toko" for="scenario-store" name="scenarioStoreId" class="lg:w-80">
                <x-nb.select id="scenario-store" wire:model.live="scenarioStoreId">
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}" wire:key="scenario-store-{{ $store->id }}">{{ $store->name }} ({{ $store->code }})</option>
                    @endforeach
                </x-nb.select>
            </x-nb.field>

            <div class="grid gap-4 lg:grid-cols-3">
                <div class="flex flex-col gap-3 rounded-lg border border-stroke-primary p-4">
                    <div class="flex flex-col">
                        <h3 class="text-heading-sm text-content-primary">Produk habis</h3>
                        <x-nb.meta>Tarikan stok berikutnya membuka stockout dan mengirim alert.</x-nb.meta>
                    </div>
                    @if ($scenarioProducts->isEmpty())
                        <x-nb.meta>Tarik stok toko ini dulu: produknya baru dikenal setelah tarikan stok.</x-nb.meta>
                    @else
                        <x-nb.field label="Produk" for="scenario-product" name="scenarioProductCode">
                            <x-nb.select id="scenario-product" wire:model="scenarioProductCode">
                                <option value="">Pilih produk</option>
                                @foreach ($scenarioProducts as $product)
                                    <option value="{{ $product->product_code }}" wire:key="scenario-product-{{ $product->product_code }}">{{ $product->product_name }} ({{ $product->product_code }})</option>
                                @endforeach
                            </x-nb.select>
                        </x-nb.field>
                    @endif
                    <div>
                        <x-nb.button pending="forceOutOfStock" wire:click="forceOutOfStock" :disabled="$scenarioProducts->isEmpty()">Kosongkan stok</x-nb.button>
                    </div>
                </div>

                <div class="flex flex-col gap-3 rounded-lg border border-stroke-primary p-4">
                    <div class="flex flex-col">
                        <h3 class="text-heading-sm text-content-primary">Penjualan turun</h3>
                        <x-nb.meta>Berlaku pada hari waktu acuan. Tarik penjualan mulai pukul 10.00 untuk alert penjualan turun.</x-nb.meta>
                    </div>
                    <x-nb.field label="Penurunan" for="scenario-drop" name="salesDropPercent">
                        <x-nb.select id="scenario-drop" wire:model="salesDropPercent">
                            @foreach (Control::SALES_DROP_PERCENTS as $percent)
                                <option value="{{ $percent }}">{{ $percent === 100 ? 'Berhenti total' : $percent.'%' }}</option>
                            @endforeach
                        </x-nb.select>
                    </x-nb.field>
                    <div>
                        <x-nb.button pending="setSalesDrop" wire:click="setSalesDrop">Turunkan penjualan</x-nb.button>
                    </div>
                </div>

                <div class="flex flex-col gap-3 rounded-lg border border-stroke-primary p-4">
                    <div class="flex flex-col">
                        <h3 class="text-heading-sm text-content-primary">Toko tidak merespons</h3>
                        <x-nb.meta>Semua tarikan gagal sampai dipulihkan. Lebih dari 2 jam kemudian, cek toko telat membuka periode telat.</x-nb.meta>
                    </div>
                    <div>
                        <x-nb.button pending="stopResponding" wire:click="stopResponding">Hentikan respons</x-nb.button>
                    </div>
                </div>
            </div>

            @if ($activeScenarios === [])
                <x-nb.meta>Belum ada skenario aktif.</x-nb.meta>
            @else
                <flux:table caption="Skenario aktif" min-width="720">
                    <flux:table.columns>
                        <flux:table.column>Toko</flux:table.column>
                        <flux:table.column>Skenario aktif</flux:table.column>
                        <flux:table.column><span class="sr-only">Aksi</span></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($scenarioPage = $this->paginateRows($activeScenarios, 'scenariosPage') as $scenario)
                            <flux:table.row wire:key="scenario-{{ $scenario['store']->id }}">
                                <flux:table.cell header>
                                    <span class="block">{{ $scenario['store']->name }}</span>
                                    <x-nb.meta class="font-normal">{{ $scenario['store']->code }}</x-nb.meta>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <div class="flex flex-col items-start gap-2">
                                        @if ($scenario['notResponding'])
                                            <span class="inline-flex flex-wrap items-center gap-2">
                                                <x-nb.badge tone="negative">Tidak merespons</x-nb.badge>
                                                <x-nb.button variant="link" size="sm" pending="startResponding" wire:click="startResponding({{ $scenario['store']->id }})">Merespons lagi</x-nb.button>
                                            </span>
                                        @endif
                                        @if ($scenario['salesDrop'] !== null)
                                            <span class="inline-flex flex-wrap items-center gap-2">
                                                <x-nb.badge tone="warning">
                                                    Penjualan turun {{ $scenario['salesDrop']['percent'] }}% · {{ Format::date(BusinessDay::start($scenario['salesDrop']['businessDay'])) }}
                                                </x-nb.badge>
                                                <x-nb.button variant="link" size="sm" pending="clearSalesDrop" wire:click="clearSalesDrop({{ $scenario['store']->id }})">Pulihkan</x-nb.button>
                                            </span>
                                        @endif
                                        @foreach ($scenario['outOfStock'] as $product)
                                            <span class="inline-flex flex-wrap items-center gap-2" wire:key="scenario-{{ $scenario['store']->id }}-{{ $product['code'] }}">
                                                <x-nb.badge tone="warning">Habis: {{ $product['name'] }}</x-nb.badge>
                                                <x-nb.button variant="link" size="sm" pending="clearOutOfStock" wire:click="clearOutOfStock({{ $scenario['store']->id }}, '{{ $product['code'] }}')">Isi ulang stok</x-nb.button>
                                            </span>
                                        @endforeach
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell class="text-right whitespace-nowrap">
                                    <x-nb.button variant="secondary" size="sm" pending="resetScenarios" wire:click="resetScenarios({{ $scenario['store']->id }})">Reset toko</x-nb.button>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>

                <x-nb.pagination :paginator="$scenarioPage" label="Halaman skenario aktif" noun="toko" />
            @endif
        </x-nb.card>
    @endif
</div>
