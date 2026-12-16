<?php

namespace App\Monitoring\Reads;

use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;

/**
 * Today's Net Sales per WIB hour up to the Reference Time ("Penjualan per jam"), nationally or
 * for one Region or Store, with the weekday average per hour: the Stores' weekday baseline
 * days (Rules\SalesDrop) taken whole, added up per hour and divided by 4. Only Stores that have
 * a baseline count towards the average. Ported from sentosamart-next (lib/monitoring/sales.ts,
 * salesByHour).
 */
class SalesByHour
{
    public function __construct(private readonly NetSales $netSales) {}

    /**
     * @return list<HourlySalesRow> Every hour 0–23.
     */
    public function handle(CarbonImmutable $referenceTime, ?int $regionId = null, ?int $storeId = null): array
    {
        $windows = $this->netSales->windows(SalesPeriod::today($referenceTime), $regionId, $storeId, wholeBaselineDays: true);
        $hours = NetSales::totals($windows, ['hour' => "extract(hour from sale_lines.sold_at at time zone '".BusinessDay::TIMEZONE."')::int"])
            ->get()
            ->keyBy(fn (object $record): int => (int) $record->hour);
        $hasBaseline = $windows->comparableStoreIds !== [];

        return array_map(fn (int $hour): HourlySalesRow => new HourlySalesRow(
            $hour,
            (int) ($hours->get($hour)?->net_sales ?? 0),
            $hasBaseline ? (int) round(($hours->get($hour)?->baseline_net_sales ?? 0) / $windows->baselineDayCount) : null,
        ), range(0, 23));
    }
}
