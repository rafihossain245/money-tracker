# UI/UX Findings

Method: real Chrome. Each route rendered in a same-origin frame at 1440, 1280, 768, 390 and 320px; screenshots taken and DOM measured. The browser window itself could not be narrowed, so phone and tablet widths are frame widths: touch behaviour, the on-screen keyboard, iOS Safari and a physical device were **not** tested. Colour contrast and screen-reader behaviour were not measured.

## Measured (signed in, demo data)
- Horizontal page overflow: **none** on any measured route at any of the five widths.
- Inputs without a label: 0. Icon-only links/buttons without an accessible name: 0.
- Controls smaller than 40×40px inside page content (390px width, small/total): dashboard 10/28, day 13/37, transactions 32/45, add entry 26/36, accounts 21/45, account statement 26/53, people 17/29, categories 42/47, recurring 15/20, budgets 14/27, monthly report 33/40.
- Page height at 390px: dashboard 3,918px; account statement 2,774; monthly report 2,570; day 2,371; accounts 2,272; add entry 2,253.
- Figures that wrap onto two lines: account statement (1 at 1280, 4 at 768, 2 at 320), transactions (3 at 768), dashboard, day and person statement (1 at 768), yearly report (2 at 768).

## Critical
None found that blocks use or loses data.

## High
| # | Screen / component | Finding | Evidence |
|---|---|---|---|
| H1 | Hero panel figures (`components/money/hero.blade.php:45`, `break-all`) | Large amounts break **inside the number** (e.g. "৳3,38,000.0 / 0"), which can be misread | `account-statement_mobile-320_*`, `_tablet-768_*`, `_laptop-1280_table` |
| H2 | Add entry (`txn-form`) | 2,253px tall on a phone; 7 type chips, then amount, date, account, category, description before extras; Save far below the fold | `add-entry_*` |
| H3 | Transactions and Day sheet rows (`txn-row`) | Print, edit and **delete** icons on every row; noisy and easy to mis-tap; rows are not tappable | `transactions_mobile-390_rows`, `day-sheet_mobile-390` |
| H4 | Terminology | Same idea named differently: Debit (in)/Credit (out), Money in/out, আয়/খরচ, Received/Paid today, Deposit/Withdraw, আমি দিয়েছি/নিয়েছি, "Real position", "With parked money" | multiple |
| H5 | "In/Out" definitions | Today/Day include loans; month tiles do not. Nothing on screen says so | financial logic report |
| H6 | Monthly report, day-by-day chart | The chart has its own vertical scrollbar on desktop, and vertical + horizontal on phones; only 14 days visible | `report-monthly_*` |
| H7 | Budgets | Sub-category spending silently not counted in the parent budget | `budgets_desktop-1440` (Food 5,200 while Restaurant 780 excluded) |

## Medium
| # | Screen / component | Finding |
|---|---|---|
| M1 | Hero panel on phones | Takes most or all of the first screen (Transactions, Budgets, statement: 7 figures + 4 buttons); content starts after scrolling |
| M2 | Dashboard | Very long; repeats পাবো/দিবো (tiles + list) and balances (panel + tiles); low-value "Active accounts" |
| M3 | Dashboard month tile | Caption under আয় shows the count of all entries, read as income entries |
| M4 | Dashboard reminders at 320px | Title and date squeeze into a narrow column ("Due / 27 / Nov / 2026") |
| M5 | Accounts screen | Panel "Balance (closing)" includes parked money and differs from "spendable" shown above |
| M6 | Account cards (phone) | Names truncate; "not counted" label cut off; delete next to edit on each card |
| M7 | Date inputs and filters | From/to, presets and buttons take 3–4 rows on phones; presets scroll sideways with no cue; dates show mm/dd/yyyy |
| M8 | Recurring | "Post" offered for items not yet due (posts with today's date) |
| M9 | Colour meaning | পাবো/দিবো colours differ between dashboard, People cards and person statement |
| M10 | Small targets | Many controls under 40px (numbers above) |
| M11 | Alerts | SweetAlert dialogs look foreign (large icon, blue/yellow buttons); delete says "cannot be undone" although the record is soft-deleted and there is no restore screen |
| M12 | Language | Bengali and English mixed within screens and sentences; no language choice |
| M13 | Navigation | Bottom bar calls Transactions "History" and Day sheet "Day"; People, Planning and Reports are only in the drawer |
| M14 | Feedback | No loading indication on page changes or form submits (except a few buttons) |
| M15 | Monthly report | Coloured stat tiles are an older style than the rest |

## Low
- L1 Drawer on phones is a long list; no user block, profile or sign-out in it.
- L2 "Sort order", "Reference", "Include in total" are system words.
- L3 Voucher/receipt print says "Authorised signature" and "Voucher", business wording for a personal app.
- L4 Auth pages use a different background and no show-password control.
- L5 Charts show values only on hover (not available on touch).
- L6 Goals have no "add money" action; progress is edited in the full form.
- L7 Month/year captions like "Jan 26" can be read as 26 January.
- L8 Empty yearly months fill the table with ৳0 rows.
- L9 Landing mock-up appears below the fold on phones.

## Missing states
Offline entry, error pages in the app's style, loading states, restore/undo after delete, "no search results" on People cards (**Assumption:** not seen).
