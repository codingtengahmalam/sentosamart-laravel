<?php

namespace App\Livewire\Monitoring\Summary;

use App\Services\Reads\SalesByProduct;
use App\Services\Reads\SalesPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;

/**
 * Ringkasan's "Produk terlaris" tab: today's best-selling products at the location (SalesByProduct).
 */
class ProductsTab extends SummaryTab
{
    /** Products in the tab. */
    public const int BEST_SELLERS = 5;

    public function render(): View
    {
        try {
            $products = app(SalesByProduct::class)->handle(SalesPeriod::today(CarbonImmutable::now()), $this->regionId, $this->storeId, limit: self::BEST_SELLERS);
        } catch (QueryException $exception) {
            report($exception);
            $products = null;
        }

        return view('livewire.monitoring.summary.products-tab', [
            'products' => $products,
        ]);
    }
}
