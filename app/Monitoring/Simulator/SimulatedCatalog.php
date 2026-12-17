<?php

namespace App\Monitoring\Simulator;

use App\Enums\ProductCategory;
use App\Models\Product;

/**
 * The catalog as the simulated Store Systems see it: every product's code, shelf price and
 * category, read once from the products table (filled by the seeder).
 */
class SimulatedCatalog
{
    /**
     * @var array<string, array{price: int, category: ProductCategory}>|null
     */
    private ?array $products = null;

    /**
     * Every product code, in code order.
     *
     * @return list<string>
     */
    public function codes(): array
    {
        return array_keys($this->products());
    }

    /**
     * A product's shelf price in whole Rupiah.
     */
    public function price(string $productCode): int
    {
        return $this->products()[$productCode]['price'];
    }

    public function category(string $productCode): ProductCategory
    {
        return $this->products()[$productCode]['category'];
    }

    /**
     * @return array<string, array{price: int, category: ProductCategory}>
     */
    private function products(): array
    {
        return $this->products ??= Product::query()
            ->orderBy('code')
            ->get(['code', 'unit_price', 'category'])
            ->mapWithKeys(fn (Product $product): array => [
                $product->code => ['price' => $product->unit_price, 'category' => $product->category],
            ])
            ->all();
    }
}
