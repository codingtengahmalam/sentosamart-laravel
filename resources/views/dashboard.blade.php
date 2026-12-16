<x-layouts::app title="Ringkasan">
    <x-nb.page-header title="Ringkasan" :meta="App\Support\Format::date(now(), long: true)" />

    <x-nb.card>
        <x-nb.empty-state
            icon="chart-line"
            title="Modul monitoring belum tersedia"
            description="Ringkasan, penjualan, stok, member dan laporan akan tampil di sini setelah modulnya dibangun."
        />
    </x-nb.card>
</x-layouts::app>
