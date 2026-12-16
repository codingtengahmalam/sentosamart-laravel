<?php

namespace App\Livewire\Concerns;

use App\Enums\ExportTable;
use App\Enums\StoreStatus;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Exports\ExportAvailability;
use App\Monitoring\Reads\RegionList;
use App\Monitoring\Reads\StoreList;
use App\Monitoring\Rules\DefaultMonitoringFilter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

/**
 * The location filter of the monitoring pages (Ringkasan, Penjualan, Stok, ...): all Regions ›
 * a Region › a Store, kept in the URL as `region` and `store` (the export filter names,
 * ExportTable), so links, the breadcrumb and the browser's back button all work. A page opened
 * with neither opens on the user's assignment (DefaultMonitoringFilter); `?region=` (empty) is
 * the explicit "every Region", so a manager can still go there (ADR 0007).
 */
trait FiltersByLocation
{
    #[Url(history: true)]
    public ?string $region = null;

    #[Url(history: true)]
    public ?string $store = null;

    /**
     * The route name of the page, for its drill-down links.
     */
    abstract protected function pageRoute(): string;

    /**
     * The page's other query filters, kept by its drill-down links (e.g. the period).
     *
     * @return array<string, string>
     */
    protected function otherFilters(): array
    {
        return [];
    }

    /**
     * Opens on the user's assignment unless the URL names a location.
     */
    protected function applyDefaultLocation(): void
    {
        $query = request()->query();
        $user = Auth::user();

        if (array_key_exists('region', $query) || array_key_exists('store', $query) || ! $user instanceof User) {
            return;
        }

        $default = DefaultMonitoringFilter::for($user);
        $this->region = $default['region'] === null ? null : (string) $default['region'];
        $this->store = $default['store'] === null ? null : (string) $default['store'];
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
     * @return Collection<int, Store>
     */
    #[Computed]
    public function stores(): Collection
    {
        return app(StoreList::class)->handle();
    }

    /**
     * The Store chosen in the URL, if it exists.
     */
    #[Computed]
    public function selectedStore(): ?Store
    {
        $id = self::idFrom($this->store);

        return $id === null ? null : $this->stores->firstWhere('id', $id);
    }

    /**
     * The Region chosen in the URL, or the chosen Store's.
     */
    #[Computed]
    public function selectedRegion(): ?Region
    {
        $id = $this->selectedStore?->region_id ?? self::idFrom($this->region);

        return $id === null ? null : $this->regions->firstWhere('id', $id);
    }

    /**
     * The Stores the Store select offers: the active ones, of the chosen Region if any.
     *
     * @return BaseCollection<int, Store>
     */
    public function filterStores(): BaseCollection
    {
        return $this->stores
            ->filter(fn (Store $store): bool => $store->status !== StoreStatus::Deactivated)
            ->when($this->regionId() !== null, fn (Collection $stores) => $stores->where('region_id', $this->regionId()))
            ->values()
            ->toBase();
    }

    /**
     * A new Region in the select shows all its Stores.
     */
    public function updatedRegion(): void
    {
        $this->store = null;
    }

    /**
     * A Store chosen in the select brings its Region; "every Store" keeps the Region.
     */
    public function updatedStore(): void
    {
        $store = $this->selectedStore;

        if ($store === null) {
            $this->store = null;

            return;
        }

        $this->region = (string) $store->region_id;
    }

    public function regionId(): ?int
    {
        return $this->selectedRegion?->id;
    }

    public function storeId(): ?int
    {
        return $this->selectedStore?->id;
    }

    /**
     * This page for a location, keeping the other filters. No Region is the explicit
     * `?region=` ("every Region").
     */
    public function locationUrl(?int $regionId = null, ?int $storeId = null): string
    {
        return route($this->pageRoute(), array_filter([
            'region' => $regionId ?? '',
            'store' => $storeId,
            ...$this->otherFilters(),
        ], fn (mixed $value): bool => $value !== null));
    }

    /**
     * The drill-down breadcrumb: Semua wilayah › Region › Store, the last being the current one.
     *
     * @return list<array{label: string, href: string|null}>
     */
    public function locationTrail(): array
    {
        $trail = [['label' => 'Semua wilayah', 'href' => $this->locationUrl()]];

        if ($this->selectedRegion !== null) {
            $trail[] = ['label' => $this->selectedRegion->name, 'href' => $this->locationUrl($this->selectedRegion->id)];
        }

        if ($this->selectedStore !== null) {
            $trail[] = ['label' => $this->selectedStore->name, 'href' => null];
        }

        return $trail;
    }

    /**
     * The download buttons of a table for its filters: only the formats ExportAvailability
     * allows, linking to `exports.download` with the same filter names.
     *
     * @param  array<string, int|string|null>  $filters
     * @return list<array{label: string, href: string}>
     */
    public function exportLinks(ExportTable $table, array $filters): array
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->can('export')) {
            return [];
        }

        $filters = array_filter($filters, fn (mixed $value): bool => $value !== null && $value !== '');
        $formats = app(ExportAvailability::class)->formats($table->export($filters, CarbonImmutable::now()));

        return array_map(fn ($format): array => [
            'label' => $format->label(),
            'href' => route('exports.download', ['table' => $table->value, 'format' => $format->value, ...$filters]),
        ], $formats);
    }

    private static function idFrom(?string $value): ?int
    {
        return $value !== null && ctype_digit($value) ? (int) $value : null;
    }
}
