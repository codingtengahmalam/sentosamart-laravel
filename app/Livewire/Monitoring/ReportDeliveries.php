<?php

namespace App\Livewire\Monitoring;

use App\Livewire\Concerns\OffersExports;
use App\Livewire\Concerns\PaginatesRows;
use App\Models\ReportDelivery;
use App\Services\Reads\ReportDeliveryHistory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Livewire\Component;

/**
 * Riwayat pengiriman (design screen 05): every Report Delivery, newest run first and
 * paginated, with its period, Coverage, recipients, status, attempts and error, so the BI
 * Lead can check every Scheduled Report went out, and download it as Excel or CSV. Rows come
 * from Reads\ReportDeliveryHistory.
 */
class ReportDeliveries extends Component
{
    use OffersExports, PaginatesRows;

    public function mount(): void
    {
        $this->authorize('view-report-deliveries');
    }

    public function render(): View
    {
        try {
            $deliveries = $this->deliveries();
        } catch (QueryException $exception) {
            report($exception);
            $deliveries = null;
        }

        return view('livewire.monitoring.report-deliveries', ['deliveries' => $deliveries])
            ->title('Riwayat pengiriman')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Monitoring'],
                    ['label' => 'Laporan', 'href' => route('reports.index')],
                    ['label' => 'Riwayat pengiriman'],
                ],
            ]);
    }

    /**
     * @return LengthAwarePaginator<int, ReportDelivery>
     */
    private function deliveries(): LengthAwarePaginator
    {
        $page = filter_var($this->getPage(), FILTER_VALIDATE_INT);

        return app(ReportDeliveryHistory::class)->paginate($this->rowsPerPage(), $page === false || $page < 1 ? 1 : $page);
    }
}
