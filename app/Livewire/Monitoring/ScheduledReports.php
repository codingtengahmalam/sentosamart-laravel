<?php

namespace App\Livewire\Monitoring;

use App\Enums\ReportCoverageKind;
use App\Enums\ReportFrequency;
use App\Livewire\Concerns\PaginatesRows;
use App\Livewire\Concerns\ShowsActionErrors;
use App\Models\Region;
use App\Models\ScheduledReport;
use App\Models\Store;
use App\Models\User;
use App\Services\Actions\CreateScheduledReport;
use App\Services\Actions\DeleteScheduledReport;
use App\Services\Actions\UpdateScheduledReport;
use App\Services\Reads\RegionList;
use App\Services\Reads\ScheduledReportList;
use App\Services\Rules\BusinessDay;
use App\Services\Rules\ReportSchedule;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Jadwal laporan (design screens 05 and 09): the BI Lead's list of Scheduled Reports, and the
 * "Jadwal laporan baru" form to create or change one: name, frequency, Report Coverage,
 * recipients among the active users, and whether it is active. Every change goes through an
 * Action (Create/Update/DeleteScheduledReport), which authorizes and validates it. The form
 * lives in the URL (`?schedule=new` or `?schedule={id}`), so it can be linked from Laporan. The
 * list and the form share one page, so the breadcrumb stays on "Jadwal laporan".
 */
class ScheduledReports extends Component
{
    use PaginatesRows, ShowsActionErrors;

    public const string NEW = 'new';

    /** '' for the list, "new" for a new Scheduled Report, or the id of the one being changed. */
    #[Url(as: 'schedule', history: true, except: '')]
    public string $editing = '';

    /**
     * @var array{name: string, frequency: string, coverage_kind: string, region_id: int|string|null, store_id: int|string|null, recipient_ids: list<int>, active: bool}
     */
    public array $form = [
        'name' => '',
        'frequency' => 'daily',
        'coverage_kind' => 'all_stores',
        'region_id' => null,
        'store_id' => null,
        'recipient_ids' => [],
        'active' => true,
    ];

    /** The user picked in "Tambah penerima", added at once. */
    public string $recipientToAdd = '';

    #[Locked]
    public ?int $deletingId = null;

    public function mount(): void
    {
        $this->authorize('manage-scheduled-reports');

        $this->openFromUrl();
    }

    /**
     * @return Collection<int, ScheduledReport>
     */
    #[Computed]
    public function reports(): Collection
    {
        return app(ScheduledReportList::class)->handle();
    }

