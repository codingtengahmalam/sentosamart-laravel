{{-- The Region and Store selects of a page using FiltersByLocation (`region`, `store`, filterStores()). `id` prefixes the select ids. --}}
@props([
    'regions',
    'stores',
    'regionId' => null,
    'storeId' => null,
    'id' => 'location',
])

<label for="{{ $id }}-region" class="flex items-center gap-2 text-body-sm text-content-secondary">
    Wilayah
    <x-nb.select :id="$id.'-region'" wire:model.live="region" class="w-auto min-w-44">
        <option value="">Semua wilayah</option>
        @foreach ($regions as $region)
            <option value="{{ $region->id }}" @selected($regionId === $region->id)>{{ $region->name }}</option>
        @endforeach
    </x-nb.select>
</label>
<label for="{{ $id }}-store" class="flex items-center gap-2 text-body-sm text-content-secondary">
    Toko
    <x-nb.select :id="$id.'-store'" wire:model.live="store" class="w-auto min-w-44">
        <option value="">Semua toko</option>
        @foreach ($stores as $store)
            <option value="{{ $store->id }}" @selected($storeId === $store->id)>{{ $store->name }}</option>
        @endforeach
    </x-nb.select>
</label>
