@php
    use App\Enums\ReportCoverageKind;
    use App\Enums\StoreStatus;

    $coverages = [
        ReportCoverageKind::AllStores->value => 'Semua toko',
        ReportCoverageKind::Region->value => 'Satu wilayah',
        ReportCoverageKind::Store->value => 'Satu toko',
    ];
    $contents = [
        'Total penjualan dan perubahan dari periode sebelumnya',
        'Penjualan per wilayah, atau per toko',
        '10 produk terlaris dan 10 paling sepi',
        'Kejadian stockout dan produk hampir kedaluwarsa',
        'Jumlah member dan porsi penjualan member',
        'Toko yang datanya telat selama periode',
    ];
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Laporan" />

    <x-nb.card title="Buat laporan PDF" class="w-full max-w-xl">
        <form wire:submit="download" class="flex flex-col gap-4">
            <fieldset class="flex flex-col gap-2">
                <legend class="pb-2 text-body-sm font-semibold text-content-primary">Cakupan</legend>
                @foreach ($coverages as $value => $label)
                    <x-nb.radio-card name="coverage" wire:model.live="coverage" :value="$value" :label="$label" />
                @endforeach
                @error('coverage')
                    <p class="text-caption text-negative-fg" data-field-error>{{ $message }}</p>
                @enderror
            </fieldset>

            @if ($coverage === ReportCoverageKind::Region->value)
                <x-nb.field label="Wilayah" for="report-region" name="region">
                    <x-nb.select id="report-region" wire:model="region">
                        <option value="">Pilih wilayah</option>
                        @foreach ($this->regions as $region)
                            <option value="{{ $region->id }}">{{ $region->name }}</option>
                        @endforeach
                    </x-nb.select>
                </x-nb.field>
            @elseif ($coverage === ReportCoverageKind::Store->value)
                <x-nb.field label="Toko" for="report-store" name="store">
                    <x-nb.select id="report-store" wire:model="store">
                        <option value="">Pilih toko</option>
                        @foreach ($this->stores as $store)
                            <option value="{{ $store->id }}">{{ $store->name }}{{ $store->status === StoreStatus::Deactivated ? ' ('.StoreStatus::Deactivated->label().')' : '' }}</option>
                        @endforeach
                    </x-nb.select>
                </x-nb.field>
            @endif

            <div class="grid grid-cols-2 gap-2.5">
                <x-nb.field label="Dari" for="report-from" name="from">
                    <x-nb.input type="date" id="report-from" wire:model="from" :max="$today" />
                </x-nb.field>
                <x-nb.field label="Sampai" for="report-to" name="to">
                    <x-nb.input type="date" id="report-to" wire:model="to" :max="$today" />
                </x-nb.field>
            </div>
            <p class="-mt-2 text-caption text-content-tertiary">Paling panjang 3 bulan.</p>

            <div class="rounded-lg bg-surface-secondary px-3.5 py-3 text-body-sm text-content-secondary">
                <p class="pb-1 font-semibold text-content-primary">Isi laporan</p>
                <ol class="list-inside list-decimal">
                    @foreach ($contents as $content)
                        <li>{{ $content }}</li>
                    @endforeach
                </ol>
            </div>

            <x-nb.button type="submit" size="lg" wire:loading.attr="disabled" wire:target="download">
                <x-nb.icon name="file" :size="16" />
                Unduh PDF
            </x-nb.button>
            <p wire:loading.remove wire:target="download" class="-mt-2 text-caption text-content-tertiary">PDF dibuat saat diunduh, biasanya beberapa detik.</p>
            <p wire:loading wire:target="download" class="-mt-2 text-caption text-content-tertiary">Memeriksa pilihan…</p>
        </form>
    </x-nb.card>
</div>
