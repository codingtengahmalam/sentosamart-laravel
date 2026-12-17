<?php

namespace App\Concerns;

use App\Models\Region;
use App\Models\Store;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * The back-office rules for Regions and Stores (ADR 0002): a Region name and a Store code are
 * unique, and a Store System address is an http or https URL.
 */
trait LocationValidationRules
{
    /**
     * Get the validation rules for a Region's name, unique except for the Region being renamed.
     *
     * @return array<string, array<int, ValidationRule|string|object>>
     */
    protected function regionRules(?Region $region = null): array
    {
        return [
            'name' => ['required', 'string', 'max:80', Rule::unique(Region::class, 'name')->ignore($region)],
        ];
    }

    /**
     * Get the messages shown when a Region's name is refused.
     *
     * @return array<string, string>
     */
    protected function regionMessages(): array
    {
        return [
            'name.required' => 'Isi nama wilayah.',
            'name.max' => 'Nama wilayah paling banyak :max karakter.',
            'name.unique' => 'Nama wilayah ini sudah ada.',
        ];
    }

    /**
     * Get the validation rules for a new Store: a unique code, its details and its Region.
     *
     * @return array<string, array<int, ValidationRule|string|object>>
     */
    protected function newStoreRules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^[A-Z0-9][A-Z0-9-]{1,19}$/', Rule::unique(Store::class, 'code')],
            ...$this->storeDetailRules(),
            'access_token' => ['required', 'string', 'max:2000'],
            'region_id' => ['required', 'integer', Rule::exists(Region::class, 'id')],
        ];
    }

    /**
     * Get the validation rules for the details an Admin can edit. A blank access token keeps
     * the saved one.
     *
     * @return array<string, array<int, ValidationRule|string|object>>
     */
    protected function storeUpdateRules(): array
    {
        return [
            ...$this->storeDetailRules(),
            'access_token' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Get the messages shown when a Store's details are refused.
     *
     * @return array<string, string>
     */
    protected function storeMessages(): array
    {
        return [
            'code.required' => 'Isi kode toko.',
            'code.regex' => 'Kode toko 2–20 huruf, angka atau tanda hubung.',
            'code.unique' => 'Kode toko ini sudah dipakai.',
            'name.required' => 'Isi nama toko.',
            'name.max' => 'Nama toko paling banyak :max karakter.',
            'address.required' => 'Isi alamat toko.',
            'address.max' => 'Alamat toko paling banyak :max karakter.',
            'store_system_url.required' => 'Isi alamat sistem toko.',
            'store_system_url.url' => 'Alamat sistem toko harus berupa URL http atau https.',
            'store_system_url.max' => 'Alamat sistem toko paling banyak :max karakter.',
            'access_token.required' => 'Isi token akses sistem toko.',
            'access_token.max' => 'Token akses paling banyak :max karakter.',
            'region_id.required' => 'Pilih wilayah.',
            'region_id.exists' => 'Wilayah tidak ditemukan.',
        ];
    }

    /**
     * @return array<string, array<int, ValidationRule|string|object>>
     */
    private function storeDetailRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'store_system_url' => ['required', 'string', 'max:255', 'url:http,https'],
        ];
    }
}
