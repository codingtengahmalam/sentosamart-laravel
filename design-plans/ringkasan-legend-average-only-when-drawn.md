# Ringkasan: legend "Rata-rata {hari}" only when an average marker is drawn

Written against: ee04e8f

## Evidence chain

- Surface: `/dashboard` (route `dashboard`, Livewire `App\Livewire\Monitoring\Summary`), card "Penjualan per wilayah" / "Penjualan per toko di {Wilayah}", rendered by `resources/views/livewire/monitoring/summary.blade.php`.
- Problem: the card's legend always lists "Rata-rata {weekday}" (dashed swatch), but the dashed marker it explains is only drawn for rows whose `comparison` is not null. When no row has a baseline, the legend names a series that does not appear.
- Design evidence:
  - `summary.blade.php` line ~145: `<x-nb.legend :items="[['label' => 'Hari ini', 'swatch' => 'brand'], ['label' => 'Rata-rata '.$weekday, 'swatch' => 'average']]" />` — unconditional.
  - `summary.blade.php` line ~154: each bar-list item sets `'marker' => $row->comparison?->baselineNetSales()`, so the marker is `null` without a baseline.
  - `resources/views/components/nb/bar-list.blade.php` line ~38: `@if (isset($item['marker']))` — a null marker draws nothing.
  - `app/Services/Reads/RegionSalesRow.php` (`@param SalesComparison|null $comparison  Null when none of its Stores has a baseline`) and `app/Services/Reads/StoreSalesRow.php` (`Null without a baseline (fewer than 4 same weekdays of history, or Not Connected)`).
  - Exemplar on the same page: the "Penjualan per jam" card computes `$hasAverage` (line ~69) and adds the same "Rata-rata {weekday}" legend item only when it is true (line ~124). Nabita spec #2 / ticket #10: a legend identifies the series drawn in its chart.
- Owner: `resources/views/livewire/monitoring/summary.blade.php` (page composition). `x-nb.legend` and `x-nb.bar-list` are correct as they are.
- Scope and affected surfaces: only the comparison card on `/dashboard`, at both levels (all Regions → region rows; a Region chosen → store rows).
- Uncertainty: none.

## Design decision

Apply the page's existing legend rule — list the average only when it is drawn — to the comparison card. The legend shows "Rata-rata {weekday}" only when at least one comparison row has a non-null marker; "Hari ini" always stays.

## Reuse

- `x-nb.legend` with the existing `average` swatch.
- Exemplar: the `$hasAverage` gate in `resources/views/livewire/monitoring/summary.blade.php` (computed in the `@php` block near line 69, used at line ~124 with `array_values(array_filter([...]))`).

## Changes

1. `resources/views/livewire/monitoring/summary.blade.php`
   - Change:
     - In the `@php` block that defines `$comparisonRows` (near line 71), add `$hasComparisonMarker = collect($comparisonRows)->contains(fn ($row) => $row->comparison !== null);`.
     - In the comparison card's `<x-slot:actions>` (near line 145), build the legend items the same way as the hourly card: `array_values(array_filter([['label' => 'Hari ini', 'swatch' => 'brand'], $hasComparisonMarker ? ['label' => 'Rata-rata '.$weekday, 'swatch' => 'average'] : null]))`.
   - Preserve: the legend's labels, swatches, order and position; the bar-list's `marker-label`; every other card.
   - Verify: with at least one row having a baseline, both legend items render; with none, only "Hari ini" renders.

## Scope

- Inherit: the comparison card at both drill levels on `/dashboard`.
- Verify: the hourly card's legend is unchanged.
- Exclude: `x-nb.legend` and `x-nb.bar-list` internals; the Penjualan page (`sales.blade.php`); the "Jam berjalan" legend item.

## Validation

- Product: a manager opening Ringkasan for a new Region (no Store with 4 same weekdays of history) sees no "Rata-rata" legend entry; with history, the entry and the dashed markers both appear.
- Interface: `/dashboard` with no location, and `/dashboard?region={id}`; data with and without baselines; desktop and mobile widths.
- System: the gate mirrors `$hasAverage`; no new component or prop is introduced.
- Repository:
  - Add a Pest feature test (near `tests/Feature/Monitoring/SalesDashboardAccessTest.php`, following its setup) that renders Ringkasan with connected Stores but no baseline history and asserts the comparison card does not contain `Rata-rata {weekday}` in its legend, and one with a baseline that does. Assert visible text, not classes.
  - `php artisan test --compact tests/Feature/Monitoring` → all pass.
  - `vendor/bin/pint --dirty --format agent` → clean.

## Stop conditions

- Stop if `$row->comparison !== null` no longer implies a non-null `baselineNetSales()` marker (the gate must follow the marker actually passed to the bar-list).
- Stop if the hourly card's `$hasAverage` gate has been removed or changed meaning; re-check which rule the page follows.

## Design documentation

- After acceptance and validation: none.
