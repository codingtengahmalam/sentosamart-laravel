# #8: Nabita navigation and dialogs: tabs, chip, breadcrumb, modal, dropdown

## Parent

#2

## What to build

Navigation and the interactive primitives: tabs, filter chips, breadcrumb, and dialogs and dropdowns in Nabita style. Flux stays only for modal and dropdown behavior (focus trapping), restyled through tokens.

- `tabs`: underline style, `role=tablist`, 2px active border, presentational. Selection comes from outside through `wire:model` or Alpine.
- `chip`: filter pill; the selected chip is filled with content-primary; `aria-pressed`.
- `breadcrumb`: "Semua wilayah › Wilayah › Toko", with links except for the current item.
- `modal`: wraps Flux's modal with the overlay token, radius xl, shadow xl and a max width of about 440px. Has title, body and footer action slots.
- Flux dropdown and menu restyled through tokens, so the user menu in the shell ticket matches Nabita.
- Showcase section: tabs and chips switching content with Alpine, a breadcrumb, and the design's export dialog (radio list, Batal, Unduh).

## Acceptance criteria

- [ ] Tabs and chips work with both Alpine and `wire:model`, with correct ARIA state
- [ ] The modal traps focus, closes on Escape and the backdrop, and matches the design's export dialog
- [ ] The restyled dropdown matches Nabita (radius, shadow, item hover, focus)
- [ ] The showcase has the navigation and dialog section
- [ ] The existing test suite stays green



## Blocked by

#3
