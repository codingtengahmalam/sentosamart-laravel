@php
    use App\Support\Format;

    $hours = ['06', '07', '08', '09', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '21', '22', '23'];
    $hourly = [60, 141, 191, 226, 256, 292, 332, 302, 263, 272, 320, 374, 412, 431, 382, 302, 214, 50];
    $hourlyAverage = [64, 137, 184, 219, 251, 284, 321, 294, 258, 266, 309, 361, 398, 416, 371, 293, 212, 205];
    $juta = fn (array $values): array => array_map(fn ($value) => $value * 1_000_000, $values);
    $rupiah = fn ($value) => Format::rupiahShort($value);
    $percent = fn ($value) => Format::percent($value);
@endphp

<x-design-system.section id="charts" title="Grafik" description="Grafik CSS yang dirender di server, tanpa library JS. Setiap grafik menerima array angka dan label, menghitung skalanya sendiri, dan punya tabel tersembunyi untuk pembaca layar. Arahkan kursor ke batang untuk melihat nilainya.">
    <div class="grid gap-6 lg:grid-cols-3">
        <x-nb.card title="Penjualan per jam" class="lg:col-span-2">
            <x-slot:actions>
                <x-nb.legend :items="[
                    ['label' => 'Hari ini', 'swatch' => 'brand'],
                    ['label' => 'Jam berjalan', 'swatch' => 'striped'],
                    ['label' => 'Rata-rata Sabtu', 'swatch' => 'average'],
                ]" />
            </x-slot:actions>
            <x-nb.bar-chart
                label="Penjualan per jam hari ini dibanding rata-rata Sabtu"
                :values="$juta($hourly)"
                :labels="$hours"
                :average="$juta($hourlyAverage)"
                average-label="Rata-rata Sabtu"
                category-label="Jam"
                value-label="Hari ini"
                :format="$rupiah"
                current
            />
        </x-nb.card>

        <x-nb.card title="Penjualan per kategori">
            <x-nb.bar-list
                label="Porsi penjualan per kategori"
                :items="[
                    ['label' => 'Sembako', 'value' => 31.4],
                    ['label' => 'Minuman', 'value' => 17.2],
                    ['label' => 'Makanan ringan', 'value' => 14.8],
                    ['label' => 'Susu dan olahan', 'value' => 11.6],
                    ['label' => 'Kebutuhan rumah', 'value' => 10.9],
                    ['label' => 'Lainnya', 'value' => 14.1],
                ]"
                :max="35"
                :format="$percent"
                value-label="Porsi"
            />
        </x-nb.card>

        <x-nb.card title="Bandingkan wilayah" class="lg:col-span-2">
            <x-slot:actions>
                <x-nb.legend :items="[
                    ['label' => 'Hari ini', 'swatch' => 'brand'],
                    ['label' => 'Rata-rata Sabtu, 4 minggu', 'swatch' => 'muted'],
                ]" />
            </x-slot:actions>
            <x-nb.grouped-bar-chart
                label="Penjualan per wilayah hari ini dibanding rata-rata Sabtu 4 minggu"
                :series="['Hari ini', 'Rata-rata Sabtu, 4 minggu']"
                category-label="Wilayah"
                :format="$rupiah"
                :groups="[
                    ['label' => 'Jabodetabek', 'values' => [1_940_000_000, 1_851_000_000], 'meta' => 'Rp1,94 M, ▲ 4,8%'],
                    ['label' => 'Jawa Barat', 'values' => [980_000_000, 958_000_000], 'meta' => 'Rp980 jt, ▲ 2,2%'],
                    ['label' => 'Jawa Timur', 'values' => [790_000_000, 779_000_000], 'meta' => 'Rp790 jt, ▲ 1,4%'],
                    ['label' => 'Jawa Tengah dan DIY', 'values' => [710_000_000, 758_000_000], 'meta' => 'Rp710 jt, ▼ 6,3%', 'tone' => 'negative'],
                    ['label' => 'Bali dan Nusa Tenggara', 'values' => [400_000_000, 378_000_000], 'meta' => 'Rp400 jt, ▲ 5,9%'],
                ]"
            />
        </x-nb.card>

        <x-nb.card title="Penjualan per toko" meta="Garis putus-putus: rata-rata Sabtu">
            <x-nb.bar-list
                label="Penjualan per toko hari ini dibanding rata-rata Sabtu"
                :items="[
                    ['label' => 'SM Tunjungan', 'value' => 45_900_000, 'marker' => 44_300_000, 'delta' => 3.6],
                    ['label' => 'SM Manyar', 'value' => 40_200_000, 'marker' => 41_100_000, 'delta' => -2.2],
                    ['label' => 'SM Darmo', 'value' => 37_800_000, 'marker' => 36_400_000, 'delta' => 3.8],
                    ['label' => 'SM Rungkut', 'value' => 31_500_000, 'marker' => 31_500_000, 'delta' => 0],
                ]"
                :max="48_000_000"
                :format="$rupiah"
                category-label="Toko"
                marker-label="Rata-rata Sabtu"
            />
        </x-nb.card>

        <x-nb.card title="Penjualan per wilayah" meta="Dengan baris meta per item" class="lg:col-span-3">
            <x-nb.bar-list
                label="Penjualan per wilayah hari ini dibanding rata-rata Sabtu"
                :items="[
                    ['label' => 'Jabodetabek', 'meta' => '48 toko · Rp40,4 jt per toko', 'value' => 1_940_000_000, 'marker' => 1_851_000_000, 'delta' => 4.8],
                    ['label' => 'Jawa Barat', 'meta' => '31 toko · Rp31,6 jt per toko', 'value' => 980_000_000, 'marker' => 958_000_000, 'delta' => 2.2],
                    ['label' => 'Jawa Tengah dan DIY', 'meta' => '24 toko · Rp29,6 jt per toko', 'value' => 710_000_000, 'marker' => 758_000_000, 'delta' => -6.3],
                ]"
                :format="$rupiah"
                category-label="Wilayah"
                marker-label="Rata-rata Sabtu"
            />
        </x-nb.card>

        <x-nb.card title="Porsi penjualan member, hari ini" class="lg:col-span-2">
            <x-slot:actions>
                <x-nb.legend :items="[
                    ['label' => 'Member', 'swatch' => 'brand'],
                    ['label' => 'Non-member', 'swatch' => 'muted'],
                ]" />
            </x-slot:actions>
            <x-nb.stacked-bar
                label="Porsi penjualan member per wilayah"
                category-label="Wilayah"
                :rows="[
                    ['label' => 'Nasional', 'values' => [41.6, 58.4], 'strong' => true],
                    ['label' => 'Jabodetabek', 'values' => [44.3, 55.7]],
                    ['label' => 'Bali dan Nusa Tenggara', 'values' => [42.9, 57.1]],
                    ['label' => 'Jawa Timur', 'values' => [40.5, 59.5]],
                    ['label' => 'Jawa Barat', 'values' => [39.8, 60.2]],
                ]"
            />
        </x-nb.card>

        <x-nb.card title="Status data toko">
            <x-slot:actions>
                <x-nb.legend :items="[
                    ['label' => 'Tepat waktu', 'swatch' => 'positive'],
                    ['label' => 'Telat', 'swatch' => 'warning'],
                ]" />
            </x-slot:actions>
            <div class="flex flex-col gap-4">
                <x-nb.freshness-bar label="Penjualan" :fresh="139" :total="142" meta="Tarik terakhir 23.45 · berikutnya 00.00" />
                <x-nb.freshness-bar label="Stok" :fresh="142" :total="142" meta="Tarik terakhir 23.00 · berikutnya 00.00" />
                <x-nb.freshness-bar label="Member" :fresh="0" :total="142" meta="Belum ada tarikan hari ini" />
            </div>
        </x-nb.card>
    </div>

    <x-design-system.example label="Sparkline di KPI tile">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-nb.kpi-tile label="Penjualan" value="Rp4,82 M" :delta="3.1" comparison="vs rata-rata Sabtu">
                <x-slot:sparkline>
                    <x-nb.sparkline
                        label="Penjualan 7 hari"
                        :values="[4.61e9, 3.98e9, 3.92e9, 4.05e9, 4.11e9, 4.46e9, 4.82e9]"
                        :labels="['Min 6', 'Sen 7', 'Sel 8', 'Rab 9', 'Kam 10', 'Jum 11', 'Sab 12']"
                        :format="$rupiah"
                        current
                    />
                </x-slot:sparkline>
            </x-nb.kpi-tile>
            <x-nb.kpi-tile label="Transaksi" value="61.204" :delta="1.8" comparison="vs rata-rata Sabtu">
                <x-slot:sparkline>
                    <x-nb.sparkline
                        label="Transaksi 7 hari"
                        :values="[59_100, 51_800, 51_200, 52_600, 53_400, 57_900, 61_204]"
                        :labels="['Min 6', 'Sen 7', 'Sel 8', 'Rab 9', 'Kam 10', 'Jum 11', 'Sab 12']"
                    />
                </x-slot:sparkline>
            </x-nb.kpi-tile>
        </div>
    </x-design-system.example>

    <x-design-system.example label="Data kosong dan semua nol">
        <div class="grid gap-6 lg:grid-cols-3">
            <x-nb.card title="Bar chart kosong">
                <x-nb.bar-chart label="Penjualan per jam" :values="[]" />
            </x-nb.card>
            <x-nb.card title="Bar chart semua nol">
                <x-nb.bar-chart label="Penjualan per jam" :values="[0, 0, 0, 0]" :labels="['06', '07', '08', '09']" :average="0" />
            </x-nb.card>
            <x-nb.card title="Daftar dan grafik lain kosong">
                <div class="flex flex-col gap-4">
                    <x-nb.bar-list label="Penjualan per kategori" :items="[]" />
                    <x-nb.stacked-bar label="Porsi member" :rows="[['label' => 'Nasional', 'values' => [0, 0]]]" />
                    <x-nb.sparkline label="Tren 7 hari" :values="[]" />
                    <x-nb.grouped-bar-chart label="Bandingkan wilayah" :groups="[]" :height="120" />
                </div>
            </x-nb.card>
        </div>
    </x-design-system.example>
</x-design-system.section>
