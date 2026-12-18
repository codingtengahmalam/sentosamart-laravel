@php
    use Illuminate\Pagination\LengthAwarePaginator;

    /**
     * Sample paginators for the pagination example: the first of 50 pages, and a page in the middle.
     *
     * @var LengthAwarePaginator<int, int> $firstPage
     */
    $firstPage = new LengthAwarePaginator(range(1, 25), 1_234, 25, 1);
    $middlePage = new LengthAwarePaginator(range(1, 50), 412, 50, 3);
@endphp

<x-design-system.section id="navigation" title="Navigasi dan dialog" description="tabs (role=tablist), chip (aria-pressed, atau removable), breadcrumb, pagination, modal (Flux, restyle) dan dropdown (Flux, restyle). Tabs dan chip menyimpan pilihan di luar komponen: wire:model atau x-model.">
    <div class="grid gap-6 lg:grid-cols-2">
        <x-nb.card title="Tabs" meta="Alpine x-model mengganti panel.">
            <div x-data="{ tab: 'habis' }" class="flex flex-col gap-4">
                <x-nb.tabs x-model="tab" value="habis" aria-label="Tampilan stok">
                    <x-nb.tabs.tab name="habis" id="ds-tab-habis" aria-controls="ds-panel">Stok habis (27)</x-nb.tabs.tab>
                    <x-nb.tabs.tab name="exp" id="ds-tab-exp" aria-controls="ds-panel">Kedaluwarsa dalam 7 hari</x-nb.tabs.tab>
                    <x-nb.tabs.tab name="bulan" id="ds-tab-bulan" aria-controls="ds-panel">Kejadian stockout per bulan</x-nb.tabs.tab>
                </x-nb.tabs>
                <div id="ds-panel" role="tabpanel" x-bind:aria-labelledby="'ds-tab-' + tab" class="text-body text-content-secondary">
                    Panel aktif: <span class="font-semibold text-content-primary" x-text="tab" data-test="ds-tab-value">habis</span>
                </div>
            </div>
        </x-nb.card>

        <x-nb.card title="Chip filter" meta="Satu pilihan, terisi content-primary saat aktif.">
            <div x-data="{ filter: 'semua' }" class="flex flex-col gap-4">
                <x-nb.chips x-model="filter" value="semua" aria-label="Jenis alert">
                    <x-nb.chip name="semua">Semua</x-nb.chip>
                    <x-nb.chip name="stok">Stok habis</x-nb.chip>
                    <x-nb.chip name="jual">Penjualan turun</x-nb.chip>
                    <x-nb.chip name="telat">Data telat</x-nb.chip>
                </x-nb.chips>
                <p class="text-body text-content-secondary">Filter: <span class="font-semibold text-content-primary" x-text="filter" data-test="ds-chip-value">semua</span></p>
                <div class="flex flex-wrap gap-2">
                    <x-nb.chip :pressed="false">Chip mandiri</x-nb.chip>
                    <x-nb.chip :pressed="true">Chip mandiri aktif</x-nb.chip>
                </div>
            </div>
        </x-nb.card>

        <x-nb.card title="Chip removable" meta="Pilihan yang bisa dihapus, misalnya penerima laporan. Atribut wire:click atau x-on:click jatuh ke tombol ×.">
            <ul x-data="{ recipients: ['Dewi Lestari', 'Bambang Setiawan', 'Rina Ayu'] }" class="flex flex-wrap gap-2" aria-label="Penerima terpilih">
                <template x-for="recipient in recipients" x-bind:key="recipient">
                    <li>
                        <x-nb.chip removable remove-label="Hapus dari penerima" x-bind:aria-label="`Hapus ${recipient} dari penerima`" x-on:click="recipients = recipients.filter((name) => name !== recipient)">
                            <span x-text="recipient"></span>
                        </x-nb.chip>
                    </li>
                </template>
            </ul>
        </x-nb.card>

        <x-nb.card title="Breadcrumb" meta="Drill-down: setiap level kecuali yang aktif adalah tautan.">
            <x-nb.breadcrumb label="Jejak drill-down" :items="[
                ['label' => 'Semua wilayah', 'href' => '#navigation'],
                ['label' => 'Jabodetabek', 'href' => '#navigation'],
                ['label' => 'SM Bekasi Timur'],
            ]" />
            <x-nb.breadcrumb :items="[['label' => 'Monitoring', 'href' => '#navigation'], ['label' => 'Ringkasan']]" />
        </x-nb.card>

        <x-nb.card title="Pagination" meta="Jumlah baris per halaman (10, 25, 50, 100), sebelumnya dan berikutnya untuk tabel Livewire (PaginatesRows). Tidak tampil kalau semua baris muat di halaman terkecil." class="lg:col-span-2">
            <x-nb.pagination :paginator="$firstPage" label="Halaman member tidak aktif" noun="member" />
            <x-nb.pagination :paginator="$middlePage" label="Halaman riwayat alert" noun="alert" />
        </x-nb.card>

        <x-nb.card title="Modal dan dropdown" meta="Modal menjebak fokus dan tertutup dengan Escape atau klik latar.">
            <div class="flex flex-wrap items-center gap-3">
                <flux:modal.trigger name="ds-export">
                    <x-nb.button variant="secondary">Ekspor</x-nb.button>
                </flux:modal.trigger>

                <flux:dropdown position="bottom" align="start">
                    <x-nb.button variant="secondary">
                        Menu pengguna
                        <x-nb.icon name="chevron-down" :size="16" />
                    </x-nb.button>

                    <flux:menu>
                        <div class="flex items-center gap-2 px-3 py-2">
                            <x-nb.avatar name="Dewi Lestari" />
                            <div class="flex flex-col">
                                <span class="text-heading-sm text-content-primary">Dewi Lestari</span>
                                <x-nb.meta>Regional manager</x-nb.meta>
                            </div>
                        </div>
                        <flux:menu.separator />
                        <flux:menu.item href="#navigation">Pengaturan</flux:menu.item>
                        <flux:menu.item as="button" type="button">Keluar</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>
            </div>
        </x-nb.card>
    </div>

    <x-nb.modal name="ds-export" title="Ekspor data ringkasan">
        <fieldset class="flex flex-col gap-3">
            <legend class="pb-2 text-label text-content-primary">Format</legend>
            <x-nb.radio name="ds-export-format" label="Excel (.xlsx)" description="Satu sheet per tabel" checked />
            <x-nb.radio name="ds-export-format" label="CSV" description="Satu file per tabel, dalam .zip" />
        </fieldset>
        <p class="text-caption text-content-secondary">Cakupan: semua lokasi · Sabtu, 12 Des 2026</p>

        <x-slot:footer>
            <flux:modal.close>
                <x-nb.button variant="secondary">Batal</x-nb.button>
            </flux:modal.close>
            <flux:modal.close>
                <x-nb.button>Unduh</x-nb.button>
            </flux:modal.close>
        </x-slot:footer>
    </x-nb.modal>
</x-design-system.section>
