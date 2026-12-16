# #4: Indonesian formatting: Format class, locale id and WIB timezone

## Parent

#2

## What to build

Indonesian number and date formatting, available everywhere from one support class, with the app running in the Indonesian locale and WIB time zone. The showcase gets a section of live formatter examples.

`Format` interface:
- `rupiah` → "Rp21.400.000"
- `rupiahShort` → "Rp4,82 M" / "Rp61,8 jt" / "Rp412 rb"
- `compact` → "59,1 rb"
- `delta` (percent or points) → "▲ 3,1%" / "▼ 24,0%" / "▲ 0,9 poin", and it also exposes the direction (up, down or flat)
- `time` → "23.45 WIB"
- `date` (short or long) → "12 Des 2026" / "Sabtu, 12 Desember 2026"

Don't use `Number::currency`, because it adds a space after "Rp".

The app locale is `id` and the timezone is `Asia/Jakarta`.

## Acceptance criteria

- [ ] Unit tests cover every method:
  - thousands separators and the ribu/juta/miliar thresholds
  - rounding with a decimal comma
  - zero and negative values
  - delta direction and sign for percent and points, including flat
  - conversion from UTC to WIB
  - Indonesian day and month names in both date lengths
- [ ] The app locale and timezone are set to `id` and `Asia/Jakarta`
- [ ] The showcase has a formatting section that renders sample values through `Format`
- [ ] The existing test suite stays green; Pint runs clean



## Blocked by

#3
