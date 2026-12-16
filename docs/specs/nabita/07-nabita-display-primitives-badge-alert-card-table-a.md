# #7: Nabita display primitives: badge, alert, card, table, avatar, skeleton, empty-state

## Parent

#2

## What to build

The Nabita display primitives used on almost every module screen: status badges, inline alerts, cards, data tables, avatars, and the loading, empty and error states.

- `badge`: neutral, brand, positive, warning, negative and info.
- `alert`: info, positive, warning and negative, with title and body. It uses `role=status` for info and success, and `role=alert` for warnings and errors.
- `card`: Nabita card; `nb-meta` style helper text.
- `table`: scroll wrapper with a configurable minimum width, right-aligned tabular numeric cells, a highlighted selected row, and an "N dari M" footer slot.
- `avatar`: initials, 32 and 40px.
- `skeleton`: static `bg-tertiary` blocks with `aria-busy`, no animation.
- `empty-state`: 44px icon circle, title, text and an optional action. Also used for errors with a retry action.
- Showcase section: all of them, including the design's state gallery examples (loading, load error, empty alerts, no search results).

## Acceptance criteria

- [ ] Each primitive matches the design (`nb-badge`, `nb-alert`, `nb-card`, `nb-table`, and the state screen)
- [ ] Table numeric cells use tabular figures and right alignment; the table scrolls horizontally on narrow screens
- [ ] Alerts and skeletons expose the right ARIA roles and states
- [ ] The showcase has the display and states section
- [ ] The existing test suite stays green



## Blocked by

#3, #5
