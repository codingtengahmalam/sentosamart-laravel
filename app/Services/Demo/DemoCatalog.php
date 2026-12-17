<?php

namespace App\Services\Demo;

use App\Enums\ProductCategory;

/**
 * The demo catalog: 9 Stores in 3 Regions, and 200 products drawn round-robin from the
 * categories, so every category is represented. Deterministic: codes, names and prices never
 * change between runs. Ported from sentosamart-next (lib/monitoring/seed-catalog.ts).
 */
class DemoCatalog
{
    public const int SIZE = 200;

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
     * Base items per category. Each item × size is one product.
     *
     * @var array<string, list<array{0: string, 1: list<string>}>>
     */
    private const array ITEMS = [
        'Sembako' => [
            ['Beras Pandan Wangi', ['2 kg', '5 kg', '10 kg']],
            ['Minyak Goreng Sawit', ['1 L', '2 L']],
            ['Gula Pasir', ['500 g', '1 kg']],
            ['Tepung Terigu', ['500 g', '1 kg']],
            ['Telur Ayam', ['10 butir', '1 kg']],
            ['Garam Beryodium', ['250 g', '500 g']],
            ['Kecap Manis', ['135 ml', '275 ml', '520 ml']],
            ['Mi Instan Goreng', ['1 bungkus', '5 bungkus']],
            ['Mi Instan Kuah Soto', ['1 bungkus', '5 bungkus']],
            ['Sarden Saus Tomat', ['155 g', '425 g']],
            ['Saus Sambal', ['140 ml', '340 ml']],
            ['Kopi Bubuk', ['165 g', '380 g']],
            ['Bihun Jagung', ['175 g', '350 g']],
            ['Santan Instan', ['65 ml', '200 ml']],
            ['Kacang Hijau', ['250 g', '500 g']],
        ],
        'Minuman' => [
            ['Air Mineral', ['330 ml', '600 ml', '1,5 L']],
            ['Teh Botol Melati', ['350 ml', '450 ml']],
            ['Minuman Isotonik', ['500 ml', '900 ml']],
            ['Jus Jeruk', ['250 ml', '1 L']],
            ['Kopi Susu Siap Minum', ['200 ml', '240 ml']],
            ['Minuman Soda Cola', ['330 ml', '1,5 L']],
            ['Teh Celup', ['25 kantong', '50 kantong']],
            ['Sirup Cocopandan', ['460 ml', '620 ml']],
            ['Minuman Cokelat', ['190 ml', '1 L']],
            ['Air Kelapa', ['330 ml', '1 L']],
            ['Minuman Jahe Instan', ['5 sachet', '10 sachet']],
            ['Kopi Instan 3in1', ['10 sachet', '20 sachet']],
            ['Teh Hijau Botol', ['350 ml', '500 ml']],
            ['Minuman Lidah Buaya', ['320 ml', '1 L']],
            ['Susu Jahe Instan', ['5 sachet', '10 sachet']],
        ],
        'Makanan ringan' => [
            ['Keripik Kentang Original', ['68 g', '120 g']],
            ['Keripik Singkong Balado', ['60 g', '150 g']],
            ['Biskuit Kelapa', ['120 g', '300 g']],
            ['Wafer Cokelat', ['50 g', '140 g']],
            ['Kacang Atom', ['100 g', '250 g']],
            ['Cokelat Batang', ['35 g', '100 g']],
            ['Permen Mint', ['1 bungkus', '1 toples']],
            ['Roti Tawar', ['200 g', '400 g']],
            ['Kerupuk Udang', ['200 g', '500 g']],
            ['Kue Bolu Gulung', ['1 pcs', '3 pcs']],
            ['Popcorn Karamel', ['60 g', '120 g']],
            ['Stik Keju', ['75 g', '150 g']],
            ['Biskuit Krim Vanila', ['130 g', '260 g']],
            ['Kacang Mete Panggang', ['100 g', '200 g']],
            ['Keripik Pisang', ['80 g', '180 g']],
        ],
        'Susu dan olahan' => [
            ['Susu UHT Full Cream', ['200 ml', '1 L']],
            ['Susu UHT Cokelat', ['200 ml', '1 L']],
            ['Susu Kental Manis', ['370 g', '545 g']],
            ['Susu Bubuk Dewasa', ['400 g', '800 g']],
            ['Yoghurt Stroberi', ['100 g', '500 g']],
            ['Keju Cheddar', ['165 g', '330 g']],
            ['Mentega', ['200 g', '500 g']],
            ['Susu Kedelai', ['250 ml', '1 L']],
            ['Es Krim Vanila', ['100 ml', '700 ml']],
            ['Susu Pasteurisasi', ['250 ml', '950 ml']],
            ['Krim Kental', ['200 ml', '1 L']],
            ['Susu Formula Anak', ['400 g', '800 g']],
            ['Keju Slice', ['10 lembar', '24 lembar']],
            ['Yoghurt Minum Leci', ['70 ml', '200 ml']],
        ],
        'Kebutuhan rumah' => [
            ['Deterjen Bubuk', ['800 g', '1,8 kg']],
            ['Deterjen Cair', ['750 ml', '1,6 L']],
            ['Sabun Cuci Piring', ['400 ml', '780 ml']],
            ['Pewangi Pakaian', ['800 ml', '1,6 L']],
            ['Pembersih Lantai', ['800 ml', '1,6 L']],
            ['Tisu Wajah', ['150 lembar', '250 lembar']],
            ['Tisu Gulung', ['4 rol', '10 rol']],
            ['Kantong Sampah', ['10 lembar', '30 lembar']],
            ['Obat Nyamuk Bakar', ['5 lingkar', '10 lingkar']],
            ['Pembersih Kaca', ['440 ml', '1 L']],
            ['Spons Cuci', ['1 pcs', '3 pcs']],
            ['Pemutih Pakaian', ['500 ml', '1 L']],
            ['Pengharum Ruangan', ['225 ml', '400 ml']],
            ['Kamper Lemari', ['100 g', '200 g']],
        ],
        'Perawatan diri' => [
            ['Sabun Mandi Batang', ['85 g', '4 x 85 g']],
            ['Sabun Mandi Cair', ['250 ml', '450 ml']],
            ['Sampo Antiketombe', ['170 ml', '340 ml']],
            ['Pasta Gigi', ['75 g', '190 g']],
            ['Sikat Gigi', ['1 pcs', '3 pcs']],
            ['Deodoran Roll On', ['25 ml', '50 ml']],
            ['Losion Tubuh', ['100 ml', '200 ml']],
            ['Sabun Cuci Muka', ['50 g', '100 g']],
            ['Minyak Kayu Putih', ['30 ml', '60 ml', '120 ml']],
            ['Popok Bayi', ['M 20', 'L 30']],
            ['Pembalut Wanita', ['8 pcs', '16 pcs']],
            ['Bedak Bayi', ['100 g', '200 g']],
            ['Kondisioner Rambut', ['170 ml', '320 ml']],
            ['Cotton Bud', ['100 pcs', '200 pcs']],
        ],
        'Lainnya' => [
            ['Baterai AA', ['2 pcs', '4 pcs']],
            ['Korek Api Gas', ['1 pcs', '3 pcs']],
            ['Lilin Putih', ['5 pcs', '10 pcs']],
            ['Plester Luka', ['10 pcs', '50 pcs']],
            ['Masker Medis', ['5 pcs', '50 pcs']],
            ['Pulpen Hitam', ['1 pcs', '3 pcs']],
            ['Buku Tulis', ['38 lembar', '58 lembar']],
            ['Makanan Kucing Kering', ['500 g', '1,2 kg']],
            ['Lampu LED', ['9 W', '13 W']],
            ['Payung Lipat', ['1 pcs']],
            ['Sandal Jepit', ['ukuran 40', 'ukuran 42']],
            ['Tali Rafia', ['1 gulung', '3 gulung']],
            ['Pasir Kucing', ['5 L', '10 L']],
        ],
    ];

