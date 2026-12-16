# 0001 Nabita design system

- Status: accepted
- Date: 2026-12-16
- Context: GitHub issue #2 (spec in `docs/specs/nabita/00-spec.md`), first implemented in #3

## Context

Sentosa Mart's back office is getting a monitoring module designed in a design language called **Nabita**: 18 screens, a set of design tokens and a small `nb-*` component stylesheet (`docs/design/nabita/`). The app was the unchanged Laravel Livewire starter kit: Flux UI (free edition) with zinc styling, forced dark mode, Instrument Sans and English copy.

Without a shared foundation, every module screen would copy colors, spacing, KPI tiles, charts and tables by hand. The design export already shows that drift between screens.

## Decision

### 1. Hybrid Flux: our own primitives, Flux only for behavior

We build every visual primitive ourselves as anonymous Blade components in the `x-nb.*` namespace (`resources/views/components/nb/`). Flux stays only for the behavior-heavy pieces, **modal** and **dropdown**, because they give us focus trapping, Escape handling and accessible popovers for free. We restyle them through tokens.

We did not simply theme Flux, because:

- the free edition has no table, tabs, card, chart or date picker, so a large part of Nabita would have to be built anyway;
- Nabita's specs (40px buttons, 7px button radius, its own focus ring, 8px field radius) conflict with Flux's built-in styling, and overriding Flux's internals is brittle across upgrades.

If Flux Pro is ever bought, only the modal and dropdown wrappers need to be revisited.

### 2. Tailwind utilities, not the `nb-*` CSS

Components are styled with Tailwind utilities that reference Nabita tokens. The `nb-*` CSS from the design is translated into those utilities once; it is not copied into the app. That keeps one styling system, lets consumers override styles through attribute class merging (`$attributes->class()`), and lets Tailwind tree-shake unused styles. A single custom utility, `focus-ring`, carries the Nabita focus ring.

### 3. Token mapping and renames

Nabita tokens become Tailwind v4 `@theme` tokens in `resources/css/app.css`:

| Nabita | Theme token | Utility example |
|---|---|---|
| `brand-50…900` | `--color-brand-*` | `bg-brand-600` |
| `neutral-25…1000` | overrides `--color-neutral-*`; `--color-zinc-*` mapped to the same values | `text-neutral-500` |
| `bg-primary/secondary/tertiary/overlay/brand/brand-hover/brand-subtle` | `--color-surface-*` | `bg-surface-secondary` |
| `content-*` | `--color-content-*` | `text-content-secondary` |
| `stroke-*` | `--color-stroke-*` | `border-stroke-primary` |
| `positive/warning/negative-bg/fg/solid`, `info-bg/fg` | same names | `bg-negative-bg` |
| `text-display-lg … text-button` | `--text-*` with line height and weight | `text-heading-md` |
| radius `sm/base/md/button/lg/xl` | overrides `--radius-*` | `rounded-button` |
| shadow `sm/md/lg/xl` | overrides `--shadow-*` | `shadow-xl` |
| space `1…12` | Tailwind's default 4px `--spacing`; no new tokens | `p-4` |

`bg-*` is renamed to `surface-*` so utilities read `bg-surface-primary` rather than `bg-bg-primary`. Flux's `--color-accent` points to the brand color. Tailwind's default palette remains available, but components and screens use tokens only. Off-scale design values snap to the nearest token, as described in the spec.

### 4. Light-only

The app is permanently light. The forced `dark` class and Flux's appearance script are removed, and the `dark:` variant is bound to a `.dark` class that the app never sets, so neither our views nor Flux's internals can follow a dark OS preference. The Appearance settings page goes away. Tokens stay semantic, so dark mode can be added later by overriding the variables.

### 5. CSS charts, no chart library

Charts are server-rendered `div`s scaled in Blade from plain arrays of values. The design only needs bars, grouped bars, horizontal bar lists, stacked bars, sparklines and freshness bars, which CSS draws well. This adds no JS dependency, renders as fast as the rest of the page, and works inside Livewire updates without re-initialization. Each chart exposes an accessible text alternative.

### 6. Nabita lives inside this app

Components, tokens and the `Format` helper stay in this repository. Extracting them into a package can happen later if another project needs them; today that would only add release overhead.

## Consequences

- Module screens are built by composing `x-nb.*` components; the local-only `/design-system` showcase is the living documentation and the visual regression reference.
- Purely presentational components are compiled with Livewire Blaze (`@blaze`). Components that use `@aware` or render `flux:` components are not.
- Developers must use tokens instead of raw Tailwind palette values or arbitrary values when a token exists.
- Upgrading Flux only affects the modal and dropdown wrappers.
