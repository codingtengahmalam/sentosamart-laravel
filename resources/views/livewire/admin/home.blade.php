@php
    use App\Support\Format;
    use Illuminate\Support\Facades\Route;

    $overview = $this->overview;
    $regionNames = $overview->regionsWithoutRegionalManager->pluck('name');
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Beranda admin" meta="Toko, wilayah dan pengguna back office" />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-nb.kpi-tile label="Toko terhubung" :value="Format::percent($overview->connectedPercentage)" />
        <x-nb.kpi-tile label="Toko aktif" :value="Format::integer($overview->activeStores)" />
        <x-nb.kpi-tile label="Belum terhubung" :value="Format::integer($overview->notConnectedStores)" />
        <x-nb.kpi-tile label="Toko nonaktif" :value="Format::integer($overview->deactivatedStores)" />
    </div>

    <x-nb.meta>
        Persentase toko terhubung = toko terhubung ÷ toko aktif ({{ Format::integer($overview->connectedStores) }} dari {{ Format::integer($overview->activeStores) }}). Toko nonaktif tidak dihitung.
    </x-nb.meta>

    @if ($regionNames->isNotEmpty())
        <x-nb.alert tone="warning" :title="$regionNames->count() === 1 ? '1 wilayah tanpa Regional Manager' : Format::integer($regionNames->count()).' wilayah tanpa Regional Manager'">
            {{ $regionNames->join(', ', ' dan ') }}. Alert stok habis dan penjualan turun untuk toko di wilayah ini tetap tercatat, tetapi tidak dikirim ke siapa pun.
            @can('manage-users')
                <a href="{{ route('admin.users') }}" wire:navigate class="rounded-sm font-semibold text-content-brand underline underline-offset-3 focus-ring">Atur Regional Manager</a>
            @endcan
        </x-nb.alert>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @can('manage-users')
            <x-nb.action-tile tone="info" :value="Format::integer($overview->activeUsers)" :href="route('admin.users')" link="Kelola pengguna">
                Pengguna aktif · buat pengguna, atur peran dan akses
            </x-nb.action-tile>
        @endcan

        @can('manage-locations')
            <x-nb.action-tile tone="info" :value="Format::integer($overview->regionCount)" :href="route('admin.locations', ['tab' => 'regions'])" link="Kelola wilayah">
                Wilayah · buat dan ganti nama wilayah
            </x-nb.action-tile>

            <x-nb.action-tile tone="info" :value="Format::integer($overview->activeStores)" :href="route('admin.locations')" link="Kelola toko">
                Toko aktif · tambah, ubah dan nonaktifkan toko
            </x-nb.action-tile>
        @endcan

        @if (Route::has('control.index'))
            @can('use-control-page')
                <x-nb.action-tile tone="info" :value="$mode === App\Enums\MonitoringMode::Demo ? 'Demo' : 'Live'" :href="route('control.index')" link="Buka Kontrol demo">
                    Mode monitoring · jalankan tarikan, cek dan skenario simulator
                </x-nb.action-tile>
            @endcan
        @endif
    </div>
</div>
