# #2: Spec: Nabita Design System — tokens, components, app shell & showcase

## Problem Statement

Sentosa Mart's back office is about to get a monitoring module: Ringkasan, Penjualan, Stok, Member, Laporan, Alert, Status data toko and Akses modul. The design team delivered it as 18 screens built on a design language called **Nabita**. The app today is still the unchanged Laravel starter kit:

- dark mode is forced on, and the font is Instrument Sans
- the UI is Flux zinc styling with English copy
- the layout is a generic sidebar

None of Nabita's tokens or components exist in the codebase. If developers start building module screens now, every screen will hand-copy colors, spacing, KPI tiles, charts and tables. The design export already shows this drift: screens 01–07 restyle cards, buttons and KPI tiles inline, while the other screens use the shared `nb-*` classes. The result would be an inconsistent UI that is expensive to change.

Users are store managers, regional managers and head-office staff who read numbers in Indonesian formats. They need a consistent, legible, Indonesian-language interface that also works on a phone.

## Solution

Build the Nabita Design System inside this app, as a foundation layer and a component library that every module screen will be built from:

- **Foundation**:
  - Nabita's design tokens (color, type, radius, shadow) exposed as Tailwind v4 theme tokens
  - Inter as the app font, light-only theme, Indonesian locale and WIB time zone
  - one formatter for Rupiah, numbers, deltas, times and dates
- **Components**: anonymous Blade components under the `x-nb.*` namespace, covering primitives, patterns, CSS-only charts and the app shell (sidebar and topbar).
- **Showcase**: a local-only page at `/design-system` that renders every component in every variant and state. It serves as the living docs and as the visual regression check against the design.
- **Restyle**: the existing auth and settings pages move to Nabita components with Indonesian copy, so the app looks the same everywhere from day one.

The 18 module screens are **not** part of this spec. They become separate tickets built on top of this.

## User Stories

### Foundation and look

1. As a back-office user, I want the app to use Sentosa Mart's teal brand, the Inter font and a clean light theme, so that it looks like our product and not a framework demo.
2. As a back-office user, I want every page to use the same colors, spacing, radii and shadows, so that the interface feels consistent and trustworthy.
3. As a back-office user, I want status colors to mean the same thing everywhere (positive, warning, negative, info), so that I can read a page's health at a glance.
4. As a back-office user, I want headings, body text, captions and labels on one consistent type scale, so that I can scan pages quickly.
5. As a back-office user, I want the Sentosa Mart logo (round mark with the yellow dot) in the sidebar and as the browser favicon, so that I recognize the app.
6. As a back-office user, I want the app to stay in a light theme, so that I'm not given a dark mode the design doesn't support.

### Indonesian formatting

7. As a store manager, I want full Rupiah amounts like "Rp21.400.000", so that exact figures are unambiguous.
8. As a regional manager, I want large amounts shortened like "Rp4,82 M" and "Rp61,8 jt", so that KPI tiles stay readable.
9. As a back-office user, I want large counts shortened like "59,1 rb", so that dense tables and tiles don't overflow.
10. As a back-office user, I want changes shown as "▲ 3,1%", "▼ 24,0%" or "▲ 0,9 poin", colored by direction, so that I can tell good from bad instantly.
11. As a back-office user, I want times shown as "23.45 WIB", so that I know which time zone the data uses.
12. As a back-office user, I want dates shown as "12 Des 2026" or "Sabtu, 12 Desember 2026", so that dates read naturally in Indonesian.
13. As a back-office user, I want the whole interface, including login and settings, in Indonesian, so that the language never switches between pages.

### App shell and navigation

