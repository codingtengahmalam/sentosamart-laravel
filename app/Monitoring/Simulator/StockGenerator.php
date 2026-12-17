<?php

namespace App\Monitoring\Simulator;

use App\Enums\ProductCategory;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\StoreSystem\StockBatchData;
use Carbon\CarbonImmutable;

/**
 * The simulated Store Systems' stock, derived from their own sales: every Carried Product is
 * restocked to a par level on its own delivery cycle (06:00 WIB), and what was sold since
 * comes off the oldest Batch first. Deterministic for a Store code and an instant, like the
 * sales. Ported from sentosamart-next (lib/simulator/stock.ts).
 *
 * @phpstan-type ProductStockProfile array{cycleDays: int, phase: int, shelfLifeDays: int, par: int}
 */
class StockGenerator
{
    private const int DELIVERY_HOUR = 6;

    /** Mean lines per transaction × mean quantity per line (see the sales generator). */
    private const float UNITS_PER_TRANSACTION = 3 * 1.3;

    /** Par covers a busy day's demand over a delivery cycle, with room to spare. */
    private const float PAR_COVER = 1.25 * 1.5;

    public function __construct(
        private readonly SalesGenerator $sales,
        private readonly SimulatedCatalog $catalog,
    ) {}

    /**
     * Stock per Batch of one Store at `$asOf`: at most two Batches per product (what was left
     * from the previous delivery, then the latest one). Expired Batches have been written off.
     * Products in `$outOfStock` have no stock.
     *
     * @param  list<string>  $outOfStock  Product codes forced Out of Stock.
     * @return list<StockBatchData>
     */
    public function stockAt(string $storeCode, CarbonImmutable $asOf, array $outOfStock = []): array
    {
        $asOfTimestamp = $asOf->getTimestamp();
        $today = BusinessDay::of($asOf);
        $products = [];

        foreach ($this->sales->profile($storeCode)['carriedProductCodes'] as $code) {
            $profile = $this->productProfile($storeCode, $code);
            $latest = self::lastDelivery($profile, $asOfTimestamp);
            $products[] = [
                'code' => $code,
                'profile' => $profile,
                'latest' => $latest,
                'previous' => BusinessDay::addDays($latest, -$profile['cycleDays']),
            ];
        }

        $earliest = array_reduce($products, fn (string $min, array $product): string => min($min, $product['previous']), $today);
        $sold = [];
        foreach (BusinessDay::between($earliest, $today) as $day) {
            foreach ($this->sales->salesOfDay($storeCode, $day) as $line) {
                $time = $line->time->getTimestamp();

                if ($time > $asOfTimestamp) {
                    break;
                }

                $sold[$line->productCode][] = [$time, $line->quantity];
            }
        }

        $soldBetween = function (string $code, int $from, int $to) use ($sold): int {
            $units = 0;

            foreach ($sold[$code] ?? [] as [$time, $quantity]) {
                if ($time > $from && $time <= $to) {
                    $units += $quantity;
                }
            }

            return max(0, $units);
        };

        $batches = [];
        foreach ($products as ['code' => $code, 'profile' => $profile, 'latest' => $latest, 'previous' => $previous]) {
            if (in_array($code, $outOfStock, true)) {
                continue;
            }

            // What is left from the previous delivery, unless it would expire before the next one: then it is written off now.
            $keepsLeftover = BusinessDay::addDays($previous, $profile['shelfLifeDays']) > BusinessDay::addDays($latest, $profile['cycleDays']);
            $left = $keepsLeftover
                ? max(0, $profile['par'] - $soldBetween($code, self::deliveryAt($previous), self::deliveryAt($latest)))
                : 0;
            $since = $soldBetween($code, self::deliveryAt($latest), $asOfTimestamp);
            $candidates = [
                [$previous, max(0, $left - $since)],
                [$latest, max(0, $profile['par'] - $left - max(0, $since - $left))],
            ];

            foreach ($candidates as [$day, $quantity]) {
                $expiryDate = BusinessDay::addDays($day, $profile['shelfLifeDays']);

                if ($quantity === 0 || $expiryDate < $today) {
                    continue;
                }

                $batches[] = new StockBatchData($code.'-'.str_replace('-', '', substr($day, 2)), $code, $quantity, $expiryDate);
            }
        }

        return $batches;
    }

    /**
     * @return ProductStockProfile
     */
    private function productProfile(string $storeCode, string $productCode): array
    {
        $random = Random::seeded("stock|{$storeCode}|{$productCode}");
        $store = $this->sales->profile($storeCode);
        $cycleDays = $random->int(2, 7);
        [$shortest, $longest] = self::shelfLife($this->catalog->category($productCode));
        $dailyUnits = $store['baseTransactions'] * $this->sales->scale() * self::UNITS_PER_TRANSACTION / count($store['carriedProductCodes']);

        return [
            'cycleDays' => $cycleDays,
            'phase' => $random->int(0, $cycleDays - 1),
            'shelfLifeDays' => $random->int($shortest, $longest),
            'par' => (int) ceil($dailyUnits * self::PAR_COVER * $cycleDays) + 6,
        ];
    }

    /**
     * Shelf life in days, by category: dairy is short, household goods last years.
     *
     * @return array{0: int, 1: int}
     */
    private static function shelfLife(ProductCategory $category): array
    {
        return match ($category) {
            ProductCategory::SusuDanOlahan => [7, 14],
            ProductCategory::MakananRingan => [21, 120],
            ProductCategory::Minuman => [60, 270],
            ProductCategory::Sembako => [45, 365],
            ProductCategory::KebutuhanRumah, ProductCategory::PerawatanDiri => [365, 730],
            ProductCategory::Lainnya => [90, 365],
        };
    }

    /**
     * The latest delivery day at or before `$asOf`.
     *
     * @param  ProductStockProfile  $profile
     */
    private static function lastDelivery(array $profile, int $asOf): string
    {
        $day = BusinessDay::ofTimestamp($asOf);

        if (self::deliveryAt($day) > $asOf) {
            $day = BusinessDay::addDays($day, -1);
        }

        while ((self::dayNumber($day) + $profile['phase']) % $profile['cycleDays'] !== 0) {
            $day = BusinessDay::addDays($day, -1);
        }

        return $day;
    }

    private static function deliveryAt(string $day): int
    {
        return BusinessDay::startTimestamp($day) + self::DELIVERY_HOUR * 3600;
    }

    /**
     * The day number sentosamart-next uses for delivery cycles: 00:00 WIB in whole days since the epoch.
     */
    private static function dayNumber(string $day): int
    {
        return (int) round(BusinessDay::startTimestamp($day) / 86_400);
    }
}
