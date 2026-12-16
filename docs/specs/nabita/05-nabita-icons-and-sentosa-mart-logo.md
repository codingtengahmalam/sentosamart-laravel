# #5: Nabita icons and Sentosa Mart logo

## Parent

#2

## What to build

The Nabita icon set and the Sentosa Mart logo as components, with the logo also used as the browser favicon.

- `x-nb.icon name="…"`: inline Tabler SVGs (MIT), 24×24, stroke 1.8, `currentColor`, with a size option. It starts with the 15 icons the design uses:
  - home, chart-line, building-store, tag, user, chevron-down
  - alert-triangle, file, file-x, lock, alert-circle, database, bell, search, check

  No icon package dependency.
- `x-nb.logo`: the round mark with the yellow dot, as used in the design's sidebar, PDF and email. It has a mark-only form and a mark-plus-wordmark form, at the design's sizes. Add `--color-brand-accent` (`#f2a900`) for the dot.
- The favicon is replaced with the new mark.
- Showcase section: the icon grid with names, and the logo at its sizes on light and brand backgrounds.

## Acceptance criteria

- [ ] All 15 icons render through `x-nb.icon`, inherit the text color and accept a size
- [ ] The logo component renders in both forms and matches the design's mark
- [ ] The favicon shows the new mark
- [ ] The showcase has the icon and logo section
- [ ] The existing test suite stays green



## Blocked by

#3
