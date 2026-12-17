<?php

namespace App\Monitoring\Actions;

use App\Models\Product;
use App\Models\Region;
use App\Models\Store;
use App\Monitoring\Demo\DemoCatalog;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the demo's 3 Regions, 9 Not Connected Stores and 200 catalog products. Every Store
 * points at this app's simulated Store System. Safe to run more than once: existing Regions
 * and Stores are left as they are (a connected Store stays connected), and the catalog is
 * brought back to its fixed contents.
 */
class SeedDemoData
{
    /**
     * @var array<string, list<array{code: string, name: string, address: string}>>
     */
    private const array LOCATIONS = [
        'Jabodetabek' => [
            ['code' => 'JKT-01', 'name' => 'Sentosa Mart Kemang', 'address' => 'Jl. Kemang Raya No. 18, Jakarta Selatan'],
            ['code' => 'JKT-02', 'name' => 'Sentosa Mart Kelapa Gading', 'address' => 'Jl. Boulevard Raya Blok M No. 7, Jakarta Utara'],
            ['code' => 'JKT-03', 'name' => 'Sentosa Mart BSD', 'address' => 'Jl. Pahlawan Seribu No. 21, Tangerang Selatan'],
        ],
        'Jawa Barat' => [
            ['code' => 'JBR-01', 'name' => 'Sentosa Mart Dago', 'address' => 'Jl. Ir. H. Juanda No. 112, Bandung'],
            ['code' => 'JBR-02', 'name' => 'Sentosa Mart Cimahi', 'address' => 'Jl. Amir Machmud No. 45, Cimahi'],
            ['code' => 'JBR-03', 'name' => 'Sentosa Mart Bogor', 'address' => 'Jl. Pajajaran No. 88, Bogor'],
        ],
        'Jawa Timur' => [
            ['code' => 'JTM-01', 'name' => 'Sentosa Mart Darmo', 'address' => 'Jl. Raya Darmo No. 63, Surabaya'],
            ['code' => 'JTM-02', 'name' => 'Sentosa Mart Sidoarjo', 'address' => 'Jl. Pahlawan No. 9, Sidoarjo'],
            ['code' => 'JTM-03', 'name' => 'Sentosa Mart Malang', 'address' => 'Jl. Ijen No. 27, Malang'],
        ],
    ];

    /**
     * @param  string  $simulatorBaseUrl  Where this app reaches its own simulator.
     * @param  string  $simulatorAccessToken  The token every simulated Store System accepts.
     */
    public function handle(string $simulatorBaseUrl, string $simulatorAccessToken): void
    {
        DB::transaction(function () use ($simulatorBaseUrl, $simulatorAccessToken): void {
            foreach (self::LOCATIONS as $regionName => $stores) {
                $region = Region::query()->firstOrCreate(['name' => $regionName]);

                foreach ($stores as $store) {
                    Store::query()->firstOrCreate(['code' => $store['code']], [
                        'name' => $store['name'],
                        'address' => $store['address'],
                        'region_id' => $region->id,
                        'store_system_url' => self::simulatedStoreSystemUrl($simulatorBaseUrl, $store['code']),
                        'access_token' => $simulatorAccessToken,
                    ]);
                }
            }

            $now = now();

            Product::query()->upsert(
                array_map(fn (array $product): array => [
                    ...$product,
                    'category' => $product['category']->value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], DemoCatalog::products()),
                uniqueBy: ['code'],
                update: ['name', 'category', 'unit_price', 'updated_at'],
            );
        });
    }

    /**
     * The codes of the demo Stores, in code order. The simulator knows them as the "other
     * Stores" where a Member sometimes shops.
     *
     * @return list<string>
     */
    public static function storeCodes(): array
    {
        $codes = array_merge(...array_map(
            fn (array $stores): array => array_column($stores, 'code'),
            array_values(self::LOCATIONS),
        ));
        sort($codes, SORT_STRING);

        return $codes;
    }

    /**
     * The address of a Store's simulated Store System in this app.
     */
    public static function simulatedStoreSystemUrl(string $simulatorBaseUrl, string $storeCode): string
    {
        return rtrim($simulatorBaseUrl, '/').'/api/sim/stores/'.rawurlencode($storeCode);
    }
}
