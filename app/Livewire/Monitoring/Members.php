<?php

namespace App\Livewire\Monitoring;

use App\Enums\PullKind;
use App\Livewire\Concerns\FiltersByLocation;
use App\Livewire\Concerns\FiltersByPeriod;
use App\Livewire\Concerns\PaginatesRows;
use App\Models\Store;
use App\Services\Reads\InactiveMemberRow;
use App\Services\Reads\InactiveMembers;
use App\Services\Reads\MembersByHomeStore;
use App\Services\Reads\MembersByHomeStoreData;
use App\Services\Reads\MemberShare;
use App\Services\Reads\MemberShareData;
use App\Services\Reads\MemberShareRow;
use App\Services\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Member card (design screen 03): New, Active and Inactive Members per Home Store
 * (MembersByHomeStore) and their totals, the Member Share of a period as stacked bars
 * nationally, per Region and per Store (MemberShare), and the searchable Inactive Member list
 * (InactiveMembers). The location, the period, the search and the list's page live in the
 * URL with the export filter names (`region`, `store`, `from`, `to`, `search`). Every figure
 * comes from the #21 member reads; this page only formats them.
 */
class Members extends Component
{
    use FiltersByLocation, PaginatesRows;
    use FiltersByPeriod;

    /** The longest search, as the export takes it (ExportTable). */
    private const int SEARCH_MAX_LENGTH = 100;

    /** Part of an Inactive Member's name, card number or phone number. */
    #[Url(history: true, except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->applyDefaultLocation();
        $this->applyPeriodFromUrl();
        $this->search = mb_substr($this->search, 0, self::SEARCH_MAX_LENGTH);
    }

    protected function pageRoute(): string
    {
        return 'members.index';
    }

    /**
     * @return array<string, string>
     */
    protected function otherFilters(): array
    {
        return array_filter([...$this->periodFilters(), 'search' => $this->search], fn (string $value): bool => $value !== '');
    }

    /**
     * A new location or search starts the Inactive Member list on its first page.
     */
    public function updated(string $property): void
    {
        if ($property === 'search') {
            $this->search = mb_substr($this->search, 0, self::SEARCH_MAX_LENGTH);
        }

        if (in_array($property, ['region', 'store', 'search'], true)) {
            $this->resetPage();
        }

        if (in_array($property, ['region', 'store'], true)) {
            $this->resetPage('storesPage');
        }
    }

    public function render(): View
    {
        $referenceTime = CarbonImmutable::now();

        try {
            $figures = $this->figures($referenceTime);
        } catch (QueryException $exception) {
            report($exception);
            $figures = null;
        }

        return view('livewire.monitoring.members', [
            'referenceTime' => $referenceTime,
            'today' => BusinessDay::of($referenceTime),
            'period' => $this->period(),
            'figures' => $figures,
        ])
            ->title('Member card')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Monitoring'],
                    ['label' => 'Member card'],
                ],
            ]);
    }

    /**
     * The reads behind the page at the Reference Time: the Members per Home Store "today", the
     * Member Share of the period, one page of the Inactive Member list, the Member Share of the
     * chosen location, and the latest Member Pull of its active Stores.
     *
     * @return array{
     *     members: MembersByHomeStoreData,
     *     share: MemberShareData,
     *     selectedShare: MemberShareRow|null,
     *     inactive: LengthAwarePaginator<int, InactiveMemberRow>,
     *     latestPullAt: CarbonImmutable|null,
     * }
     */
    private function figures(CarbonImmutable $referenceTime): array
    {
        $today = BusinessDay::of($referenceTime);
        $period = $this->period();
        $share = app(MemberShare::class)->handle($period->from, $period->to, $this->regionId(), $this->storeId());

        return [
            'members' => app(MembersByHomeStore::class)->handle($today, $this->regionId(), $this->storeId()),
            'share' => $share,
            'selectedShare' => match (true) {
                $this->storeId() !== null => $share->stores[0] ?? null,
                $this->regionId() !== null => $share->regions[0] ?? null,
                default => null,
            },
            'inactive' => app(InactiveMembers::class)->paginate(
                $today,
                $this->regionId(),
                $this->storeId(),
                $this->search,
                $this->rowsPerPage(),
                $this->currentPage(),
            ),
            'latestPullAt' => $this->filterStores()
                ->when($this->storeId() !== null, fn (Collection $stores) => $stores->where('id', $this->storeId()))
                ->map(fn (Store $store): ?CarbonImmutable => $store->lastSuccessfulPullAt(PullKind::Members))
                ->filter()
                ->max(),
        ];
    }

    /**
     * The list's page from the URL, the first when it is not a page number.
     */
    private function currentPage(): int
    {
        $page = filter_var($this->getPage(), FILTER_VALIDATE_INT);

        return $page === false || $page < 1 ? 1 : $page;
    }
}
