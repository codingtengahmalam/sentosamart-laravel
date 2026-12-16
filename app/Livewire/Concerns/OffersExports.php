<?php

namespace App\Livewire\Concerns;

use App\Enums\ExportTable;
use App\Models\User;
use App\Monitoring\Exports\ExportAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;

/**
 * The download buttons of a monitoring page's tables (`<x-monitoring.export-buttons>`): links
 * to `exports.download` with the page's filters under the export filter names (ExportTable).
 */
trait OffersExports
{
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

        if (! $user instanceof User || ! $user->can('export') || ($table->ability() !== null && ! $user->can($table->ability()))) {
            return [];
        }

        $filters = array_filter($filters, fn (mixed $value): bool => $value !== null && $value !== '');
        $formats = app(ExportAvailability::class)->formats($table->export($filters, CarbonImmutable::now()));

        return array_map(fn ($format): array => [
            'label' => $format->label(),
            'href' => route('exports.download', ['table' => $table->value, 'format' => $format->value, ...$filters]),
        ], $formats);
    }
}
