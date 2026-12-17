<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Region;
use App\Models\Store;
use App\Services\Demo\DemoCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the demo's 3 Regions, 9 Not Connected Stores and 200 catalog products. Every Store
 * points at this app's simulated Store System (`monitoring.simulator`). Safe to run more than
 * once: existing Regions and Stores are left as they are (a connected Store stays connected),
 * and the catalog is brought back to its fixed contents.
 */
class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $simulatorBaseUrl = (string) config('monitoring.simulator.base_url');
        $simulatorAccessToken = (string) config('monitoring.simulator.access_token');

        DB::transaction(function () use ($simulatorBaseUrl, $simulatorAccessToken): void {
            foreach (DemoCatalog::locations() as $regionName => $stores) {
                $region = Region::query()->firstOrCreate(['name' => $regionName]);

                foreach ($stores as $store) {
                    Store::query()->firstOrCreate(['code' => $store['code']], [
                        'name' => $store['name'],
                        'address' => $store['address'],
                        'region_id' => $region->id,
                        'store_system_url' => $this->simulatedStoreSystemUrl($simulatorBaseUrl, $store['code']),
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
     * The address of a Store's simulated Store System in this app.
     */
    private function simulatedStoreSystemUrl(string $simulatorBaseUrl, string $storeCode): string
    {
        return rtrim($simulatorBaseUrl, '/').'/api/sim/stores/'.rawurlencode($storeCode);
    }
}
