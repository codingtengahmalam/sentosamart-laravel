# #13: Restyle settings with Nabita, remove Appearance and starter-kit leftovers

## Parent

#2

## What to build

The settings area moves to Nabita and Indonesian, inside the new app shell, and the leftovers of the starter-kit look are removed.

- Restyled with `x-nb.*`, with Indonesian copy:
  - the profile page
  - the security page (password, two-factor setup with recovery codes, passkeys)
  - delete account, which uses the Nabita modal
  - the settings layout and its navigation
- The Appearance settings page and its route are removed, since the app is light-only.
- Starter-kit leftovers are removed, each one only after confirming nothing references it: the header layout, the custom Flux icon overrides, the placeholder pattern, and any `dark:` variants left in app views.
- Tests tied to removed features: none exist today. If any turn up, raise them before deleting.

## Acceptance criteria

- [ ] Every existing Settings test stays green (profile update, security, two-factor, passkeys, delete account)
- [ ] A feature test confirms the Appearance route no longer exists, and the settings navigation no longer links to it
- [ ] Feature tests assert the Indonesian copy on the profile and security pages
- [ ] No `dark:` variants or forced dark classes remain in application views
- [ ] The full test suite stays green; Pint runs clean



## Blocked by

#6, #7, #8, #11
