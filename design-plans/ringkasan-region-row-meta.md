# Ringkasan: region rows show "N toko · RpX per toko" under the region name

Written against: ee04e8f

## Evidence chain

- Surface: `/dashboard` with no location chosen, card "Penjualan per wilayah" (`x-nb.bar-list`) in `resources/views/livewire/monitoring/summary.blade.php`.
- Problem: each region row shows only the region name; the design shows a meta line with the region's Store count and its sales per Store under the name.
- Design evidence:
  - Design screen `docs/design/nabita/screens/00-ringkasan.html`, card "Penjualan per wilayah": every row's label is `<span style="display:flex;flex-direction:column;min-width:0"><span>Jabodetabek</span><span class="nb-meta">48 toko · Rp40,4 jt per toko</span></span>`. Ticket #29 builds Ringkasan "from the Nabita designs".
  - `app/Services/Reads/RegionSalesRow.php`: `storeCount` and `netSalesPerStore(): ?int` — "Net Sales per connected Store ("Rp40,4 jt per toko"), whole Rupiah; null without one." The method is never called anywhere in `app/` or `resources/`.
  - `resources/views/components/nb/bar-list.blade.php`: item shape `[label, value, display?, marker?, delta?]`; the label renders as a single truncated `<span>` with no way to add a meta line.
- Owner: `resources/views/components/nb/bar-list.blade.php` (Nabita primitive, needs an optional per-item meta) and `resources/views/livewire/monitoring/summary.blade.php` (passes it).
- Scope and affected surfaces: `x-nb.bar-list` consumers are `summary.blade.php` and the showcase `resources/views/design-system/sections/charts.blade.php`; only the region-level comparison on `/dashboard` passes the new meta.
- Uncertainty: `netSalesPerStore()` is `null` when a region has no connected Store. The design shows no such case. This plan then shows only "N toko" rather than inventing a value; confirm if product wants something else.

## Design decision

Give `x-nb.bar-list` an optional per-item `meta` string, rendered as an `x-nb.meta` line under the label (the design's `nb-meta`), and pass the region's "N toko · RpX per toko" from Ringkasan. This uses the read the backend already provides for this text and matches the design's region row. Store-level rows get no meta: the design does not define one.

## Reuse

- `x-nb.meta` (`resources/views/components/nb/meta.blade.php`: `block text-caption text-content-tertiary`) — the design's `.nb-meta` (12/16, content-tertiary).
- `App\Support\Format::integer()` and `Format::rupiahShort()` for the numbers.
- Exemplar of a name-plus-meta stack: the store table's header cell in `summary.blade.php` (name, then `<x-nb.meta class="font-normal">`).
- Not a new primitive: an optional key on the existing `x-nb.bar-list` item array. Rows without `meta` render exactly as today.

## Changes

1. `resources/views/components/nb/bar-list.blade.php`
   - Change:
     - Document the new key in the top comment: `meta?: string (a caption line under the label)`.
     - Replace the label `<span class="truncate text-content-primary" title="…">` with a `flex min-w-0 flex-col` wrapper when `$item['meta']` is set: the existing truncated label span, then `<x-nb.meta class="truncate">{{ $item['meta'] }}</x-nb.meta>`. Without `meta`, keep the current single span unchanged.
     - Keep `items-center` on the grid so the bar and value stay vertically centered on the two-line label.
     - Include the meta in the sr-only `<th scope="row">` text, e.g. `{{ $item['label'] }}{{ isset($item['meta']) ? ', '.$item['meta'] : '' }}`, so the text alternative carries the same information.
   - Preserve: the `@blaze` directive, the grid columns, bar, marker and delta rendering, the empty state, and rows without `meta`.
   - Verify: an item with `meta` renders the caption under its label; items without it render as before.
2. `resources/views/livewire/monitoring/summary.blade.php`
   - Change: in the comparison card's bar-list `:items` mapping (near line 150), add `'meta'` only at region level (`$this->regionId() === null`): `Format::integer($row->storeCount).' toko'.($row->netSalesPerStore() === null ? '' : ' · '.Format::rupiahShort($row->netSalesPerStore()).' per toko')`. At store level, do not set `meta`.
   - Preserve: the other item keys and the card's legend and link.
   - Verify: region rows read like "Jabodetabek / 48 toko · Rp40,4 jt per toko".
3. `resources/views/design-system/sections/charts.blade.php`
   - Change: add `meta` to the items of one bar-list example (e.g. a region list), so the showcase documents the variant.
   - Verify: `/design-system` (local) shows the meta line.

## Scope

- Inherit: the region-level comparison on `/dashboard`; the showcase example.
- Verify: the other showcase bar-lists and the store-level comparison render unchanged.
- Exclude: the Penjualan page (its region view is a `flux:table` with its own "Toko" column); `x-nb.bar-chart` and the other charts.

## Validation

- Product: a head-office user on Ringkasan sees each region's size and its sales per Store, so a large region with weak per-Store sales stands out.
- Interface: `/dashboard` with no location; long region names (label truncates; meta truncates independently); a region with no connected Store ("N toko" only); desktop and mobile widths (the label column is `fit-content(10rem)`).
- System: `x-nb.meta` is reused; no parallel caption style is introduced; rows without `meta` are unchanged.
- Repository:
  - Add a case to `describe('bar list', ...)` in `tests/Feature/Components/ChartsTest.php`: an item with `meta` renders the meta text, and an item without `meta` does not render extra text. Assert text, not classes.
  - `php artisan test --compact tests/Feature/Components/ChartsTest.php tests/Feature/Monitoring` → all pass.
  - `vendor/bin/pint --dirty --format agent` → clean.

## Stop conditions

- Stop if `RegionSalesRow::netSalesPerStore()` or `storeCount` change meaning (e.g. counting all Stores instead of connected ones for the per-Store figure).
- Stop if the two-line label breaks `@blaze` compilation of `x-nb.bar-list` (it would then need `x-nb.meta` replaced with its inline classes).
- Stop if product wants a meta line for store rows too; that needs a decision on its content.

## Design documentation

- After acceptance and validation: the `/design-system` showcase example added in change 3 documents the `meta` item key; no other docs.
