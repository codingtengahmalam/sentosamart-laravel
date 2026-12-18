@php
    use App\Enums\StoreStatus;
    use App\Support\Format;

    $statusTone = fn (StoreStatus $status): string => match ($status) {
        StoreStatus::NotConnected => 'warning',
        StoreStatus::Connected => 'positive',
        StoreStatus::Deactivated => 'neutral',
    };
    $pulledAt = fn ($at): string => $at === null ? 'belum pernah' : Format::date($at).', '.Format::time($at);
    $regions = $this->regions;
    $stores = $this->stores;
    $editingStore = $this->editingStore;
    $regionLocked = $editingStore !== null && ! $editingStore->canChangeRegion();
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Toko dan wilayah" meta="Wilayah, toko dan koneksi ke sistem toko">
        <x-slot:actions>
            @if ($tab === 'regions')
                <x-nb.button wire:click="openRegionForm" data-test="create-region-button">
                    <x-nb.icon name="plus" :size="16" />
                    Tambah wilayah
                </x-nb.button>
            @else
                <x-nb.button wire:click="openStoreForm" data-test="add-store-button">
                    <x-nb.icon name="plus" :size="16" />
                    Tambah toko
                </x-nb.button>
            @endif
        </x-slot:actions>
    </x-nb.page-header>

    <x-nb.tabs wire:model.live="tab" :value="$tab" aria-label="Toko dan wilayah">
        <x-nb.tabs.tab name="stores" id="tab-stores" aria-controls="panel-locations">Toko ({{ Format::integer($stores->count()) }})</x-nb.tabs.tab>
        <x-nb.tabs.tab name="regions" id="tab-regions" aria-controls="panel-locations">Wilayah ({{ Format::integer($regions->count()) }})</x-nb.tabs.tab>
    </x-nb.tabs>

    <div id="panel-locations" role="tabpanel" aria-labelledby="tab-{{ $tab }}">
        @if ($tab === 'regions')
            @if ($regions->isEmpty())
                <x-nb.card>
                    <x-nb.empty-state icon="building-store" title="Belum ada wilayah" description="Buat wilayah dulu, lalu tambahkan toko ke dalamnya." />
                </x-nb.card>
            @else
                <flux:table caption="Daftar wilayah">
                    <flux:table.columns>
                        <flux:table.column>Wilayah</flux:table.column>
                        <flux:table.column align="end">Toko</flux:table.column>
                        <flux:table.column><span class="sr-only">Aksi</span></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->regionPage as $region)
                            <flux:table.row wire:key="region-{{ $region->id }}">
                                <flux:table.cell header>{{ $region->name }}</flux:table.cell>
                                <flux:table.cell align="end">{{ Format::integer($region->stores_count) }}</flux:table.cell>
                                <flux:table.cell align="end">
                                    <flux:button variant="ghost" size="sm" icon="pencil-square" inset="top bottom" wire:click="openRegionForm({{ $region->id }})" tooltip="Ganti nama" aria-label="Ganti nama {{ $region->name }}" />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>

                <x-nb.pagination :paginator="$this->regionPage" label="Halaman daftar wilayah" noun="wilayah" />
            @endif
        @else
            @if ($stores->isEmpty())
                <x-nb.card>
                    <x-nb.empty-state icon="building-store" title="Belum ada toko" description="Tambahkan toko dengan alamat sistem toko dan token aksesnya." />
                </x-nb.card>
            @else
                <flux:table caption="Daftar toko" min-width="960">
                    <flux:table.columns>
                        <flux:table.column>Kode</flux:table.column>
                        <flux:table.column>Toko</flux:table.column>
                        <flux:table.column>Wilayah</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column>Tarikan terakhir</flux:table.column>
                        <flux:table.column><span class="sr-only">Aksi</span></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->storePage as $store)
                            <flux:table.row wire:key="store-{{ $store->id }}">
                                <flux:table.cell class="font-medium whitespace-nowrap">{{ $store->code }}</flux:table.cell>
                                <flux:table.cell header>
                                    <span class="block">{{ $store->name }}</span>
                                    <x-nb.meta class="font-normal">{{ $store->address }}</x-nb.meta>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <span class="inline-flex items-center gap-1.5">
                                        {{ $store->region->name }}
                                        @if (! $store->canChangeRegion())
                                            <x-nb.icon name="lock" :size="14" class="text-content-tertiary" aria-label="Wilayah terkunci" />
                                        @endif
                                    </span>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <x-nb.badge :tone="$statusTone($store->status)">{{ $store->status->label() }}</x-nb.badge>
                                    @if ($store->deactivated_at)
                                        <x-nb.meta class="mt-1">sejak {{ Format::date($store->deactivated_at) }}</x-nb.meta>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap">
                                    <x-nb.meta>Penjualan: {{ $pulledAt($store->last_sales_pull_at) }}</x-nb.meta>
                                    <x-nb.meta>Stok: {{ $pulledAt($store->last_stock_pull_at) }}</x-nb.meta>
                                    <x-nb.meta>Member: {{ $pulledAt($store->last_members_pull_at) }}</x-nb.meta>
                                </flux:table.cell>
                                <flux:table.cell align="end">
                                    <div class="inline-flex gap-1">
                                        <flux:button variant="ghost" size="sm" icon="pencil-square" inset="top bottom" wire:click="openStoreForm({{ $store->id }})" tooltip="Ubah" aria-label="Ubah {{ $store->name }}" />
                                        @if ($store->status !== StoreStatus::Deactivated)
                                            <flux:button variant="ghost" size="sm" color="red" icon="no-symbol" inset="top bottom" wire:click="confirmDeactivation({{ $store->id }})" tooltip="Nonaktifkan" aria-label="Nonaktifkan {{ $store->name }}" />
                                        @endif
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>

                    <x-slot:footer>
                        Toko baru belum terhubung sampai tarikan pertama berhasil. Setelah itu wilayahnya terkunci.
                    </x-slot:footer>
                </flux:table>

                <x-nb.pagination :paginator="$this->storePage" label="Halaman daftar toko" noun="toko" />
            @endif
        @endif
    </div>

    <x-nb.modal name="region-form" :title="$editingRegionId === null ? 'Tambah wilayah' : 'Ganti nama wilayah'">
        <form id="region-form" wire:submit="saveRegion" class="flex flex-col gap-4">
            <x-nb.field label="Nama wilayah" for="region-name" name="regionForm.name" required>
                <x-nb.input id="region-name" wire:model="regionForm.name" autocomplete="off" />
            </x-nb.field>
        </form>

        <x-slot:footer>
            <flux:modal.close>
                <x-nb.button variant="secondary">Batal</x-nb.button>
            </flux:modal.close>
            <x-nb.button type="submit" form="region-form" pending="saveRegion">Simpan</x-nb.button>
        </x-slot:footer>
    </x-nb.modal>

    <x-nb.modal
        name="store-form"
        :title="$editingStoreId === null ? 'Tambah toko' : 'Ubah '.($editingStore?->name ?? 'toko')"
        :description="$editingStoreId === null ? 'Toko baru belum terhubung sampai tarikan pertama dari sistem tokonya berhasil.' : null"
    >
        <form id="store-form" wire:submit="saveStore" class="flex flex-col gap-4">
            <x-nb.field label="Kode toko" for="store-code" name="storeForm.code" :required="$editingStoreId === null" :help="$editingStoreId === null ? 'Contoh: JTM-04. Tidak bisa diubah setelah disimpan.' : 'Kode toko tidak bisa diubah.'">
                <x-nb.input id="store-code" wire:model="storeForm.code" autocomplete="off" :disabled="$editingStoreId !== null" />
            </x-nb.field>

            <x-nb.field label="Nama toko" for="store-name" name="storeForm.name" required>
                <x-nb.input id="store-name" wire:model="storeForm.name" autocomplete="off" />
            </x-nb.field>

            <x-nb.field label="Alamat" for="store-address" name="storeForm.address" required>
                <x-nb.input id="store-address" wire:model="storeForm.address" autocomplete="off" />
            </x-nb.field>

            <x-nb.field label="Alamat sistem toko" for="store-system-url" name="storeForm.store_system_url" required>
                <x-nb.input id="store-system-url" type="url" wire:model="storeForm.store_system_url" autocomplete="off" placeholder="https://" />
            </x-nb.field>

            <x-nb.field
                label="Token akses"
                for="store-access-token"
                name="storeForm.access_token"
                :required="$editingStoreId === null"
                :help="$editingStoreId === null ? 'Disimpan terenkripsi dan tidak pernah ditampilkan lagi.' : 'Kosongkan untuk mempertahankan token.'"
            >
                <x-nb.input id="store-access-token" type="password" wire:model="storeForm.access_token" autocomplete="new-password" viewable />
            </x-nb.field>

            <x-nb.field
                label="Wilayah"
                for="store-region"
                name="storeForm.region_id"
                required
                :help="$regionLocked
                    ? ($editingStore->status === StoreStatus::Deactivated
                        ? 'Wilayah toko nonaktif tidak bisa diubah.'
                        : 'Wilayah terkunci karena toko sudah terhubung, agar penjualan yang tercatat tidak pindah wilayah.')
                    : ($editingStoreId === null ? null : 'Wilayah hanya bisa diubah selama toko belum terhubung.')"
            >
                <x-nb.select id="store-region" wire:model="storeForm.region_id" :disabled="$regionLocked">
                    <option value="">Pilih wilayah</option>
                    @foreach ($regions as $region)
                        <option value="{{ $region->id }}" wire:key="store-region-{{ $region->id }}">{{ $region->name }}</option>
                    @endforeach
                </x-nb.select>
            </x-nb.field>
        </form>

        <x-slot:footer>
            <flux:modal.close>
                <x-nb.button variant="secondary">Batal</x-nb.button>
            </flux:modal.close>
            <x-nb.button type="submit" form="store-form" pending="saveStore">Simpan</x-nb.button>
        </x-slot:footer>
    </x-nb.modal>

    <x-nb.modal
        name="confirm-deactivate-store"
        :title="'Nonaktifkan '.($this->deactivatingStore?->name ?? 'toko').'?'"
        description="Toko tidak ditarik lagi, tidak mengirim alert, tidak dihitung dalam persentase toko terhubung dan hilang dari dasbor. Riwayatnya tetap ada di laporan. Toko nonaktif tidak bisa diaktifkan kembali."
    >
        <x-slot:footer>
            <flux:modal.close>
                <x-nb.button variant="secondary">Batal</x-nb.button>
            </flux:modal.close>
            <x-nb.button variant="danger" wire:click="deactivateStore" pending="deactivateStore">Nonaktifkan toko</x-nb.button>
        </x-slot:footer>
    </x-nb.modal>
</div>
