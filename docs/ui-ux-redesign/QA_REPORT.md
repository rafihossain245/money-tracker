# QA Report

## Automated
`composer check` (Pint, Larastan, PHPUnit): pass. 129 tests, 550 assertions. `npm run build`: pass. Baseline was 129 / 548.

Test text updated where labels changed, keeping intent: details-instead-of-delete on the dashboard, Bengali labels for day closing balance, reminders, statement headings, money in/out, report headings, and `data-side` for the people list. Two assertions added for hidden controls after expiry.

## Browser (Chrome, demo database, invented data)
Method: each route in a same-origin frame at 320, 375, 390, 430, 768, 1024, 1280, 1440, 1920px (390–1920 for the money screens; admin and planning screens at 320, 390, 768, 1024, 1280). The browser window could not be resized to phone sizes.

- Page-level horizontal overflow: found at 768px on three statement screens (hidden header text), fixed; none afterwards.
- Figures wrapping inside or across lines: none, including ৳99,00,00,00,000.50.
- Controls without a name or label: none found.
- Controls under 36px: a few text links (Transactions "Filter সরান", day headings), the admin reason box and user buttons.
- Contrast (text vs background, automated, approximate): light grey numbers and one grey helper line fixed. Letter avatars on category colours are below 4.5:1 and are now hidden from screen readers as decoration; names sit beside them.
- Keyboard: dialog takes focus, Tab stays inside, Escape closes (checked on the balance breakdown).

## Workflows exercised
All 7 entry types; save & add another; edit; receipt upload and open; copy; delete with confirmation; double tap saves once; reconcile; recurring post and skip; set a budget; update a manual goal; CSV export; JSON backup; seven print pages load; pop-up entry from an account (type and return account kept, Save visible); expired user: writes redirect to billing, export and backup work, change controls hidden; another user's records 404.

## Measurements at 390px (new demo data has more accounts than the discovery set, so not exactly like for like)
| Screen | Discovery | Now |
|---|---|---|
| Home height | 3,918px | 2,526px (−36%) |
| Add entry height | 2,253px | 1,573px (−30%), Save in the first screen |
| Transactions | 1,935px, first row after scrolling | 1,430px, rows in the first screen |
| Day | 2,371px | 979px |
| Account statement | 2,774px | 1,945px |
| Monthly report | 2,570px | 2,642px (about the same; no inner scrolling, daily figures added) |
| Accounts | 2,272px | 2,916px with 11 accounts instead of 7 (one full row each) |

## Not verified
Real phone, touch, on-screen keyboard (including whether the sticky Save stays above it), safe-area insets, iOS Safari, other browsers, screen readers, full WCAG audit, actual paper/PDF output of print pages, PWA install and offline fallback after the change, Turnstile widget, reset e-mail, reduced-motion behaviour, the admin approve/reject buttons in the browser (covered by tests), the "extend access" dialog click, category and person add/edit dialogs submitted in the browser (covered by tests). Browser console: no errors captured during the entry and delete runs; not captured on every screen.
