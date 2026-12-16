<?php

namespace App\Monitoring\Actions;

use App\Enums\PullKind;
use App\Models\Product;
use App\Models\Pull;
use App\Models\Store;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\StoreSystem\SaleLineData;
use App\Monitoring\StoreSystem\StoreSystem;
use App\Monitoring\StoreSystem\StoreSystemException;
use App\Monitoring\StoreSystem\StoreSystemResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Pulls a Store's sale lines at a Reference Time. The first successful sales Pull brings in
 * `monitoring.pulls.sales_history_days` (90) Business Days of history before today; later
 * Pulls bring in what is new since the last successful one, re-reading the last hour so a
 * line the Store System recorded late is not missed. Lines are upserted by Store +
 * transaction number + line number, so pulling an overlapping window twice never counts a
 * sale twice.
 *
 * Each successful sales Pull of a Store that was already connected ends with its Sales Drop
 * check (CheckSalesDrop), in the Pull's transaction. A Pull that connects a Store doesn't
 * check: a Not Connected Store sends no Alerts, and its next Pull evaluates the day.
 */
class PullSales extends PullFromStoreSystem
{
    /** Later Pulls re-read this many seconds before the last successful one. */
    private const int OVERLAP_SECONDS = 3600;

    /** History is fetched a week at a time. */
    private const int CHUNK_DAYS = 7;

    /** Sale lines per upsert statement. */
    private const int UPSERT_BATCH = 1000;

    public function __construct(
        StoreSystemResolver $storeSystems,
        private readonly CheckSalesDrop $checkSalesDrop,
    ) {
        parent::__construct($storeSystems);
    }

    public function kind(): PullKind
    {
        return PullKind::Sales;
    }

    protected function pull(Store $store, StoreSystem $storeSystem, CarbonImmutable $referenceTime): int
    {
        $lastPull = $store->lastSuccessfulPullAt(PullKind::Sales);
        $since = $lastPull === null
            ? BusinessDay::start(BusinessDay::addDays(BusinessDay::of($referenceTime), -(int) config('monitoring.pulls.sales_history_days')))
            : $lastPull->subSeconds(self::OVERLAP_SECONDS);
        $productIds = Product::query()->pluck('id', 'code')->all();
        $recordCount = 0;

        for ($start = $since; $start->lessThan($referenceTime); $start = $start->addDays(self::CHUNK_DAYS)) {
            $until = $start->addDays(self::CHUNK_DAYS)->min($referenceTime);
            $lines = $storeSystem->salesLines($start, $referenceTime, $until);
            $this->save($store, $lines, $productIds);
            $recordCount += count($lines);
        }

        return $recordCount;
    }

    protected function afterSuccess(Store $store, Pull $pull, CarbonImmutable $referenceTime, bool $wasConnected): void
    {
        if ($wasConnected) {
            $this->checkSalesDrop->handle($store, $referenceTime);
        }
    }

    /**
     * Upserts sale lines by Store + transaction number + line number, in batches.
     *
     * @param  list<SaleLineData>  $lines
     * @param  array<string, int>  $productIds  Product ids by code.
     *
     * @throws StoreSystemException for a product code that isn't in the catalog.
     */
    private function save(Store $store, array $lines, array $productIds): void
    {
        $instants = [];
        $rows = [];

        foreach ($lines as $line) {
            $productId = $productIds[$line->productCode]
                ?? throw new StoreSystemException("Kode produk tidak dikenal: {$line->productCode}");
            $timestamp = $line->time->getTimestamp();
            $instants[$timestamp] ??= [$line->time->format('Y-m-d H:i:sP'), BusinessDay::ofTimestamp($timestamp)];

            $rows[] = [
                'store_id' => $store->id,
                'transaction_no' => $line->transactionNo,
                'line_no' => $line->lineNo,
                'sold_at' => $instants[$timestamp][0],
                'business_day' => $instants[$timestamp][1],
                'type' => $line->type->value,
                'product_id' => $productId,
                'quantity' => $line->quantity,
                'net_amount' => $line->netAmount,
                'member_card_no' => $line->memberCardNo,
            ];
        }

        foreach (array_chunk($rows, self::UPSERT_BATCH) as $batch) {
            DB::table('sale_lines')->upsert(
                $batch,
                uniqueBy: ['store_id', 'transaction_no', 'line_no'],
                update: ['sold_at', 'business_day', 'type', 'product_id', 'quantity', 'net_amount', 'member_card_no'],
            );
        }
    }
}
