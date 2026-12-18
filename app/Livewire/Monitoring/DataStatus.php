<?php

namespace App\Livewire\Monitoring;

use App\Enums\MonitoringMode;
use App\Enums\StoreDataStatus;
use App\Livewire\Concerns\OffersExports;
use App\Livewire\Concerns\PaginatesRows;
use App\Services\Reads\DataStatus as DataStatusRead;
use App\Services\Reads\DataStatusRow;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Status data toko (design screen 07): every Store with its last successful Pull of sales,
 * stock and Members, its data status (Late, new, on time, Deactivated) and the error of a
 * failed Pull newer than its last success, filtered by status in the URL (`status`, the export
 * filter name). The KPI tiles count the Stores of each status. Every figure comes from
 * Reads\DataStatus at the current time; this page only counts and formats its rows.
 */
class DataStatus extends Component
{
    use OffersExports, PaginatesRows;

    /** Minutes between scheduled sales and stock Pulls in live mode (routes/console.php). */
    private const int PULL_INTERVAL_MINUTES = 15;

    /** A StoreDataStatus value, or '' for every Store. */
    #[Url(history: true, except: '')]
    public string $status = '';

    public function mount(): void
    {
        if (StoreDataStatus::tryFrom($this->status) === null) {
            $this->status = '';
        }
    }

    public function updatedStatus(): void
    {
        $this->mount();
        $this->resetPage('storesPage');
    }

    public function render(): View
    {
        $referenceTime = CarbonImmutable::now();

        try {
            $rows = app(DataStatusRead::class)->handle($referenceTime);
        } catch (QueryException $exception) {
            report($exception);
            $rows = null;
        }

        return view('livewire.monitoring.data-status', [
            'referenceTime' => $referenceTime,
            'rows' => $rows,
            'selectedStatus' => StoreDataStatus::tryFrom($this->status),
            'nextPullAt' => MonitoringMode::current() === MonitoringMode::Live ? $this->nextPullAt($referenceTime) : null,
        ])
            ->title('Status data toko')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Monitoring'],
                    ['label' => 'Status data toko'],
                ],
            ]);
    }

    /**
     * Whether a row has the chosen status (every row when none is chosen).
     */
    public function isShown(DataStatusRow $row): bool
    {
        return $this->status === '' || $row->status->value === $this->status;
    }

    /**
     * The next scheduled sales and stock Pull in live mode: the next quarter hour.
     */
    private function nextPullAt(CarbonImmutable $referenceTime): CarbonImmutable
    {
        $interval = self::PULL_INTERVAL_MINUTES * 60;

        return CarbonImmutable::createFromTimestamp((intdiv($referenceTime->getTimestamp(), $interval) + 1) * $interval, $referenceTime->getTimezone());
    }
}
