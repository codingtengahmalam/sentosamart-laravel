<x-design-system.section id="forms" title="Formulir" description="field, input, select, checkbox, radio, radio-card, toggle dan button-group. Semua meneruskan atribut (wire:model, name, disabled, class) ke kontrol native.">
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="flex flex-col gap-6 rounded-lg border border-stroke-primary bg-surface-primary p-6">
            <x-design-system.example label="Field dan input">
                <div class="flex flex-col gap-4">
                    <x-nb.field label="Nama laporan" for="ds-name" required help="Tampil di subjek email." >
                        <x-nb.input id="ds-name" name="ds_name" value="Penjualan harian Jawa Timur" aria-describedby="ds-name-description" />
                    </x-nb.field>
                    <x-nb.field label="Cari toko" for="ds-search">
                        <x-nb.input id="ds-search" icon="search" placeholder="Nama atau kode toko" />
                    </x-nb.field>
                    <x-nb.field label="Email penerima" for="ds-error" error="Email harus berupa alamat email yang valid.">
                        <x-nb.input id="ds-error" type="email" value="dewi@" state="error" />
                    </x-nb.field>
                    <x-nb.field label="Kode toko" for="ds-success" success="Kode toko ditemukan: SM Tunjungan.">
                        <x-nb.input id="ds-success" value="SBY-014" state="success" />
                    </x-nb.field>
                    <x-nb.field label="Wilayah (nonaktif)" for="ds-disabled">
                        <x-nb.input id="ds-disabled" value="Jawa Timur" disabled />
                    </x-nb.field>
                    <x-nb.field label="Kata sandi (viewable)" for="ds-password" help="Tombol mata menampilkan atau menyembunyikan kata sandi (aria-pressed).">
                        <x-nb.input id="ds-password" type="password" value="rahasia-toko" viewable />
                    </x-nb.field>
                </div>
            </x-design-system.example>

            <x-design-system.example label="Select native">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-nb.field label="Wilayah" for="ds-region">
                        <x-nb.select id="ds-region">
                            <option>Jawa Timur</option>
                            <option>Jabodetabek</option>
                            <option>Jawa Barat</option>
                        </x-nb.select>
                    </x-nb.field>
                    <x-nb.field label="Periode (nonaktif)" for="ds-period">
                        <x-nb.select id="ds-period" disabled>
                            <option>7 hari terakhir</option>
                        </x-nb.select>
                    </x-nb.field>
                    <x-nb.field label="Jam kirim" for="ds-hour" error="Pilih jam kirim.">
                        <x-nb.select id="ds-hour" state="error">
                            <option value="">Pilih jam</option>
                            <option>07.00 WIB</option>
                        </x-nb.select>
                    </x-nb.field>
                </div>
            </x-design-system.example>
        </div>

        <div class="flex flex-col gap-6 rounded-lg border border-stroke-primary bg-surface-primary p-6">
            <x-design-system.example label="Checkbox">
                <div class="flex flex-col gap-3">
                    <x-nb.checkbox label="Ingat saya" />
                    <x-nb.checkbox label="Sertakan toko nonaktif" checked />
                    <x-nb.checkbox label="Kirim salinan ke saya" description="Salinan dikirim ke email akun Anda." checked />
                    <x-nb.checkbox label="Nonaktif" disabled />
                    <x-nb.checkbox label="Nonaktif tercentang" disabled checked />
                </div>
            </x-design-system.example>

            <x-design-system.example label="Radio">
                <fieldset class="flex flex-col gap-3">
                    <legend class="pb-2 text-label text-content-primary">Format</legend>
                    <x-nb.radio name="ds-format" label="Excel (.xlsx)" description="Satu sheet per tabel" checked />
                    <x-nb.radio name="ds-format" label="CSV" description="Satu file per tabel, dalam .zip" />
                    <x-nb.radio name="ds-format-off" label="PDF (nonaktif)" disabled />
                </fieldset>
            </x-design-system.example>

            <x-design-system.example label="Radio card">
                <fieldset class="flex flex-col gap-2">
                    <legend class="pb-2 text-label text-content-primary">Cakupan</legend>
                    <x-nb.radio-card name="ds-scope" label="Semua toko" />
                    <x-nb.radio-card name="ds-scope" label="Satu wilayah" checked />
                    <x-nb.radio-card name="ds-scope" label="Satu toko" description="Pilih toko setelah ini." />
                    <x-nb.radio-card name="ds-scope-off" label="Nonaktif" disabled />
                </fieldset>
            </x-design-system.example>

            <x-design-system.example label="Toggle">
                <div class="flex max-w-sm flex-col gap-3">
                    <x-nb.toggle label="Data telat" description="Saat toko belum kirim data lebih dari 2 jam" class="w-full justify-between" checked />
                    <x-nb.toggle label="Stok habis" description="Saat stok produk utama habis" class="w-full justify-between" />
                    <x-nb.toggle label="Nonaktif" class="w-full justify-between" disabled />
                </div>
            </x-design-system.example>

            <x-design-system.example label="Button group (segmented)">
                <div class="flex flex-wrap gap-4">
                    <x-nb.button-group aria-label="Frekuensi">
                        <x-nb.button-group.item :pressed="true">Harian</x-nb.button-group.item>
                        <x-nb.button-group.item :pressed="false">Mingguan</x-nb.button-group.item>
                        <x-nb.button-group.item :pressed="false">Bulanan</x-nb.button-group.item>
                    </x-nb.button-group>
                </div>
            </x-design-system.example>
        </div>
    </div>

    <x-design-system.example label="Formulir dengan Alpine (state dari luar komponen)">
        <form
            x-data="{ name: 'Penjualan harian Jawa Timur', frequency: 'harian', region: 'Jawa Timur', scope: 'wilayah', copy: true, alertsOn: false }"
            x-on:submit.prevent
            class="grid gap-6 rounded-lg border border-stroke-primary bg-surface-primary p-6 lg:grid-cols-2"
        >
            <div class="flex flex-col gap-4">
                <x-nb.field label="Nama laporan" for="ds-alpine-name" required>
                    <x-nb.input id="ds-alpine-name" x-model="name" />
                </x-nb.field>

                <div class="flex flex-col gap-1.5">
                    <span id="ds-alpine-frequency" class="text-label text-content-primary">Frekuensi</span>
                    <x-nb.button-group aria-labelledby="ds-alpine-frequency">
                        @foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $value => $text)
                            <x-nb.button-group.item x-on:click="frequency = '{{ $value }}'" x-bind:aria-pressed="frequency === '{{ $value }}'">{{ $text }}</x-nb.button-group.item>
                        @endforeach
                    </x-nb.button-group>
                </div>

                <x-nb.field label="Wilayah" for="ds-alpine-region">
                    <x-nb.select id="ds-alpine-region" x-model="region">
                        <option>Jawa Timur</option>
                        <option>Jabodetabek</option>
                        <option>Bali dan Nusa Tenggara</option>
                    </x-nb.select>
                </x-nb.field>

                <fieldset class="flex flex-col gap-2">
                    <legend class="pb-2 text-label text-content-primary">Cakupan</legend>
                    <x-nb.radio-card name="ds-alpine-scope" value="semua" x-model="scope" label="Semua toko" />
                    <x-nb.radio-card name="ds-alpine-scope" value="wilayah" x-model="scope" label="Satu wilayah" />
                    <x-nb.radio-card name="ds-alpine-scope" value="toko" x-model="scope" label="Satu toko" />
                </fieldset>

                <x-nb.checkbox x-model="copy" label="Kirim salinan ke saya" />
                <x-nb.toggle x-model="alertsOn" label="Aktifkan alert data telat" />

                <div class="flex gap-2">
                    <x-nb.button type="submit">Simpan jadwal</x-nb.button>
                    <x-nb.button variant="secondary">Batal</x-nb.button>
                </div>
            </div>

            <dl class="flex flex-col gap-2 self-start rounded-lg bg-surface-secondary p-4 text-body-sm" aria-live="polite">
                <div class="flex justify-between gap-3"><dt class="text-content-secondary">Nama</dt><dd class="font-medium" x-text="name"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-content-secondary">Frekuensi</dt><dd class="font-medium" x-text="frequency"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-content-secondary">Wilayah</dt><dd class="font-medium" x-text="region"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-content-secondary">Cakupan</dt><dd class="font-medium" x-text="scope"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-content-secondary">Salinan</dt><dd class="font-medium" x-text="copy ? 'ya' : 'tidak'"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-content-secondary">Alert</dt><dd class="font-medium" x-text="alertsOn ? 'aktif' : 'mati'"></dd></div>
            </dl>
        </form>
    </x-design-system.example>
</x-design-system.section>
