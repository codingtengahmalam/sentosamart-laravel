<?php

namespace App\Monitoring\Actions;

use App\Enums\AlertKind;
use App\Models\Alert;
use App\Models\Stockout;
use App\Monitoring\Reads\AlertRecipients;
use App\Monitoring\Reads\UnitsSold;
use Carbon\CarbonImmutable;

/**
 * Raises the one Stockout Alert of a Stockout, to every Regional Manager whose Assigned Region
 * is the Store's Region, showing the units sold today and on an average same weekday. A
 * Region with no Regional Manager still records the Alert and emails nobody.
 */
class RaiseStockoutAlert
{
    public function __construct(
        private readonly RaiseAlert $raiseAlert,
        private readonly AlertRecipients $alertRecipients,
        private readonly UnitsSold $unitsSold,
    ) {}

    public function handle(Stockout $stockout): ?Alert
    {
        $store = $stockout->store;
        $startedAt = CarbonImmutable::instance($stockout->started_at);
        $sold = $this->unitsSold->handle($store, $stockout->product_id, $startedAt);

        return $this->raiseAlert->handle(
            AlertKind::Stockout,
            "stockout:{$stockout->id}",
            $store,
            $startedAt,
            $this->alertRecipients->regionalManagersOf($store->region_id),
            ['soldToday' => $sold['today'], 'weekdayAverage' => $sold['weekdayAverage']],
            ['product_id' => $stockout->product_id, 'stockout_id' => $stockout->id],
        );
    }
}
