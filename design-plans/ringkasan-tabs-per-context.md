# Ringkasan shows its details in four tabs, one Livewire component per tab

Written against: 71a18af (branch `ui/ringkasan-and-fluid-layout`)

## Evidence chain

- Surface: `/dashboard` (route `dashboard`, `Route::livewire('dashboard', Summary::class)` in `routes/web.php`), rendered by `app/Livewire/Monitoring/Summary.php` and `resources/views/livewire/monitoring/summary.blade.php`.
- Problem: the user reported that Ringkasan shows too much at once. Every detail section is stacked on one scroll below the KPI tiles:
  - "Penjualan per jam";
  - the comparison card "Penjualan per wilayah" / "Penjualan per toko di {Region}";
  - "Produk terlaris hari ini";
  - "Alert terbaru";
  - the "Toko hari ini" / "Toko di {Region}" table.

  They asked to split the page into tabs by context, each tab in its own file.
- Decisions made by the user (2026-12-19):
  - The page header, the "Data belum lengkap" alert and the 4 KPI tiles stay above the tabs.
  - There are four tabs: Per jam · Wilayah & toko (comparison card and store table) · Produk terlaris · Alert terbaru.
  - Each tab is its own Livewire component (class and view) that reads only its own data.
- Design evidence:
  - `docs/design/nabita/screens/00-ringkasan.html` lays Ringkasan out as one scroll with no tabs. This change departs from it on purpose, at the user's request (see Design documentation).
  - The tab pattern already exists on Stok: `x-nb.tabs` in an `x-nb.card`, the tab kept in the URL, and only the active tab's data read.
- Owner: `app/Livewire/Monitoring/Summary.php`, `resources/views/livewire/monitoring/summary.blade.php`.
- Scope and affected surfaces:
  - `/dashboard` at every location level: all Regions, `?region={id}`, and `?region={id}&store={id}`.
  - Every Role (all have `view-monitoring`).
  - The tests listed under Changes.
- Uncertainty:
  - Child components get their own Livewire update requests, for example pagination of the store table. Confirm that the `auth` and `can:view-monitoring` middleware of the `dashboard` route also guard those requests (Livewire persistent middleware).
  - See Stop conditions.

## Design decision

Ringkasan keeps its at-a-glance layer on top: the page header with freshness and actions, the location breadcrumb, the late-data alert and the four KPI tiles. Everything below becomes one `x-nb.card` holding `x-nb.tabs` and a tab panel, exactly like Stok. Each tab panel renders one child Livewire component, and that component reads only its own data. Opening Ringkasan then runs the summary and KPI reads plus one tab's reads, instead of all of them.

Tabs, in this order. The URL key is the value of `?tab=`:

| URL key | Label | Content (moved unchanged from `summary.blade.php`) | Component |
| --- | --- | --- | --- |
| `hourly` (default, left out of the URL) | Per jam | "Penjualan per jam" card body: legend and `x-nb.bar-chart` | `App\Livewire\Monitoring\Summary\HourlyTab` |
| `locations` | Wilayah & toko | Comparison card: bar list, legend, and the "Bandingkan wilayah" / "Bandingkan toko" link to Penjualan. Store table: export buttons, `flux:table` and `x-nb.pagination` | `App\Livewire\Monitoring\Summary\LocationsTab` |
| `products` | Produk terlaris | "Produk terlaris hari ini" list | `App\Livewire\Monitoring\Summary\ProductsTab` |
| `alerts` | Alert terbaru | "Alert terbaru" list and its link to Alert | `App\Livewire\Monitoring\Summary\AlertsTab` |

The section titles that become tab labels are not repeated as card titles inside the panel. Inside the Wilayah & toko panel, the two former cards stay two blocks with their own headings, because they are two views of the same context.

## Reuse

- `x-nb.tabs` and `x-nb.tabs.tab` (`resources/views/components/nb/tabs/`), bound with `wire:model.live="tab"`.
- `x-nb.card`, `x-nb.legend`, `x-nb.bar-chart`, `x-nb.bar-list`, `flux:table`, `x-nb.pagination`, `x-monitoring.export-buttons`, `x-monitoring.data-badge`, `x-nb.empty-state`: all moved as they are.
- `App\Livewire\Concerns\PaginatesRows`: the store table keeps its `storesPage` paging, now in `LocationsTab`.
- `App\Livewire\Concerns\OffersExports`: `exportLinks()` for the store table's buttons, now in `LocationsTab`.
- Exemplar for tabs: `app/Livewire/Monitoring/Stock.php` and `resources/views/livewire/monitoring/stock.blade.php`:
  - `public const array TABS`;
  - `#[Url] public string $tab`;
  - `mount()` and `updatedTab()` fall back on an unknown tab;
  - `otherFilters()` keeps the tab in drill-down links;
  - the `<x-nb.tabs>` block inside `<x-nb.card>` with `role="tabpanel"`.
- Exemplar for a nested component with locked props:
  - `resources/views/livewire/settings/security.blade.php` (`<livewire:settings.two-factor.recovery-codes :$requiresConfirmation />`);
  - `app/Livewire/Settings/TwoFactor/RecoveryCodes.php` (`#[Locked]`).

