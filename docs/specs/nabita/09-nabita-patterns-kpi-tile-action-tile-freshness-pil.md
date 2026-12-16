# #9: Nabita patterns: KPI tile, action tile, freshness pill, page header

## Parent

#2

## What to build

The dashboard patterns that make up the top of every monitoring screen.

- `kpi-tile`: label, 24px value, optional delta and optional sparkline slot. The delta tone (positive with ▲, negative with ▼) comes from the delta's direction through `Format`. The `nb` version (screens 00 and 12) is the reference.
- `action-tile`: "Perlu tindakan" tile with a tinted negative, warning or info background, a large number, text and a link.
- `freshness-pill`: green dot on positive-bg with the last-updated time ("Data per 23.45 WIB").
- `page-header`: h1 24/32/700, meta line, actions slot on the right.
- Showcase section: a row of KPI tiles (up, down and no delta), action tiles in all three tones, the pill, and a page header with actions.

## Acceptance criteria

- [ ] `blade()` tests for the KPI tile: a positive delta renders ▲ in the positive tone, a negative delta renders ▼ in the negative tone, and no delta element renders when none is given
- [ ] The patterns match the design's `nb` versions, with off-scale values snapped to tokens as #2 describes
- [ ] The showcase has the patterns section
- [ ] The existing test suite stays green; Pint runs clean



## Blocked by

#4, #7
