# #10: Nabita CSS charts: bar, grouped, bar-list, stacked, sparkline, freshness, legend

## Parent

#2

## What to build

Server-rendered CSS charts matching the design, with no JS chart library. Each chart takes plain arrays of values and labels and does its scaling internally.

- `bar-chart`: vertical bars scaled to the maximum value, a dashed average line, gridlines and `text-micro` axis labels. Add the `text-micro` token (500 11px/14px).
- `grouped-bar-chart`: brand vs neutral-300 (today vs average).
- `bar-list`: horizontal bars on a tertiary track, with an optional dashed marker.
- `stacked-bar`: 100% stacked bar (member vs non-member).
- `sparkline`: mini bars at brand 0.35 opacity; the final bar can be striped as "Jam berjalan".
- `freshness-bar`: positive or warning solid.
- `legend`: 10px swatches with labels.
- Every chart exposes an accessible text alternative.
- Showcase section: every chart with sample data, including empty data.

## Acceptance criteria

- [ ] `blade()` tests: bar heights are proportional to the maximum value; the average line sits at the correct position; empty or all-zero data renders without errors (no division by zero); the accessible label is present
- [ ] The charts visually match the design's hourly, grouped, category/region, member split, sparkline and freshness charts
- [ ] The showcase has the charts section
- [ ] The existing test suite stays green; Pint runs clean



## Blocked by

#3