No new primitive is needed.

## Changes

1. `app/Livewire/Monitoring/Summary.php`
   - Change:
     - Add `public const array TABS = ['hourly' => 'Per jam', 'locations' => 'Wilayah & toko', 'products' => 'Produk terlaris', 'alerts' => 'Alert terbaru'];`.
     - Add `#[Url(history: true, except: 'hourly')] public string $tab = 'hourly';`.
     - In `mount()`, after `applyDefaultLocation()`, fall back to `hourly` on an unknown tab. Add `updatedTab()` doing the same, as Stock does.
     - Override `otherFilters()` to return `['tab' => $this->tab]` when the tab is not `hourly`, so `locationTrail()` and `locationUrl()` keep the open tab.
     - `figures()` keeps only `summary` and `days`. Remove the `hours`, `regions`, `stores`, `products` and `alerts` reads and their `use` lines. The array shape becomes `array{summary: SalesSummaryData, days: array<string, SalesFigures>}|array{summary: SalesSummaryData}`.
     - Move `LATEST_ALERTS` and `LATEST_ALERT_DAYS` to `AlertsTab`.
     - Drop `PaginatesRows` from Summary, since it no longer pages a table.
     - Update the class docblock to describe the tabs.
   - Preserve:
     - `FiltersByLocation` and its default location.
     - The `QueryException` fallback to the "Data penjualan gagal dimuat" card.
     - Title and breadcrumbs.
   - Verify: `/dashboard?tab=x` opens on Per jam. `/dashboard?tab=alerts&region={id}` keeps both filters in the breadcrumb links.

2. `resources/views/livewire/monitoring/summary.blade.php`
   - Change:
     - Keep everything up to and including the KPI tile grid (lines 1–117 at 71a18af):
       - the header;
       - the breadcrumb;
       - the error and "no connected store" states;
       - the late alert;
       - the KPI tiles.
     - Replace everything after the KPI grid (the "Penjualan per jam" card through the "Toko hari ini" card) with one `<x-nb.card>` holding:
       - `<x-nb.tabs wire:model.live="tab" :value="$tab" aria-label="Rincian ringkasan">`, with one `<x-nb.tabs.tab :name :id="'tab-'.$name" aria-controls="panel-summary">` per `Summary::TABS` entry;
       - `<div id="panel-summary" role="tabpanel" aria-labelledby="tab-{{ $tab }}">`, which renders the active tab's component only, e.g. `<livewire:monitoring.summary.hourly-tab :region-id="$this->regionId()" :store-id="$this->storeId()" :wire:key="'summary-hourly-'.$this->regionId().'-'.$this->storeId()" />`.
     - Remove the `@php` variables that only the moved sections used: `$hours`, `$firstHour`, `$currentHour`, `$shownHours`, `$hasAverage`, `$comparisonRows`, `$hasComparisonMarker`, `$alertsTo`, `$alertsFrom`. Keep `$comparison`, `$days` and `$dayLabels` for the KPI tiles.
   - Preserve:
     - The KPI tiles, the late alert and the empty or error states, byte for byte.
     - The tabs render only in the `@else` branch, where connected Stores exist.
   - Verify:
     - Only the active tab's content is in the HTML.
     - Switching tabs updates `?tab=` and keeps `region` and `store`.

3. `app/Livewire/Monitoring/Summary/HourlyTab.php` and `resources/views/livewire/monitoring/summary/hourly-tab.blade.php` (new, `php artisan make:livewire Monitoring/Summary/HourlyTab --no-interaction`; match the class-based style of `app/Livewire/Monitoring/*`)
   - Change:
     - Props are `#[Locked] public ?int $regionId = null;` and `#[Locked] public ?int $storeId = null;`.
     - `render()` reads `SalesByHour::handle(CarbonImmutable::now(), $this->regionId, $this->storeId)`.
     - The view holds the moved "Penjualan per jam" legend and bar chart, with the `$shownHours`, `$hasAverage` and `$weekday` computations moved from the parent `@php` block.
     - On `QueryException`, report it and show the same `x-nb.empty-state` the parent uses ("Data penjualan gagal dimuat", "Coba lagi" via `$refresh`).
   - Preserve: the legend rule (average shown only when drawn) and the bar chart props as they are.
   - Verify: Per jam renders the 24-hour chart, and "Rata-rata {hari}" appears only when an average exists.

4. `app/Livewire/Monitoring/Summary/LocationsTab.php` and `resources/views/livewire/monitoring/summary/locations-tab.blade.php` (new)
   - Change:
     - Same locked props, plus `use OffersExports, PaginatesRows;`.
     - Read `SalesByRegion` (only when `regionId` is null) and `SalesByStore` for `SalesPeriod::today(now)`.
     - The view holds the moved comparison block:
       - its legend gated by `$hasComparisonMarker`;
       - the region `meta` line;
       - Late store rows without a delta;
       - the "Bandingkan wilayah" / "Bandingkan toko" link to `sales.index` with the same `region` and `store`.
     - It also holds the moved store table: export buttons, `paginateRows($stores, 'storesPage')` and `x-nb.pagination`.
     - Build drill-down hrefs the way `FiltersByLocation::locationUrl()` does, plus `'tab' => 'locations'`, so a drill-down stays on this tab. Resolve the selected Region's name for headings from `regionId`.
   - Preserve:
     - Every rule shipped in c5b229e (`design-plans/ringkasan-*.md`).
     - The `storesPage` paging and `?per=`.
   - Verify:
     - At all Regions the comparison shows Regions with "N toko · Rp… per toko".
     - At a Region it shows Stores, Late rows have no delta, and the table pages.

