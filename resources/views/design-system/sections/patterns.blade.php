@php
    use Carbon\CarbonImmutable;

    $updatedAt = CarbonImmutable::parse('2026-12-12 16:45:00', 'UTC');
@endphp

<x-design-system.section id="patterns" title="Pola dashboard" description="Bagian atas setiap layar monitoring: page header, freshness pill, tile Perlu tindakan dan KPI tile. Nada delta KPI mengikuti arah perubahan dari Format::deltaDirection().">
    <x-design-system.example label="Page header dengan aksi">
        <div class="rounded-lg border border-dashed border-stroke-secondary bg-surface-secondary p-6">
            <x-nb.page-header title="Ringkasan hari ini" meta="Sabtu, 12 Desember 2026 · 5 wilayah, 142 toko">
                <x-slot:actions>
                    <x-nb.button-group aria-label="Periode">
                        <x-nb.button-group.item :pressed="true">Hari ini</x-nb.button-group.item>
                        <x-nb.button-group.item :pressed="false">7 hari</x-nb.button-group.item>
                        <x-nb.button-group.item :pressed="false">30 hari</x-nb.button-group.item>
                    </x-nb.button-group>
                    <x-nb.button variant="secondary">Ekspor</x-nb.button>
                    <x-nb.button href="#patterns">Buat laporan PDF</x-nb.button>
                </x-slot:actions>
            </x-nb.page-header>
        </div>
    </x-design-system.example>

    <x-design-system.example label="Freshness pill">
        <div class="flex flex-wrap items-center gap-3">
            <x-nb.freshness-pill :at="$updatedAt" />
            <x-nb.freshness-pill :at="$updatedAt" subject="Penjualan" />
        </div>
    </x-design-system.example>

    <x-design-system.example label="Action tile: negative, warning, info">
        <x-nb.card title="Perlu tindakan">
            <div class="grid gap-3 md:grid-cols-3">
                <x-nb.action-tile tone="negative" value="27 produk" href="#patterns" link="Tinjau stok habis">
                    Stok habis di 19 toko · restock sebelum toko buka
                </x-nb.action-tile>
                <x-nb.action-tile tone="warning" value="3 toko" href="#patterns" link="Cek status data toko">
                    Data telat lebih dari 2 jam · angka hari ini belum lengkap
                </x-nb.action-tile>
                <x-nb.action-tile tone="info" value="1 toko" href="#patterns" link="Telusuri penjualan">
                    Turun 20% atau lebih · SM Solo Baru ▼ 24,0%
                </x-nb.action-tile>
            </div>
        </x-nb.card>
    </x-design-system.example>

    <x-design-system.example label="KPI tile: naik, turun, tetap, tanpa delta">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-nb.kpi-tile label="Penjualan" :value="App\Support\Format::rupiahShort(4_820_000_000)" :delta="3.1" comparison="vs rata-rata Sabtu" />
            <x-nb.kpi-tile label="Margin kotor" value="18,2%" :delta="-0.9" unit="points" comparison="vs minggu lalu" />
            <x-nb.kpi-tile label="Transaksi" value="61.204" :delta="0" comparison="vs rata-rata Sabtu" />
            <x-nb.kpi-tile label="Member aktif" value="18.402" />
        </div>
        <p class="text-caption text-content-tertiary">Slot <code class="font-mono">sparkline</code> menampung sparkline dari bagian grafik.</p>
    </x-design-system.example>

    <x-design-system.example label="KPI tile: tone nilai negative, warning, positive, brand">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-nb.kpi-tile label="Produk stok habis" value="27" tone="negative" />
            <x-nb.kpi-tile label="Toko data telat" value="3" tone="warning" />
            <x-nb.kpi-tile label="Toko data lengkap" value="139" tone="positive" />
            <x-nb.kpi-tile label="Member baru" value="1.204" tone="brand" />
        </div>
        <p class="text-caption text-content-tertiary">Prop <code class="font-mono">tone</code> mewarnai angka utama; tanpa tone angka memakai content-primary.</p>
    </x-design-system.example>
</x-design-system.section>