14. As a back-office user, I want a persistent sidebar with the logo, my navigation and the "Semua angka dalam Rupiah. Zona waktu WIB." note, so that I always know where I am and how to read the numbers.
15. As a back-office user, I want the current page highlighted in the sidebar, so that I keep my bearings.
16. As a back-office user, I want collapsible navigation groups (such as Monitoring) with count pills, so that I can see sections and pending counts at a glance.
17. As a back-office user, I want only working pages in the sidebar, so that I never click a dead link.
18. As a store manager on my phone, I want the sidebar to become a drawer opened from the topbar, so that the content uses the full screen width.
19. As a back-office user, I want a topbar with a breadcrumb, so that I know the section and the page I'm on.
20. As a back-office user, I want my initials avatar, name and role in the topbar, opening a menu with Pengaturan and Keluar, so that I can reach my settings or sign out from any page.
21. As a visitor opening the app's root URL, I want to land on the dashboard (or the login page if I'm signed out), so that I never see a framework welcome page.

### Primitives

22. As a back-office user, I want primary, secondary, tertiary, link and danger buttons in small, medium and large sizes, plus icon-only buttons, so that the importance of each action is obvious.
23. As a back-office user, I want disabled buttons to look clearly inactive, so that I don't try to use them.
24. As a back-office user, I want segmented controls for switching between options (such as a schedule frequency), so that the selected option is obvious.
25. As a back-office user, I want form fields with a label, a required marker, help text, and error or success messages, so that I know what to enter and what went wrong.
26. As a back-office user, I want text inputs with an optional leading icon (such as search), so that the purpose of a field is clear.
27. As a back-office user, I want styled native selects for region, store and period, so that filters are quick and work with the keyboard and on mobile.
28. As a back-office user, I want checkboxes, radios, radio cards and toggles that look consistent, so that settings and forms are easy to scan.
29. As a back-office user, I want badges in neutral, brand, positive, warning, negative and info tones, so that statuses stand out in tables.
30. As a back-office user, I want inline alerts in four tones with a title and body, so that success, warnings and errors are explained right where they happen.
31. As a back-office user, I want content grouped in cards, so that each page has a clear structure.
32. As a back-office user, I want tables with right-aligned, tabular numbers, horizontal scrolling on small screens and a highlighted selected row, so that I can compare figures reliably.
33. As a back-office user, I want underline tabs to switch between related tables, so that I can move between views without leaving the page.
34. As a back-office user, I want filter chips that show which filter is active, so that I can narrow a list quickly.
35. As a back-office user, I want initials avatars in two sizes, so that people are recognizable without photos.
36. As a back-office user, I want a breadcrumb for drill-downs (Semua wilayah › Wilayah › Toko), so that I can go back up a level.
37. As a back-office user, I want dialogs (such as export) with a dimmed backdrop, keyboard focus kept inside, and Batal and confirm actions, so that I can finish focused tasks safely.
38. As a back-office user, I want visible keyboard focus rings on all interactive elements, so that I can use the app without a mouse.

### Patterns and charts

39. As a regional manager, I want KPI tiles with a label, a value, a delta and an optional sparkline, so that I see performance and trend in one glance.
40. As a store manager, I want "Perlu tindakan" action tiles with tinted backgrounds, a large number and a link, so that urgent issues stand out.
41. As a back-office user, I want a data-freshness pill showing when data was last updated, so that I know whether the numbers are current.
42. As a back-office user, I want page headers with a title, a meta line and actions on the right, so that every page starts the same way.
43. As a regional manager, I want a vertical bar chart with a dashed average line and gridlines, so that I can spot hours above or below normal.
44. As a regional manager, I want grouped bars (today vs average), so that I can compare against the baseline.
45. As a back-office user, I want horizontal bar lists (by category or region) with an optional target marker, so that I can rank items quickly.
46. As a back-office user, I want 100% stacked bars (member vs non-member), so that I can see proportions.
47. As a back-office user, I want mini sparklines where the current hour is striped as "Jam berjalan", so that I know the latest bar isn't final.
48. As a back-office user, I want freshness bars in positive or warning color, so that I can see how complete each store's data is.
49. As a back-office user, I want chart legends with color swatches, so that I know which series is which.
50. As a back-office user, I want charts to load as fast as the rest of the page with no extra scripts, so that dashboards feel instant.

