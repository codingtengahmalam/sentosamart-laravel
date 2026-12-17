<?php

namespace App\Livewire\Monitoring;

use App\Enums\AlertKind;
use App\Livewire\Concerns\FiltersByPeriod;
use App\Livewire\Concerns\OffersExports;
use App\Monitoring\Reads\AlertHistory;
use App\Monitoring\Reads\AlertHistoryRow;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Alert (design screen 06): the Alert history of a period, every Stockout, Sales Drop and
 * Late Store Alert with its Store, recipients and whether it has recovered, newest first and
 * paginated, with the kind chips and the alert rules. Alerts nobody received are listed too.
 * The period and the kind live in the URL with the export filter names (`from`, `to`, `kind`).
 * Every row comes from Reads\AlertHistory; this page only formats them.
 */
class Alerts extends Component
{
    use FiltersByPeriod {
        choosePreset as private choosePeriodPreset;
        applyDates as private applyPeriodDates;
    }
    use OffersExports;
    use WithPagination;

    /** Alerts per page. */
    public const int PER_PAGE = 25;

    /** An AlertKind value, or '' for every kind. */
    #[Url(history: true, except: '')]
    public string $kind = '';

    public function mount(): void
    {
        $this->applyPeriodFromUrl();
        $this->keepValidKind();
    }

    /**
     * Shows one kind of Alert, or every kind for '', from the first page.
     */
    public function chooseKind(string $kind): void
    {
        $this->kind = $kind;
        $this->keepValidKind();
        $this->resetPage();
    }

    /**
     * A period preset, from the first page.
     */
    public function choosePreset(int $days): void
    {
        $this->choosePeriodPreset($days);
        $this->resetPage();
    }

    /**
     * Chosen dates, from the first page.
     */
    public function applyDates(): void
    {
        $this->applyPeriodDates();
        $this->resetPage();
    }

    public function selectedKind(): ?AlertKind
    {
        return AlertKind::tryFrom($this->kind);
    }

    public function render(): View
    {
        $referenceTime = CarbonImmutable::now();

        try {
            $alerts = $this->alerts();
        } catch (QueryException $exception) {
            report($exception);
            $alerts = null;
        }

        return view('livewire.monitoring.alerts', [
            'referenceTime' => $referenceTime,
            'today' => BusinessDay::of($referenceTime),
            'period' => $this->period(),
            'alerts' => $alerts,
        ])
            ->title('Alert')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Monitoring'],
                    ['label' => 'Alert'],
                ],
            ]);
    }

    /**
     * One page of the Alerts of the period and kind.
     *
     * @return LengthAwarePaginator<int, AlertHistoryRow>
     */
    private function alerts(): LengthAwarePaginator
    {
        $period = $this->period();

        return app(AlertHistory::class)->paginate($period->from, $period->to, $this->selectedKind(), self::PER_PAGE, $this->currentPage());
    }

    private function keepValidKind(): void
    {
        if ($this->selectedKind() === null) {
            $this->kind = '';
        }
    }

    /**
     * The page from the URL, the first when it is not a page number.
     */
    private function currentPage(): int
    {
        $page = filter_var($this->getPage(), FILTER_VALIDATE_INT);

        return $page === false || $page < 1 ? 1 : $page;
    }
}
