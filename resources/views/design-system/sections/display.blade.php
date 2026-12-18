@php
    use App\Support\Format;

    /**
     * @var list<array{name: string, region: string, sales: int, transactions: int, delta: float, status: string, tone: string}> $stores
     */
    $stores = [
        ['name' => 'SM Tunjungan', 'region' => 'Jawa Timur', 'sales' => 61_800_000, 'transactions' => 1_284, 'delta' => 3.1, 'status' => 'Lengkap', 'tone' => 'positive'],
        ['name' => 'SM Darmo', 'region' => 'Jawa Timur', 'sales' => 45_900_000, 'transactions' => 977, 'delta' => -24.0, 'status' => 'Telat 2 jam', 'tone' => 'warning'],
        ['name' => 'SM Rungkut', 'region' => 'Jawa Timur', 'sales' => 38_400_000, 'transactions' => 812, 'delta' => 0.9, 'status' => 'Lengkap', 'tone' => 'positive'],
        ['name' => 'SM Sanur Bypass', 'region' => 'Bali dan Nusa Tenggara', 'sales' => 0, 'transactions' => 0, 'delta' => 0.0, 'status' => 'Toko baru', 'tone' => 'info'],
    ];
@endphp

<x-design-system.section id="display" title="Tampilan dan state" description="badge, alert, card, meta, table, delta, progress, avatar, skeleton dan empty-state, termasuk galeri state dari desain.">
    <div class="grid gap-6 lg:grid-cols-2">
        <x-nb.card title="Badge" meta="Enam tone untuk status di tabel.">
            <div class="flex flex-wrap gap-2">
                <x-nb.badge>Netral</x-nb.badge>
                <x-nb.badge tone="brand">Data telat</x-nb.badge>
                <x-nb.badge tone="positive">Lengkap</x-nb.badge>
                <x-nb.badge tone="warning">Telat 2 jam</x-nb.badge>
                <x-nb.badge tone="negative">Stok habis</x-nb.badge>
                <x-nb.badge tone="info">Toko baru</x-nb.badge>
            </div>
        </x-nb.card>

        <x-nb.card title="Avatar" meta="Inisial, 32px (topbar) dan 40px (detail pengguna).">
            <div class="flex items-center gap-4">
                <x-nb.avatar name="Dewi Lestari" />
                <x-nb.avatar name="Bambang Setiawan" :size="40" />
                <x-nb.avatar initials="RA" />
            </div>
        </x-nb.card>

        <x-nb.card title="Delta" meta="Perubahan terhadap pembanding di sel tabel. Tanpa pembanding: tanda pisah.">
            <div class="flex flex-wrap items-center gap-6 text-body-sm tabular-nums">
                <x-nb.delta :value="3.1" />
                <x-nb.delta :value="-24.0" />
                <x-nb.delta :value="0" />
                <x-nb.delta :value="-0.9" unit="points" />
                <x-nb.delta :value="null" />
            </div>
        </x-nb.card>

        <x-nb.card title="Progress" meta="role=progressbar dengan aria-valuenow, nilai 0 sampai 100.">
            <div class="flex flex-col gap-4">
                <div class="flex flex-col gap-2">
                    <span class="text-body font-semibold text-content-primary">58 dari 142 toko selesai</span>
                    <x-nb.progress :value="41" label="Progres tarikan penjualan" />
                </div>
                <x-nb.progress :value="100" label="Progres tarikan stok" />
            </div>
        </x-nb.card>
    </div>

    <x-design-system.example label="Alert">
        <div class="grid gap-3 lg:grid-cols-2">
            <x-nb.alert tone="info" title="Data hari ini belum final">Angka dihitung ulang setiap jam sampai 00.00 WIB.</x-nb.alert>
            <x-nb.alert tone="positive" title="Jadwal disimpan">Laporan pertama dikirim Minggu, 13 Des 2026, 07.00.</x-nb.alert>
            <x-nb.alert tone="warning" title="3 toko datanya telat">Angka 12 Desember belum lengkap untuk Jawa Timur.</x-nb.alert>
            <x-nb.alert tone="negative" title="Laporan gagal dibuat">Rentang terlalu panjang untuk satu PDF. Persempit jadi 3 bulan atau pilih satu wilayah.</x-nb.alert>
        </div>
    </x-design-system.example>

    <x-design-system.example label="Card dengan aksi dan tabel">
        <x-nb.card title="Penjualan per toko" meta="Jawa Timur · Sabtu, 12 Des 2026">
            <x-slot:actions>
                <x-nb.button variant="secondary" size="sm">Ekspor</x-nb.button>
            </x-slot:actions>

            <flux:table caption="Penjualan per toko" :min-width="620">
                <flux:table.columns>
                    <flux:table.column>Toko</flux:table.column>
                    <flux:table.column align="end">Penjualan</flux:table.column>
                    <flux:table.column align="end">Transaksi</flux:table.column>
                    <flux:table.column align="end">vs minggu lalu</flux:table.column>
                    <flux:table.column>Status data</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($stores as $index => $store)
                        <flux:table.row :selected="$index === 1">
                            <flux:table.cell header>
                                {{ $store['name'] }}
                                <x-nb.meta class="font-normal">{{ $store['region'] }}</x-nb.meta>
                            </flux:table.cell>
                            <flux:table.cell align="end">{{ Format::rupiah($store['sales']) }}</flux:table.cell>
                            <flux:table.cell align="end">{{ Format::compact($store['transactions']) }}</flux:table.cell>
                            <flux:table.cell align="end">{{ Format::delta($store['delta']) }}</flux:table.cell>
                            <flux:table.cell><x-nb.badge :tone="$store['tone']">{{ $store['status'] }}</x-nb.badge></flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>

                <x-slot:footer>4 dari 25 toko</x-slot:footer>
            </flux:table>
        </x-nb.card>
    </x-design-system.example>

    <x-design-system.example label="Galeri state">
        <div class="grid items-start gap-5 md:grid-cols-2 xl:grid-cols-3">
            <x-nb.card title="Loading">
                <x-nb.skeleton.group label="Memuat ringkasan" class="grid grid-cols-3 gap-2">
                    @foreach (range(1, 3) as $tile)
                        <div class="flex flex-col gap-2 rounded-lg border border-stroke-primary p-3">
                            <x-nb.skeleton class="w-3/4" />
                            <x-nb.skeleton class="h-6 w-1/2" />
                            <x-nb.skeleton class="h-2.5 w-4/5" />
                        </div>
                    @endforeach
                </x-nb.skeleton.group>
            </x-nb.card>

            <x-nb.card title="Penjualan per jam">
                <x-nb.empty-state icon="alert-circle" title="Data penjualan gagal dimuat" description="Server tidak merespons" role="alert">
                    <x-slot:action>
                        <x-nb.button variant="secondary" size="sm">Coba lagi</x-nb.button>
                    </x-slot:action>
                </x-nb.empty-state>
            </x-nb.card>

            <x-nb.card title="SM Sanur Bypass" meta="Bali dan Nusa Tenggara · ditambahkan 19.20">
                <x-nb.empty-state icon="database" title="Belum ada data" description="Tarikan pertama 00.00 WIB" />
            </x-nb.card>

            <x-nb.card title="Alert, Jawa Timur">
                <div class="flex flex-wrap gap-1.5">
                    <x-nb.badge>Semua</x-nb.badge>
                    <x-nb.badge>Stok habis</x-nb.badge>
                    <x-nb.badge tone="brand">Data telat</x-nb.badge>
                </div>
                <x-nb.empty-state icon="bell" title="Tidak ada alert data telat" description="24 jam terakhir" />
            </x-nb.card>

            <x-nb.card title="Member yang tidak belanja 60 hari">
                <x-nb.input icon="search" value="Wulandari" aria-label="Cari member" />
                <x-nb.empty-state icon="search" title="Tidak ada yang cocok dengan “Wulandari”" description="Cari pakai nama lain atau nomor HP" />
            </x-nb.card>

            <x-nb.card title="Buat laporan PDF" meta="Semua lokasi · 1 Jan sampai 12 Des 2026">
                <x-nb.alert tone="negative" title="Laporan gagal dibuat">Rentang terlalu panjang untuk satu PDF.</x-nb.alert>
                <div class="flex gap-2">
                    <x-nb.button size="sm">Coba lagi</x-nb.button>
                    <x-nb.button variant="secondary" size="sm">Ubah rentang</x-nb.button>
                </div>
            </x-nb.card>
        </div>
    </x-design-system.example>
</x-design-system.section>
