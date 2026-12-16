# #11: Nabita app shell: sidebar, topbar, mobile drawer and app layout

## Parent

#2

## What to build

The Nabita app shell. After this ticket, signed-in users see the dashboard inside the Nabita sidebar and topbar on desktop and mobile, instead of the starter kit's Flux layout.

- `sidebar`:
  - logo and "Back office"
  - items with icon and active state (`aria-current`, taken from the current route), optional count pill, and collapsible groups with a rotating chevron
  - footer note "Semua angka dalam Rupiah. Zona waktu WIB."
  - an optional visibility rule per item (no role logic yet)
- The menu is defined in one place and shows only routes that exist: Beranda → dashboard.
- `topbar`: 64px, breadcrumb, optional freshness-pill slot, and the user block (initials avatar, name, optional role). The user block opens the restyled dropdown with **Pengaturan** (settings) and **Keluar** (logout).
- Mobile: below `lg` the sidebar becomes an off-canvas drawer opened by a hamburger in the topbar (Alpine, Escape and backdrop close it). At `lg` and above it is persistent.
- The new app layout replaces the starter-kit sidebar layout: content max width 1240px, 24px padding, 16px gaps. The dashboard uses `page-header`.
- `/` redirects to `dashboard`.
- Showcase section: the full design menu (Beranda, Toko dan wilayah, Katalog produk, Pengguna, and the Monitoring group with count pills) with dummy data, and the topbar with a freshness pill.

## Acceptance criteria

- [ ] Feature tests:
  - an authenticated dashboard shows the sidebar with Beranda marked `aria-current="page"`
  - the user menu contains Pengaturan and Keluar
  - `/` redirects to `dashboard`; guests end up on login
- [ ] `blade()` tests for the sidebar: the current-route item is active; items whose visibility rule fails are not rendered; count pills render
- [ ] The drawer works below `lg`; the layout matches the design at 1440px
- [ ] Existing Dashboard and Auth tests stay green; Pint runs clean



## Blocked by

#5, #7, #8, #9
