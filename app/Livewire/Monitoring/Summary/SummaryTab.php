<?php

namespace App\Livewire\Monitoring\Summary;

use App\Livewire\Monitoring\Summary;
use App\Models\Region;
use App\Models\Store;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A tab of Ringkasan (Summary::TABS): one context of today's figures, read only while its tab is open.
 * Ringkasan resolves the location the user may see (FiltersByLocation) and hands it down as locked ids,
 * so a tab never widens it; its own requests run the `dashboard` route's middleware again (Livewire's
 * persistent middleware).
 */
abstract class SummaryTab extends Component
{
    #[Locked]
    public ?int $regionId = null;

    #[Locked]
    public ?int $storeId = null;

    #[Computed]
    public function selectedRegion(): ?Region
    {
        return $this->regionId === null ? null : Region::query()->find($this->regionId);
    }

    #[Computed]
    public function selectedStore(): ?Store
    {
        return $this->storeId === null ? null : Store::query()->find($this->storeId);
    }

    /**
     * The chosen location's name, or null for every Region.
     */
    public function place(): ?string
    {
        return $this->selectedStore?->name ?? $this->selectedRegion?->name;
    }

    /**
     * Ringkasan for a location, on a tab. No Region is the explicit `?region=` ("every Region"), as in
     * FiltersByLocation::locationUrl().
     */
    public function summaryUrl(?int $regionId = null, ?int $storeId = null, string $tab = Summary::DEFAULT_TAB): string
    {
        return route('dashboard', array_filter([
            'region' => $regionId ?? '',
            'store' => $storeId,
            'tab' => $tab === Summary::DEFAULT_TAB ? null : $tab,
        ], fn (mixed $value): bool => $value !== null));
    }
}
