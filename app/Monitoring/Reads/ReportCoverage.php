<?php

namespace App\Monitoring\Reads;

use App\Enums\ReportCoverageKind;
use App\Models\Region;
use App\Models\Store;

/**
 * Report Coverage (glossary): the Stores a Report summarises, every Store, one Region or one
 * Store. Deactivated Stores belong to it too, so their history stays in Reports. Any user who
 * can make Reports may choose any Coverage (ADR 0007).
 */
final readonly class ReportCoverage
{
    private function __construct(
        public ReportCoverageKind $kind,
        public ?Region $region = null,
        public ?Store $store = null,
    ) {}

    public static function allStores(): self
    {
        return new self(ReportCoverageKind::AllStores);
    }

    public static function region(Region $region): self
    {
        return new self(ReportCoverageKind::Region, region: $region);
    }

    public static function store(Store $store): self
    {
        return new self(ReportCoverageKind::Store, store: $store);
    }

    /**
     * "Cakupan" on the Report: "Semua toko", the Region's or the Store's name.
     */
    public function label(): string
    {
        return match ($this->kind) {
            ReportCoverageKind::AllStores => 'Semua toko',
            ReportCoverageKind::Region => $this->region->name,
            ReportCoverageKind::Store => $this->store->name,
        };
    }

    public function regionId(): ?int
    {
        return $this->region?->id;
    }

    public function storeId(): ?int
    {
        return $this->store?->id;
    }

    /**
     * The ids of every Store covered, Deactivated ones included, in id order.
     *
     * @return list<int>
     */
    public function storeIds(): array
    {
        return Store::query()
            ->when($this->region, fn ($query) => $query->where('region_id', $this->region->id))
            ->when($this->store, fn ($query) => $query->whereKey($this->store->id))
            ->orderBy('id')
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }
}