    /**
     * The demo Stores, grouped by Region name.
     *
     * @return array<string, list<array{code: string, name: string, address: string}>>
     */
    public static function locations(): array
    {
        return self::LOCATIONS;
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
     * The 200 catalog products, ordered by code (SM00001 … SM00200).
     *
     * @return list<array{code: string, name: string, category: ProductCategory, unit_price: int}>
     */
    public static function products(): array
    {
        $productsPerCategory = [];

        foreach (self::ITEMS as $category => $items) {
            $products = [];

            foreach ($items as [$name, $sizes]) {
                foreach ($sizes as $size) {
                    $products[] = ['name' => "{$name} {$size}", 'category' => ProductCategory::from($category)];
                }
            }

            $productsPerCategory[] = $products;
        }

        $ordered = [];

        for ($round = 0; count($ordered) < self::SIZE; $round++) {
            $countBefore = count($ordered);

            foreach ($productsPerCategory as $products) {
                if (isset($products[$round]) && count($ordered) < self::SIZE) {
                    $ordered[] = $products[$round];
                }
            }

            if (count($ordered) === $countBefore) {
                throw new \LogicException('The demo catalog has fewer than '.self::SIZE.' products.');
            }
        }

        return array_map(function (array $product, int $index): array {
            $code = sprintf('SM%05d', $index + 1);

            return [
                'code' => $code,
                'name' => $product['name'],
                'category' => $product['category'],
                'unit_price' => self::unitPrice($code),
            ];
        }, $ordered, array_keys($ordered));
    }

    /**
     * A product's shelf price in Rupiah, the same at every Store: 2.500 to 95.000, rounded to 500.
     * Skewed towards cheaper products, and derived from the code so it never changes.
     */
    private static function unitPrice(string $code): int
    {
        $fraction = crc32("price|{$code}") / 4294967296;

        return (int) round((2_500 + $fraction ** 2 * 92_500) / 500) * 500;
    }
}
