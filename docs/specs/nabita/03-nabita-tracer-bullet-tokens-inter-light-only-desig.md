# #3: Nabita tracer bullet: tokens, Inter, light-only, /design-system and x-nb.button

## Parent

#2

## What to build

The tracer bullet for the Nabita Design System. It runs end to end: the Nabita tokens become Tailwind theme tokens, the app becomes permanently light and uses Inter, and a local-only `/design-system` showcase page renders the foundation plus the first real component, `x-nb.button`. Every later ticket adds its own section to this showcase.

- Nabita tokens mapped in `@theme` following the spec's token table:
  - `brand-*` and `neutral-*` (zinc mapped to the same values)
  - `surface-*`, `content-*`, `stroke-*`
  - status `bg/fg/solid`
  - the `text-*` type scale with line height and weight
  - Nabita's radius and shadow values
  - `--color-accent` pointing to brand
- Inter (400/500/600/700) replaces Instrument Sans through the existing Bunny font loading.
- Light-only: the forced dark class and the Flux appearance script are removed, so the app never goes dark, even with a dark system preference.
- `/design-system` is registered only in the `local` environment. The page shows a foundation section with color swatches (palette and semantic), the type scale, radii and shadows.
- `x-nb.button`: primary, secondary, tertiary, link and danger; sm, md and lg; icon-only; disabled; Nabita focus ring. It forwards attributes (`wire:click`, `type`, `disabled`, classes). It also renders as a link when given an `href`.
- Blaze enabled for pure presentational components, starting with the button.
- ADR 0001 "Nabita design system" records the decisions from #2: hybrid Flux, Tailwind utilities instead of copying the `nb-*` CSS, the token mapping and renames, light-only, CSS charts with no library, and Nabita staying inside this app.

## Acceptance criteria

- [ ] `/design-system` returns 200 in `local` and 404 in other environments (feature test)
- [ ] The showcase foundation section shows every token group from the spec's mapping table
- [ ] Utilities such as `bg-surface-secondary`, `text-content-secondary`, `border-stroke-primary`, `text-heading-md`, `rounded-button` and `shadow-xl` resolve to Nabita's values
- [ ] Every button variant, size and state is shown on the showcase and matches the design's `nb-btn` spec (40px height, 7px radius, focus ring)
- [ ] The app renders light with a dark OS preference; the Inter font is loaded
- [ ] The ADR is written
- [ ] The existing test suite stays green; Pint runs clean



## Blocked by

none
