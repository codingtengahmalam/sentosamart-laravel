<?php

namespace App\Livewire\Monitoring\Summary;

use App\Services\Reads\SalesByHour;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;

/**
 * Ringkasan's "Per jam" tab: Net Sales per hour today against the weekday average (SalesByHour).
 */
class HourlyTab extends SummaryTab
{
    public function render(): View
    {
        $referenceTime = CarbonImmutable::now();

        try {
            $hours = app(SalesByHour::class)->handle($referenceTime, $this->regionId, $this->storeId);
        } catch (QueryException $exception) {
            report($exception);
            $hours = null;
        }

        return view('livewire.monitoring.summary.hourly-tab', [
            'referenceTime' => $referenceTime,
            'hours' => $hours,
        ]);
    }
}