### States

51. As a back-office user, I want static skeleton placeholders while content loads, so that the layout doesn't jump.
52. As a back-office user, I want empty states with an icon, a short explanation and an optional action, so that "no data" never looks like a bug.
53. As a back-office user, I want error states with a retry action, so that I can recover from a failed load.
54. As a back-office user, I want screen readers to announce loading and status changes, so that the app is usable with assistive technology.

### Restyled starter-kit pages

55. As a user signing in, I want the login, register, forgot-password, reset-password, confirm-password and two-factor pages in Nabita style and Indonesian, so that the first screen I see matches the app.
56. As a user, I want the profile and security settings pages in Nabita style and Indonesian, so that settings feel part of the same product.
57. As a user, I want everything that worked before (login, registration, 2FA, passkeys, profile updates, account deletion) to keep working the same way, so that the restyle doesn't break my account.

### Developers

58. As a developer, I want one `x-nb.*` component for each Nabita element, so that I build module screens by composing components instead of copying styles.
59. As a developer, I want components to pass through attributes (`wire:model`, `wire:click`, `disabled`, extra classes), so that they work with Livewire and Alpine without wrappers.
60. As a developer, I want tabs, chips and segmented controls to be presentational with external state, so that I can use either Livewire properties or Alpine for state.
61. As a developer, I want Tailwind utilities named after Nabita tokens (`bg-surface-*`, `text-content-*`, `border-stroke-*`, `text-heading-md`, `rounded-button`), so that the design spec translates directly into code.
62. As a developer, I want a local-only `/design-system` page showing every component and variant (including the full sidebar menu with dummy data), so that I can check visual fidelity and copy usage examples.
63. As a developer, I want `x-nb.icon` with the design's Tabler icons, so that icons match the design's stroke and size without a new dependency.
64. As a developer, I want one formatter for all Indonesian number and date formats, so that formatting never drifts between screens.
65. As a developer, I want the sidebar menu defined in one place with an optional per-item visibility rule, so that new modules and future role-based menus only touch one spot.
66. As a developer, I want heavy-use presentational components compiled with Blaze, so that tables and dashboards with hundreds of components stay fast.
67. As a developer, I want the design-system decisions recorded in an ADR, so that future contributors know why we did not simply theme Flux.

## Implementation Decisions

### Architecture

- Nabita lives inside this app: Blade components in an `nb` component namespace, and tokens in the main stylesheet. It is not extracted into a package; that can happen later if another project needs it.
- **Hybrid Flux.** We build every visual primitive ourselves. Flux stays only for behavior-heavy pieces (modal and dropdown, for focus trapping and accessibility), restyled through tokens.
  - Reason: the free edition of Flux lacks table, tabs, card, chart and date picker.
  - Reason: Nabita's specs (40px buttons, 7px button radius, its own focus ring) conflict with Flux's styling.
- **Styling with Tailwind utilities.** Components use Tailwind utilities that reference tokens. The `nb-*` CSS from the design is translated once, not copied in, so there is one styling system. Consumers can override styles with attribute class merging.
- **Anonymous Blade components** (`@props`), following the repo's existing convention. Every component forwards `$attributes`.
- **Blaze** is enabled on purely presentational components (badge, icon, chart parts, table cells, KPI tile). It is not used on components that use `@aware` or render `flux:` components.

### Tokens (Tailwind v4 `@theme`)