5. `app/Livewire/Monitoring/Summary/ProductsTab.php` and `resources/views/livewire/monitoring/summary/products-tab.blade.php` (new)
   - Change:
     - Same locked props.
     - Read `SalesByProduct::handle($today, $this->regionId, $this->storeId, limit: 5)`.
     - The view holds the moved "Produk terlaris hari ini" list, with `$place` as meta.
   - Preserve: the limit of 5 and the empty state.
   - Verify: the five best sellers for the location are listed.

6. `app/Livewire/Monitoring/Summary/AlertsTab.php` and `resources/views/livewire/monitoring/summary/alerts-tab.blade.php` (new)
   - Change:
     - Holds `LATEST_ALERTS = 5` and `LATEST_ALERT_DAYS = 7` (moved).
     - Reads `AlertHistory::paginate(...)->items()` as Summary did.
     - The view holds the moved "Alert terbaru" list, its meta "{N} hari terakhir, semua toko", and the "Semua alert" link to `alerts.index` with the same `from`/`to`.
   - Preserve: "semua toko". The latest Alerts stay unfiltered by location, as today.
   - Verify: the Alerts of the last 7 Business Days are listed, newest first.

7. Tests
   - `tests/Feature/Monitoring/SummaryComparisonTest.php`:
     - Open `/dashboard?region=…&tab=locations`, or test `LocationsTab` with `Livewire::test(LocationsTab::class, ['regionId' => …])`.
     - The `givenRowsOf()` proxy approach stays.
   - `tests/Feature/Monitoring/SalesDashboardAccessTest.php`: open Ringkasan on every tab at every level for every Role, as `StockPageAccessTest` does for its tabs.
   - New coverage, in the same file:
     - An unknown `?tab=` falls back to Per jam.
     - Only the active tab's component renders.
     - A drill-down link in Wilayah & toko keeps `tab=locations`.
   - `tests/Feature/Monitoring/TablePaginationTest.php` and the "Toko hari ini" pagination: point them at `LocationsTab` if they target Ringkasan.
   - Do not delete tests. Move their assertions to the tab that now renders the content.

## Scope

- Inherit: `/dashboard` for every Role and every location level.
- Verify:
  - `Sales` and `Stock`: they share `FiltersByLocation` but do not override `otherFilters()` for a tab here.
  - The KPI tiles and the late alert are unchanged.
  - Exports from the store table still download.
- Exclude:
  - Penjualan, Stok and other pages.
  - Any change to the reads (`SalesBy*`, `AlertHistory`).
  - Any visual restyle of the moved sections.
  - Lazy loading or placeholders, unless a tab measurably needs it.

## Validation

- Product: a manager opens Ringkasan and sees the KPI tiles first and Per jam below. Each other tab shows one context. A drill-down from Wilayah & toko keeps them on that tab.
- Interface:
  - `/dashboard` with each `tab` × {all Regions, a Region, a Store}.
  - `?tab=x` falls back to Per jam.
  - A location with no connected Store shows only the empty state, without tabs.
  - A read failure inside a tab shows the tab's error state while the KPI tiles stay.
  - Keyboard: arrow keys move between tabs (`x-nb.tabs`).
  - Viewports 390px and 1440px: the tab labels wrap without overflow.
- System:
  - No second tab pattern. Use `x-nb.tabs` as Stok does.
  - No copied read logic: each read lives in exactly one tab component.
- Repository:
  - `php artisan test --compact tests/Feature/Monitoring tests/Feature/DashboardTest.php tests/Feature/DesignSystemTest.php` → all pass.
  - `vendor/bin/pint --dirty --format agent` → passed.

## Stop conditions

- Stop if a child component's update request (e.g. `nextPage('storesPage')` in `LocationsTab`) is not guarded by the `dashboard` route's `auth` and `can:view-monitoring` middleware. Report it before adding any other guard.
- Stop if the location a user may see cannot be passed to the child as a locked id. For example, a manager's scope must be re-derived inside the child.
- Stop if any test needs deleting rather than moving.

## Design documentation

- After acceptance and validation, record in `docs/specs/nabita/00-spec.md` (Ringkasan) that Ringkasan departs from screen 00's single scroll, with the user's request of 2026-12-19 as the reason. Record the decision itself:
  - The KPI tiles and the late-data alert stay above four tabs: Per jam, Wilayah & toko, Produk terlaris, Alert terbaru.
  - The tab is kept in `?tab=`.
  - Each tab is a Livewire component reading only its own data.
- Do not edit `docs/design/nabita/screens/00-ringkasan.html`.