    #[Computed]
    public function editingReport(): ?ScheduledReport
    {
        return ctype_digit($this->editing) ? ScheduledReport::query()->find((int) $this->editing) : null;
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
     * Stores a Scheduled Report may cover: every Store still monitored.
     *
     * @return Collection<int, Store>
     */
    #[Computed]
    public function stores(): Collection
    {
        return Store::query()->active()->orderBy('name')->get(['id', 'code', 'name']);
    }

    /**
     * Every active user, who may receive Scheduled Reports.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function activeUsers(): Collection
    {
        return User::query()->whereNull('disabled_at')->orderBy('name')->orderBy('id')->get(['id', 'name', 'email', 'role']);
    }

    public function create(): void
    {
        $this->authorize('manage-scheduled-reports');

        $this->editing = self::NEW;
        $this->openFromUrl();
    }

    public function edit(int $id): void
    {
        $this->authorize('manage-scheduled-reports');

        $this->editing = (string) ScheduledReport::query()->findOrFail($id)->id;
        $this->openFromUrl();
    }

    public function cancel(): void
    {
        $this->editing = '';
        $this->resetErrorBag();
        unset($this->editingReport);
    }

    public function chooseFrequency(string $frequency): void
    {
        $this->form['frequency'] = (ReportFrequency::tryFrom($frequency) ?? ReportFrequency::Daily)->value;
    }

    public function updatedRecipientToAdd(string $userId): void
    {
        $user = $this->activeUsers->firstWhere('id', (int) $userId);

        if ($user !== null && ! in_array($user->id, $this->form['recipient_ids'], true)) {
            $this->form['recipient_ids'][] = $user->id;
        }

        $this->recipientToAdd = '';
        $this->resetErrorBag('form.recipient_ids');
    }

    public function removeRecipient(int $userId): void
    {
        $this->form['recipient_ids'] = array_values(array_filter($this->form['recipient_ids'], fn (int $id): bool => $id !== $userId));
    }

    public function save(CreateScheduledReport $createScheduledReport, UpdateScheduledReport $updateScheduledReport): void
    {
        $this->authorize('manage-scheduled-reports');

        $frequency = ReportFrequency::tryFrom($this->form['frequency']) ?? ReportFrequency::Daily;
        $coverageKind = ReportCoverageKind::tryFrom($this->form['coverage_kind']) ?? ReportCoverageKind::AllStores;
        $arguments = [
            Auth::user(),
            $this->form['name'],
            $frequency,
            $coverageKind,
            $coverageKind === ReportCoverageKind::Region ? $this->toId($this->form['region_id']) : null,
            $coverageKind === ReportCoverageKind::Store ? $this->toId($this->form['store_id']) : null,
            array_map('intval', $this->form['recipient_ids']),
            (bool) $this->form['active'],
        ];
        $existing = $this->editingReport;

        $report = $this->withErrorsOn('form', fn (): ScheduledReport => $existing === null
            ? $createScheduledReport->handle(...$arguments)
            : $updateScheduledReport->handle($arguments[0], $existing, ...array_slice($arguments, 1)));

        $this->cancel();
        unset($this->reports);

        Flux::toast(variant: 'success', text: $existing === null ? "Jadwal {$report->name} dibuat." : "Jadwal {$report->name} tersimpan.");
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('manage-scheduled-reports');

        $this->deletingId = ScheduledReport::query()->findOrFail($id)->id;

        Flux::modal('confirm-delete-scheduled-report')->show();
    }

    public function delete(DeleteScheduledReport $deleteScheduledReport): void
    {
        $report = ScheduledReport::query()->findOrFail($this->deletingId);

        $deleteScheduledReport->handle(Auth::user(), $report);

        Flux::modal('confirm-delete-scheduled-report')->close();
        $this->deletingId = null;
        $this->cancel();
        unset($this->reports);

        Flux::toast(variant: 'success', text: "Jadwal {$report->name} dihapus. Riwayat pengirimannya tetap tersimpan.");
    }

    public function render(): View
    {
        $now = CarbonImmutable::now(BusinessDay::TIMEZONE);
        $frequency = ReportFrequency::tryFrom($this->form['frequency']) ?? ReportFrequency::Daily;
        $title = match (true) {
            $this->editing === self::NEW => 'Jadwal laporan baru',
            $this->editingReport !== null => 'Ubah jadwal laporan',
            default => null,
        };

        return view('livewire.monitoring.scheduled-reports', [
            'now' => $now,
            'title' => $title,
            'frequency' => $frequency,
            'firstRun' => BusinessDay::start(ReportSchedule::nextRunDay($frequency, $now))->setTimeFromTimeString(ReportSchedule::RUN_TIME),
        ])
            ->title('Jadwal laporan')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Monitoring'],
                    ['label' => 'Laporan', 'href' => route('reports.index')],
                    ['label' => 'Jadwal laporan'],
                ],
            ]);
    }

    /**
     * Opens the form the URL asks for: an empty one for "new", the Scheduled Report's for its
     * id, or the list for anything else.
     */
    private function openFromUrl(): void
    {
        $this->resetErrorBag();
        $this->recipientToAdd = '';
        unset($this->editingReport);
        $report = $this->editingReport;

        if ($this->editing === self::NEW) {
            $this->reset('form');
        } elseif ($report !== null) {
            $this->form = [
                'name' => $report->name,
                'frequency' => $report->frequency->value,
                'coverage_kind' => $report->coverage_kind->value,
                'region_id' => $report->region_id,
                'store_id' => $report->store_id,
                'recipient_ids' => $report->recipients()->orderBy('name')->pluck('users.id')->map(fn (mixed $id): int => (int) $id)->all(),
                'active' => $report->is_active,
            ];
        } else {
            $this->editing = '';
        }
    }

    private function toId(int|string|null $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
