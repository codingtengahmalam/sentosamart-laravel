<?php

namespace App\Livewire\Monitoring;

use App\Enums\ReportCoverageKind;
use App\Http\Requests\DownloadReportRequest;
use App\Livewire\Concerns\PaginatesRows;
use App\Models\Region;
use App\Models\ReportDelivery;
use App\Models\ScheduledReport;
use App\Models\Store;
use App\Models\User;
use App\Services\Reads\RegionList;
use App\Services\Reads\ReportDataBuilder;
use App\Services\Reads\ReportDeliveryHistory;
use App\Services\Reads\ScheduledReportList;
use App\Services\Reads\StoreList;
use App\Services\Rules\BusinessDay;
use App\Services\Rules\DefaultMonitoringFilter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Laporan (design screen 05, "Buat laporan PDF"): choose the Report Coverage (every Store, one
 * Region or one Store) and a range of at most 3 months, then "Unduh PDF" checks them here and
 * sends the browser to `reports.download`, which returns the PDF as a download. The Coverage
 * opens on the user's assignment (DefaultMonitoringFilter); the range on this month so far.
 * BI Leads also see the Scheduled Reports and the newest Report Deliveries beside it.
 */
class Reports extends Component
{
    use PaginatesRows;

    /** Report Deliveries shown beside the form. */
    public const int RECENT_DELIVERIES = 5;

    /** A ReportCoverageKind value. */
    public string $coverage = 'all_stores';

    public ?string $region = null;

    public ?string $store = null;

    /** The first Business Day (Y-m-d). */
    public string $from = '';

    /** The last Business Day (Y-m-d), included. */
    public string $to = '';

    public function mount(): void
    {
        $user = Auth::user();
        $default = $user instanceof User ? DefaultMonitoringFilter::for($user) : ['region' => null, 'store' => null];

        $this->coverage = match (true) {
            $default['store'] !== null => ReportCoverageKind::Store->value,
            $default['region'] !== null => ReportCoverageKind::Region->value,
            default => ReportCoverageKind::AllStores->value,
        };
        $this->region = $default['region'] === null ? null : (string) $default['region'];
        $this->store = $default['store'] === null ? null : (string) $default['store'];

        $today = BusinessDay::of(CarbonImmutable::now());
        $this->from = substr($today, 0, 8).'01';
        $this->to = $today;
    }

    /**
     * @return Collection<int, Region>
     */
    #[Computed]
    public function regions(): Collection
    {
        return app(RegionList::class)->handle();
    }

    /**
     * Every Store, Deactivated ones too: their history stays in Reports.
     *
     * @return Collection<int, Store>
     */
    #[Computed]
    public function stores(): Collection
    {
        return app(StoreList::class)->handle();
    }

    /**
     * The Scheduled Reports, for users who manage them; empty for everyone else.
     *
     * @return Collection<int, ScheduledReport>
     */
    #[Computed]
    public function scheduledReports(): Collection
    {
        return Auth::user()?->can('manage-scheduled-reports') ? app(ScheduledReportList::class)->handle() : new Collection;
    }

    /**
     * The newest Report Deliveries, for users who see them; empty for everyone else.
     *
     * @return Collection<int, ReportDelivery>
     */
    #[Computed]
    public function recentDeliveries(): Collection
    {
        return Auth::user()?->can('view-report-deliveries') ? app(ReportDeliveryHistory::class)->recent(self::RECENT_DELIVERIES) : new Collection;
    }

    /**
     * Checks the Coverage and the range (at most 3 months, ReportDataBuilder::validateRange()),
     * showing the messages on the fields, then starts the download.
     */
    public function download(): void
    {
        $this->authorize('download-reports');

        $input = $this->validate(DownloadReportRequest::reportRules(), DownloadReportRequest::reportMessages());

        ReportDataBuilder::validateRange($input['from'], $input['to'], CarbonImmutable::now());

        $this->redirect(route('reports.download', array_filter([
            'coverage' => $input['coverage'],
            'region' => $input['coverage'] === ReportCoverageKind::Region->value ? $input['region'] : null,
            'store' => $input['coverage'] === ReportCoverageKind::Store->value ? $input['store'] : null,
            'from' => $input['from'],
            'to' => $input['to'],
        ], fn (mixed $value): bool => $value !== null)));
    }

    public function render(): View
    {
        $now = CarbonImmutable::now(BusinessDay::TIMEZONE);

        return view('livewire.monitoring.reports', [
            'now' => $now,
            'today' => BusinessDay::of($now),
            'deliveryCounts' => Auth::user()?->can('view-report-deliveries')
                ? app(ReportDeliveryHistory::class)->sentCount($now->subDays(30), $now->addSecond())
                : null,
        ])
            ->title('Laporan')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Monitoring'],
                    ['label' => 'Laporan'],
                ],
            ]);
    }
}
