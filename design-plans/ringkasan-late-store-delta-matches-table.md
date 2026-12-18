# Ringkasan: a Late Store shows no delta in the store comparison, matching the store table

Written against: ee04e8f

## Evidence chain

- Surface: `/dashboard?region={id}` (a Region chosen), Livewire `App\Livewire\Monitoring\Summary`, view `resources/views/livewire/monitoring/summary.blade.php`.
- Problem: on the same page, the same Late Store is presented two ways. The card "Penjualan per toko di {Wilayah}" (an `x-nb.bar-list`) shows its delta, e.g. "▼ 24,0%", while the table "Toko di {Wilayah}" shows "belum lengkap" in the "vs rata-rata {hari}" column for that Store.
- Design evidence:
  - `summary.blade.php` lines ~246–251: in the store table, `@if ($row->isLate) <span class="text-content-tertiary">belum lengkap</span> @else <x-nb.delta .../> @endif`.
  - Design screen `docs/design/nabita/screens/00-ringkasan.html`, table "Toko yang perlu perhatian": Late Stores (SM Gianyar, SM Cimahi Utara) show "belum lengkap" in the "vs Sabtu" column instead of a delta. Ticket #29 builds Ringkasan "from the Nabita designs".
  - `summary.blade.php` line ~71: `$comparisonRows = $this->regionId() === null ? $figures['regions'] : $figures['stores'];` — with a Region chosen, the bar-list and the table iterate the same `StoreSalesRow` list.
  - `summary.blade.php` line ~155: the bar-list item sets `'delta' => $row->comparison?->netSalesChangePercent()` without checking `isLate`.
  - `app/Services/Reads/StoreSalesRow.php`: `bool $isLate` — "The Store is Late at the period's Reference Time".
- Owner: `resources/views/livewire/monitoring/summary.blade.php`.
- Scope and affected surfaces: the comparison card only at store level (`$this->regionId() !== null`). Region rows (`RegionSalesRow`) have no `isLate`; the design shows deltas for every region row, so region level stays as is.
- Uncertainty: with the delta omitted, the row's delta slot is blank. The bar-list delta slot accepts only numbers, so this plan does not add a "belum lengkap" text there (that would need a new bar-list capability, which the evidence does not require).

## Design decision

Ringkasan's rule, set by the design and the store table, is that a Late Store's comparison is not shown because today's figure is incomplete. The store-level bar-list follows the same rule: a Late Store row gets no delta. The bar and the value stay, since the table also keeps the "Penjualan hari ini" amount.

## Reuse

- `x-nb.bar-list` as is: a `null` `delta` renders an empty delta slot while keeping column alignment (`$hasDeltas` stays true when other rows have deltas).
- Exemplar: the `$row->isLate` branch in the store table, `resources/views/livewire/monitoring/summary.blade.php` lines ~247–251.

## Changes

1. `resources/views/livewire/monitoring/summary.blade.php`
   - Change: in the comparison card's bar-list `:items` mapping (near line 155), set `'delta' => ($row->isLate ?? false) ? null : $row->comparison?->netSalesChangePercent()`. `$row` is a `RegionSalesRow` at region level (no `isLate` property, so the delta is unchanged there) and a `StoreSalesRow` at store level. Using an explicit `$this->regionId() !== null && $row->isLate` instead of `?? false` is equally fine and more explicit; choose one.
   - Preserve: `label`, `value`, `display` and `marker` for every row; region-level deltas; the store table.
   - Verify: with a Region chosen and one Late Store, that Store's bar-list row shows its amount and average marker but no "▲/▼ %"; the table still shows "belum lengkap"; non-Late Stores keep their deltas.

## Scope

- Inherit: the comparison card at store level on `/dashboard`.
- Verify: the comparison card at region level (deltas unchanged); the store table (unchanged).
- Exclude: the Penjualan page (`sales.blade.php`), which shows deltas for Late Stores in its own tables; KPI tiles; `x-nb.bar-list` internals.

## Validation

- Product: a regional manager on Ringkasan for their Region never sees a percentage change for a Store the page elsewhere calls "belum lengkap".
- Interface: `/dashboard?region={id}` with 0, 1 and all Stores Late; a Store manager's default view (`?region=&store=`), where the table marks the selected row; desktop and mobile widths.
- System: the rule mirrors the table's `isLate` branch; no new prop or component.
- Repository:
  - Add a Pest feature test following `tests/Feature/Monitoring/SalesDashboardAccessTest.php` (it already renders "over a Late Store") that opens Ringkasan for a Region with a Late Store that has a baseline, and asserts that Store's delta text does not appear in the rendered page while a non-Late Store's delta does. Assert visible text, not classes.
  - `php artisan test --compact tests/Feature/Monitoring` → all pass.
  - `vendor/bin/pint --dirty --format agent` → clean.

## Stop conditions

- Stop if `StoreSalesRow::$isLate` is renamed or its meaning changes.
- Stop if the store table no longer replaces the delta with "belum lengkap" for Late Stores; the rule this plan follows would then be gone.
- Stop if product asks for "belum lengkap" text in the bar-list as well; that widens scope to an `x-nb.bar-list` change.

## Design documentation

- After acceptance and validation: none.
