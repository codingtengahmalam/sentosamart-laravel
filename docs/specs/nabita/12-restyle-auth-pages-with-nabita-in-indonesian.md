# #12: Restyle auth pages with Nabita, in Indonesian

## Parent

#2

## What to build

The sign-in experience moves to Nabita and Indonesian. Login, forgot password, reset password, confirm password and the two-factor challenge use `x-nb.*` components and the Sentosa Mart logo. The layouts and behavior stay the same as the starter kit's, so only the look and the language change. The register page is not restyled: public registration is being turned off by the monitoring work (ADR 0002 in this repo), which removes that page.

- The auth layouts use Nabita surfaces and the logo.
- Forms use field, input, button, checkbox and alert.
- All copy goes through translation keys, with Indonesian strings in the Indonesian JSON translation file. Passkey prompts are included.
- `data-test` attributes and the element names the existing tests rely on are kept.

## Acceptance criteria

- [ ] Every existing Auth test stays green (login, registration, password reset, confirmation, two-factor challenge)
- [ ] Feature tests assert the Indonesian copy on the login page and at least one other auth page
- [ ] No Flux zinc or `dark:` styling remains on the auth pages
- [ ] Pint runs clean



## Blocked by

#4, #5, #6, #7
