# #6: Nabita form primitives: field, input, select, checkbox, radio, radio-card, toggle, button-group

## Parent

#2

## What to build

The Nabita form primitives. With them, a developer can build any form in the design with Livewire `wire:model` and get Nabita's states.

- `button-group`: segmented control, `aria-pressed`, presentational. State comes from outside through `wire:model` or Alpine.
- `field`: label, required marker, help text, and error or success message. It shows validation errors for a given field name automatically.
- `input`: optional leading-icon slot; focus, error, success and disabled states.
- `select`: native select in Nabita style.
- `checkbox` and `radio` (label and optional sub-label), `radio-card`, and `toggle`.
- All of them forward attributes (`wire:model`, `name`, `disabled`, classes) and use the Nabita focus ring.
- Showcase section: every primitive in every state, including a small form wired to Alpine.

## Acceptance criteria

- [ ] Each primitive matches the design's `nb-field`, `nb-input`, `nb-check`, `nb-toggle` and `nb-btn-group` specs
- [ ] `wire:model` works on input, select, checkbox, radio, radio-card and toggle
- [ ] A field shows the validation error for its field name when one exists
- [ ] The showcase shows every state (default, focus, error, success, disabled, checked)
- [ ] The existing test suite stays green



## Blocked by

#3, #5
