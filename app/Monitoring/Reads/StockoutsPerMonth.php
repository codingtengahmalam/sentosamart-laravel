<?php

namespace App\Monitoring\Reads;

use App\Models\Stockout;
use App\Models\Store;
use App\Monitoring\Rules\BusinessDay;
use Illuminate\Support\Collection;

/**
 * The number of Stockouts per Store and per Region per month, each counted in the WIB month it
 * starts (ADR 0004), however long it lasts. Covers every active Store, or those of one Region
 * or one Store; Stores and Regions without Stockouts count zero.
 */
class StockoutsPerMonth
{
    /**
     * @param  string  $fromMonth  First month (Y-m).
     * @param  string|null  $toMonth  Last month (Y-m); defaults to `$fromMonth`.
     */
    public function handle(string $fromMonth, ?string $toMonth = null, ?int $regionId = null, ?int $storeId = null): StockoutsPerMonthData
    {
        $months = self::months($fromMonth, $toMonth ?? $fromMonth);
        $stores = Store::query()
            ->active()
            ->when($regionId, fn ($query) => $query->where('region_id', $regionId))
            ->when($storeId, fn ($query) => $query->whereKey($storeId))
            ->with('region')
            ->orderBy('code')
            ->get();

        $monthOfStart = "to_char(started_at at time zone '".BusinessDay::TIMEZONE."', 'YYYY-MM')";
        $counts = Stockout::query()
            ->whereIn('store_id', $stores->modelKeys())
            ->where('started_at', '>=', BusinessDay::start("{$months[0]}-01"))
            ->where('started_at', '<', BusinessDay::start(self::nextMonth(end($months)).'-01'))
            ->groupBy('store_id')
            ->groupByRaw($monthOfStart)
            ->selectRaw("store_id, {$monthOfStart} as month, count(*) as stockouts")
            ->toBase()
            ->get()
            ->groupBy('store_id')
            ->map(fn (Collection $rows): array => $rows->mapWithKeys(fn (object $row): array => [$row->month => (int) $row->stockouts])->all());

        $countsOf = fn (array $storeIds): array => collect($months)
            ->mapWithKeys(fn (string $month): array => [
                $month => collect($storeIds)->sum(fn (int $id): int => $counts->get($id)[$month] ?? 0),
            ])
            ->all();

        $storeRows = $stores
            ->map(function (Store $store) use ($countsOf): StockoutCountRow {
                $storeCounts = $countsOf([$store->id]);

                return new StockoutCountRow($store->id, $store->code, $store->name, $store->region->name, $storeCounts, array_sum($storeCounts));
            })
            ->sort(fn (StockoutCountRow $a, StockoutCountRow $b): int => [$b->total, $a->code] <=> [$a->total, $b->code])
            ->values()
            ->all();

        $regionRows = $stores
            ->groupBy('region_id')
            ->map(function (Collection $regionStores) use ($countsOf): StockoutCountRow {
                $region = $regionStores->first()->region;
                $regionCounts = $countsOf($regionStores->modelKeys());

                return new StockoutCountRow($region->id, null, $region->name, null, $regionCounts, array_sum($regionCounts));
            })
            ->sort(fn (StockoutCountRow $a, StockoutCountRow $b): int => [$b->total, $a->name] <=> [$a->total, $b->name])
            ->values()
            ->all();

        return new StockoutsPerMonthData($months, $regionRows, $storeRows);
    }

    /**
     * Every month from one to another (Y-m), both included.
     *
     * @return non-empty-list<string>
     */
    private static function months(string $from, string $to): array
    {
        $months = [$from];

        while (end($months) < $to) {
            $months[] = self::nextMonth(end($months));
        }

        return $months;
    }

    private static function nextMonth(string $month): string
    {
        [$year, $number] = array_map('intval', explode('-', $month));

        return $number === 12 ? sprintf('%04d-01', $year + 1) : sprintf('%04d-%02d', $year, $number + 1);
    }
}
