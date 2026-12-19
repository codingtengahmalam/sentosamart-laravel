<?php

namespace App\Livewire\Monitoring\Summary;

use App\Services\Reads\AlertHistory;
use App\Services\Reads\SalesPeriod;
use App\Services\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;

/**
 * Ringkasan's "Alert terbaru" tab: the newest Alerts of every Store over the last Business Days
 * (AlertHistory), whatever location Ringkasan shows.
 */
class AlertsTab extends SummaryTab
{
    /** Alerts in the tab. */
    public const int LATEST_ALERTS = 5;

    /** Business Days, today included, the tab looks back over. */
    public const int LATEST_ALERT_DAYS = 7;

    public function render(): View
    {
        $to = SalesPeriod::today(CarbonImmutable::now())->today;
        $from = BusinessDay::addDays($to, 1 - self::LATEST_ALERT_DAYS);

        try {
            $alerts = app(AlertHistory::class)->paginate($from, $to, perPage: self::LATEST_ALERTS)->items();
        } catch (QueryException $exception) {
            report($exception);
            $alerts = null;
        }

        return view('livewire.monitoring.summary.alerts-tab', [
            'alerts' => $alerts,
            'from' => $from,
            'to' => $to,
        ]);
    }
}
