<?php

namespace App\Monitoring\Actions;

use App\Enums\PullKind;
use App\Models\CarriedProduct;
use App\Models\Product;
use App\Models\Pull;
use App\Models\StockBatch;
use App\Models\StockObservation;
use App\Models\Stockout;
use App\Models\Store;
use App\Monitoring\StoreSystem\StoreSystem;
use App\Monitoring\StoreSystem\StoreSystemException;
use App\Monitoring\StoreSystem\StoreSystemResolver;
use Carbon\CarbonImmutable;

/**
 * Pulls a Store's current stock per Batch at a Reference Time. Every successful stock Pull, in
 * one transaction with its Pull record:
 * - replaces the Store's Batches with what the Store System reported (those with stock);
 * - records the total quantity per product it saw: every product reported, plus every
 *   Carried Product left out, at zero;
 * - makes every product seen above zero a Carried Product of the Store;
 * - closes the open Stockout of every product seen above zero again;
 * - opens a Stockout for every Carried Product first seen at zero, and raises its Stockout
 *   Alert, unless the Store was Not Connected. A product never carried is not Out of Stock.
 *
 * A stock Pull at a Reference Time before the Store's last successful one is skipped, so
 * Stockouts stay in time order. Ported from sentosamart-next (lib/monitoring/pulls.ts).
 */
class PullStock extends PullFromStoreSystem
{
    /** Rows per insert statement. */
    private const int INSERT_BATCH = 1000;

    /**
     * The Batches the current Pull received, by product id and Batch number, kept between
     * pull() and afterSuccess() of one handle() call.
     *
     * @var array<string, array{product_id: int, batch_no: string, quantity: int, expiry_date: string}>
     */
    private array $received = [];

    public function __construct(
        StoreSystemResolver $storeSystems,
        private readonly RaiseStockoutAlert $raiseStockoutAlert,
    ) {
        parent::__construct($storeSystems);
    }

    public function kind(): PullKind
    {
        return PullKind::Stock;
    }

    protected function skipReason(Store $store, CarbonImmutable $referenceTime): ?string
    {
        $lastPull = $store->lastSuccessfulPullAt(PullKind::Stock);

        return parent::skipReason($store, $referenceTime)
            ?? ($lastPull !== null && $referenceTime->lessThan($lastPull)
                ? 'Waktu acuan lebih awal dari tarikan stok terakhir toko ini'
                : null);
    }

    protected function pull(Store $store, StoreSystem $storeSystem, CarbonImmutable $referenceTime): int
    {
        $this->received = [];
        $batches = $storeSystem->stock($referenceTime);
        $productIds = Product::query()->pluck('id', 'code')->all();
        $received = [];

        foreach ($batches as $batch) {
            $productId = $productIds[$batch->productCode]
                ?? throw new StoreSystemException("Kode produk tidak dikenal: {$batch->productCode}");
            $key = "{$productId}|{$batch->batchNo}";

            // The same Batch reported twice counts once, with both quantities.
            if (isset($received[$key])) {
                $received[$key]['quantity'] += $batch->quantity;
            } else {
                $received[$key] = [
                    'product_id' => $productId,
                    'batch_no' => $batch->batchNo,
                    'quantity' => $batch->quantity,
                    'expiry_date' => $batch->expiryDate,
                ];
            }
        }

        $this->received = $received;

        return count($batches);
    }

    protected function afterSuccess(Store $store, Pull $pull, CarbonImmutable $referenceTime, bool $wasConnected): void
    {
        $received = $this->received;
        $this->received = [];

        $this->replaceBatches($store, $received);

        $totals = [];
        foreach ($received as $batch) {
            $totals[$batch['product_id']] = ($totals[$batch['product_id']] ?? 0) + $batch['quantity'];
        }

        $carried = $store->carriedProducts()->pluck('product_id')->map(fn (mixed $id): int => (int) $id)->all();
        $this->recordObservations($store, $pull, $referenceTime, $totals, $carried);
        $this->recordCarriedProducts($store, $referenceTime, $totals, $carried);

        $open = $store->stockouts()->open()->pluck('product_id')->map(fn (mixed $id): int => (int) $id)->all();
        $restocked = array_values(array_filter($open, fn (int $productId): bool => ($totals[$productId] ?? 0) > 0));

        if ($restocked !== []) {
            $store->stockouts()->open()->whereIn('product_id', $restocked)->update(['ended_at' => $referenceTime]);
        }

        $emptied = array_diff(
            array_filter($carried, fn (int $productId): bool => ($totals[$productId] ?? 0) === 0),
            $open,
        );
        sort($emptied);

        foreach ($emptied as $productId) {
            $stockout = Stockout::query()->create([
                'store_id' => $store->id,
                'product_id' => $productId,
                'started_at' => $referenceTime,
            ]);

            // A Not Connected Store sends no Alerts; this Pull may be what connects it.
            if ($wasConnected) {
                $this->raiseStockoutAlert->handle($stockout);
            }
        }
    }

    /**
     * @param  array<string, array{product_id: int, batch_no: string, quantity: int, expiry_date: string}>  $received
     */
    private function replaceBatches(Store $store, array $received): void
    {
        $store->stockBatches()->delete();

        $rows = array_map(
            fn (array $batch): array => ['store_id' => $store->id, ...$batch],
            array_values(array_filter($received, fn (array $batch): bool => $batch['quantity'] > 0)),
        );

        foreach (array_chunk($rows, self::INSERT_BATCH) as $chunk) {
            StockBatch::query()->insert($chunk);
        }
    }

    /**
     * @param  array<int, int>  $totals  Total quantity by product id, of the products reported.
     * @param  list<int>  $carried  The Store's Carried Products before this Pull.
     */
    private function recordObservations(Store $store, Pull $pull, CarbonImmutable $referenceTime, array $totals, array $carried): void
    {
        $observedAt = $referenceTime->format('Y-m-d H:i:sP');
        $productIds = array_unique([...array_keys($totals), ...$carried]);
        sort($productIds);

        $rows = array_map(fn (int $productId): array => [
            'pull_id' => $pull->id,
            'store_id' => $store->id,
            'product_id' => $productId,
            'observed_at' => $observedAt,
            'quantity' => $totals[$productId] ?? 0,
        ], $productIds);

        foreach (array_chunk($rows, self::INSERT_BATCH) as $chunk) {
            StockObservation::query()->insert($chunk);
        }
    }

    /**
     * @param  array<int, int>  $totals  Total quantity by product id, of the products reported.
     * @param  list<int>  $carried  The Store's Carried Products before this Pull.
     */
    private function recordCarriedProducts(Store $store, CarbonImmutable $referenceTime, array $totals, array $carried): void
    {
        $firstCarriedAt = $referenceTime->format('Y-m-d H:i:sP');
        $rows = [];

        foreach ($totals as $productId => $quantity) {
            if ($quantity > 0 && ! in_array($productId, $carried, true)) {
                $rows[] = ['store_id' => $store->id, 'product_id' => $productId, 'first_carried_at' => $firstCarriedAt];
            }
        }

        foreach (array_chunk($rows, self::INSERT_BATCH) as $chunk) {
            CarriedProduct::query()->insertOrIgnore($chunk);
        }
    }
}