| Nabita | Theme token | Example utility |
|---|---|---|
| `brand-50…900` | `--color-brand-*` | `bg-brand-600` |
| `neutral-25…1000` | override `--color-neutral-*`; map `--color-zinc-*` to the same values so leftover Flux parts match | `text-neutral-500` |
| `bg-primary/secondary/tertiary/overlay/brand/brand-hover/brand-subtle` | `--color-surface-*` (renamed so we don't get `bg-bg-*`) | `bg-surface-secondary` |
| `content-primary/secondary/tertiary/brand/on-brand` | `--color-content-*` | `text-content-secondary` |
| `stroke-primary/secondary/focus` | `--color-stroke-*` | `border-stroke-primary` |
| `positive/warning/negative-bg/fg/solid`, `info-bg/fg` | same names | `bg-negative-bg text-negative-fg` |
| `text-display-lg … text-button` | `--text-*` with line height and font weight | `text-heading-md` |
| (new) | `text-micro`: 500 11px/14px, for chart axis labels only | `text-micro` |
| radius `sm 2 / base 4 / md 6 / button 7 / lg 8 / xl 12 / full` | override `--radius-*` (`rounded-sm` becomes 2px) | `rounded-button` |
| shadow `sm/md/lg/xl` | override `--shadow-*` with Nabita's values | `shadow-xl` |
| space `1…12` | already equal to Tailwind's default 4px `--spacing`; no new tokens | `p-4` |
| logo yellow `#f2a900` | `--color-brand-accent` | logo only |

- `--color-accent` (Flux) points to brand.
- Tailwind's default palette stays available, but components and screens use tokens only.

### Reconciling the design

- When screens disagree, the `nb-*` version is the reference (screens 00, 08, 09, 11–15). For example, KPI values are 24px, not the 30px inline version from screens 01–07.
- Off-scale values snap to tokens:
  - gaps of 10 and 14px become 8, 12 or 16px; 18px becomes 16 or 20px
  - 6px stays, since Nabita's own field gap uses it
  - 18 and 20px font sizes become heading-md or heading-xl
  - 11px exists only as `text-micro`, for axis labels

### Foundation modules

- **Theme**:
  - light-only: remove the forced dark class, all `dark:` variants and the Appearance settings page and route
  - the font changes from Instrument Sans to Inter (400/500/600/700) through the existing Bunny font loading in the Vite config
- **Locale**: the app locale is `id` and the timezone is `Asia/Jakarta`. Starter-kit copy is translated through the Indonesian JSON translation file.
- **Format** (a support class). This is its interface:
  - `rupiah(int|float)` → "Rp21.400.000" (no space after Rp, dot as thousands separator)
  - `rupiahShort(int|float)` → "Rp4,82 M" / "Rp61,8 jt" / "Rp412 rb"
  - `compact(int|float)` → "59,1 rb"
  - `delta(float, unit: percent|points)` → "▲ 3,1%" / "▼ 24,0%" / "▲ 0,9 poin", and also exposes the direction (up, down or flat) so components can pick the tone
  - `time(DateTimeInterface)` → "23.45 WIB"
  - `date(DateTimeInterface, long: bool)` → "12 Des 2026" / "Sabtu, 12 Desember 2026"

  Laravel's `Number::currency` is not used, because it inserts a space after "Rp".
- **Icon component**: inline Tabler SVGs (MIT), 24×24, stroke 1.8, `currentColor`. It starts with the 15 icons the design uses:
  - home, chart-line, building-store, tag, user, chevron-down
  - alert-triangle, file, file-x, lock, alert-circle, database, bell, search, check

  More icons are added as needed. No icon package dependency.
- **Logo component**: the round mark with the yellow dot, as used in the sidebar, PDF and email. It replaces the starter-kit app logo and the favicon. Logo options A/B/C from screen 04 are ignored for now.

### Component inventory (`x-nb.*`)

- **Primitives**:
  - Actions: `button` (variants primary, secondary, tertiary, link, danger; sizes sm, md, lg; icon-only) and `button-group` (segmented, `aria-pressed`).
  - Form: `field` (label, required marker, help, error and success), `input` (leading-icon slot; error and success states), `select` (native, styled), `checkbox`, `radio`, `radio-card` and `toggle`.
  - Display: `badge` (neutral, brand, positive, warning, negative, info), `alert` (info, positive, warning, negative; title and body; `role=status` or `role=alert`) and `card`.
  - Table: `table` (scroll wrap with min-width, numeric cells, selected row).
  - Navigation and the rest:
    - `tabs` (underline, `role=tablist`) and `chip` (filter pill, `aria-pressed`)
    - `avatar` (initials, 32 and 40px) and `breadcrumb`
    - `modal` (wraps Flux's modal, restyled: overlay token, radius xl, shadow xl, max width ~440)
    - `skeleton` (static, `aria-busy`) and `empty-state` (44px icon circle, title, text, optional action; also used for errors with a retry action)
- **Patterns**:
  - `kpi-tile`: label, value, optional delta; the tone comes from the delta direction; optional sparkline slot.
  - `action-tile`: tinted negative, warning or info background, large number, text, link.
  - `freshness-pill`: green dot with the last-updated time.
  - `page-header`: h1 24/32/700, meta line, actions slot.
- **Charts** (server-rendered CSS `div`s, no JS library):
  - `bar-chart`: vertical bars scaled to the maximum value, dashed average line, gridlines, `text-micro` axis labels.
  - `grouped-bar-chart`: brand vs neutral-300, for today vs average.
  - `bar-list`: horizontal bars on a tertiary track, optional dashed marker.
  - `stacked-bar`: 100%.
  - `sparkline`: mini bars at brand 0.35 opacity; the final bar can be striped as "in progress".
  - `freshness-bar`: positive or warning solid.
  - `legend`: 10px swatches.

  Charts take plain arrays of values and labels. Scaling (percent of the maximum, average-line position) happens inside the component. Charts expose an accessible text alternative (a label or summary).
- **Shell**:
  - `sidebar`:
    - logo and "Back office"
    - items with icon, active state through `aria-current` and the current route, optional count pill, and collapsible groups
    - footer note
    - an optional visibility rule per item (no role logic yet)
  - Responsive sidebar: at `lg` and above it is persistent. Below `lg` it becomes an off-canvas drawer (Alpine) opened from a hamburger in the topbar. This drawer is not in the design and is kept minimal.
  - `topbar`: 64px, breadcrumb, optional freshness-pill slot, and the user block (initials avatar, name, optional role) as the trigger for a restyled Flux dropdown with **Pengaturan** (link to settings) and **Keluar** (logout).
  - `app` layout: replaces the starter-kit sidebar layout. Content has a max width of 1240px, 24px padding and 16px gaps, matching the design.
- **Interaction contract**: tabs, chips and segmented controls hold no state of their own. Selection comes from outside (`wire:model` or Alpine `x-model`) through forwarded attributes.
- **Accessibility baseline**:
  - focus ring of 2px in `stroke-focus` with a 2px surface offset on every interactive element
  - correct ARIA roles and states as listed above
  - the modal traps focus (Flux)
  - native controls wherever the design uses them

### Navigation, routes and cleanup

- The sidebar menu is defined in one place. Only routes that exist appear: Beranda → dashboard. Module items are added when each module ships.
- `/` redirects to `dashboard`; the auth middleware then sends guests to login.
- **Showcase**: a `/design-system` route, registered only in the `local` environment. It is a plain Blade page with one section per component showing every variant and state, the full design menu with dummy data, sample charts and states, and formatter examples.
- **Removed**:
  - the Appearance settings page and route
  - the starter-kit header layout, the custom Flux icon overrides and the placeholder pattern

  Each is removed only after confirming nothing references it.
- **Restyled**: login, register, forgot-password, reset-password, confirm-password, two-factor challenge, profile, security (including passkeys and 2FA), delete-user, and the settings layout and its navigation. Layouts and behavior stay the same; only the visuals change to `x-nb.*` and the copy is translated to Indonesian.

### Documentation

- One ADR, "0001 Nabita design system". It records hybrid Flux vs our own components, Tailwind utilities vs copying the `nb-*` CSS, the token mapping and renames, light-only mode, CSS charts with no library, and Nabita staying inside this app.
- The showcase page is the component documentation. No other markdown docs.

## Testing Decisions

- **What makes a good test here**: assert external behavior: HTTP responses, rendered text and ARIA state, formatted output. Do not assert Tailwind class strings, markup structure, or that a component "uses" another component. Pure styling and layout changes need no new tests and no snapshot tests.
- **Seam 1: HTTP feature tests** (existing seam; follow `DashboardTest` and the `Settings` tests for prior art, using Pest with factories and `actingAs`):
  - `/design-system` returns 200 in `local` and 404 in `production` and `testing`.
  - `/` redirects to `dashboard`. Guests then land on login.
  - The Appearance route no longer exists.
  - An authenticated dashboard renders the shell: Beranda in the sidebar marked `aria-current="page"`, and Pengaturan and Keluar in the user menu.
  - The auth and settings pages render with their Indonesian copy.
  - All existing Auth and Settings tests stay green. They prove the restyle didn't break login, registration, password reset, confirmation, 2FA, passkeys, profile updates or account deletion. Selectors those tests rely on (such as `data-test` attributes) are preserved.
- **Seam 2: `Format` unit tests** (new seam; pure functions, in the Unit suite):
  - every method with representative values: thousands separators, miliar/juta/ribu thresholds, rounding to 1–2 decimals with a decimal comma
  - zero, negative values and the Unicode minus where applicable
  - delta direction and sign for percent and points; flat (0)
  - time-zone conversion to WIB from a UTC input; Indonesian month and day names in both date lengths
- **Seam 3: component rendering through `$this->blade()`**, only for components with real logic:
  - **Bar charts**: heights are proportional to the maximum value; the average line sits at the correct position; there's no division by zero with empty or all-zero data; the accessible label is present.
  - **`kpi-tile`**: a positive delta renders ▲ with the positive tone, a negative delta renders ▼ with the negative tone, and the delta is omitted when none is given.
  - **`sidebar`**: the item for the current route gets `aria-current`; items whose visibility rule fails are not rendered; count pills render.
- Run the narrowest affected tests per slice with `php artisan test --compact`, and run Pint on changed PHP files.

## Out of Scope

- The 18 module screens: Ringkasan, Penjualan and drill-down, Stok, Member, Laporan, Jadwal laporan, Alert, Status data toko, Akses modul (Pengguna), regional and store manager views, Akses ditolak. Each becomes its own ticket built on these components.
- PDF reports (they need a renderer dependency) and email templates (they need table-based, email-client-safe HTML). Separate tickets; they will reuse the tokens and the formatter.
- Dark mode. The tokens stay semantic so it can be added later by overriding variables.
- Roles and permissions, and role-based menu logic. Only the per-item visibility hook is provided.
- Real data for the freshness pill, count pills or any KPI.
- Date-range pickers, searchable pickers, toasts, drawers (other than the mobile sidebar) and pagination. The design has none.
- Logo options A/B/C from the logo screen.
- Extracting Nabita into a reusable package.

## Further Notes

- The source of truth is the design export "UI modul monitoring Sentosa Mart" (18 screens; Nabita tokens and `nb-*` component CSS embedded). It is not in the repo; whoever implements a slice needs it locally for visual comparison.
- Suggested slice order for tickets: foundation (tokens, font, light-only, locale, Format, icon, logo) → primitives → patterns and charts → shell and navigation → states → showcase → starter-kit restyle and cleanup. The showcase can grow with each slice instead of landing at the end.
- Text sizes in the design are inline px values and don't reference the `--text-*` tokens. When translating, map them to the type scale as described above, rather than using arbitrary values.
- Flux free is kept for modal and dropdown. If Flux Pro is ever bought, revisit only those two wrappers.

