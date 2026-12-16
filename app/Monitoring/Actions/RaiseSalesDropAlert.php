<?php

namespace App\Monitoring\Actions;

use App\Enums\AlertKind;
use App\Models\Alert;
use App\Models\SalesDropEvaluation;
use App\Models\Store;
use App\Monitoring\Reads\AlertRecipients;
use Carbon\CarbonImmutable;

/**
 * Raises the one Sales Drop Alert of a Store and Business Day ("Penjualan turun"), to every
 * Regional Manager whose Assigned Region is the Store's Region, showing today's Net Sales so
 * far, the weekday baseline average up to the same time and the change. A Region with no
 * Regional Manager still records the Alert and emails nobody.
 */
class RaiseSalesDropAlert
{
    public function __construct(
        private readonly RaiseAlert $raiseAlert,
        private readonly AlertRecipients $alertRecipients,
    ) {}

    /**
     * @param  int  $baselineTotal  Net Sales of the baseline days up to the same time, for the exact change.
     */
    public function handle(Store $store, SalesDropEvaluation $evaluation, int $baselineTotal): ?Alert
    {
        $dayCount = count($evaluation->baseline_days);

        return $this->raiseAlert->handle(
            AlertKind::SalesDrop,
            "sales-drop:{$store->id}:{$evaluation->business_day}",
            $store,
            CarbonImmutable::instance($evaluation->evaluated_at),
            $this->alertRecipients->regionalManagersOf($store->region_id),
            [
                'netSales' => $evaluation->net_sales,
                'baselineAverage' => $evaluation->baseline_average,
                'changePercent' => ($evaluation->net_sales * $dayCount - $baselineTotal) * 100 / $baselineTotal,
                'baselineDays' => $evaluation->baseline_days,
            ],
        );
    }
}
