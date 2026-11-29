# Technical Constraints, Data Model and Safe Redesign

## Product assessment (Opinion)
| Question | Assessment |
|---|---|
| Tracker or ERP? | In between. Dashboard tiles and bottom bar feel like a personal app; statements, 6–7 figure panels, Debit/Credit tables and vouchers feel like ERP |
| Daily ease / speed of adding | Reachable in one tap, but the form is long |
| One-handed use | Bottom bar and bottom sheets help; top-bar menu, row icons and top filters do not |
| Financial clarity | Balance is clear; the three "totals" and two meanings of in/out are not |
| Navigation | Simple for daily items; 12+ destinations in the drawer |
| Density | High on statements and reports |
| Learning curve | Moderate: 7 entry types |
| Visual appeal | Consistent vermilion + navy; repetitive hero on every screen |
| Bengali | Present but mixed; not a full Bengali interface |
| Non-accountants | Mostly, except statement vocabulary |

**Valuable but poorly presented:** reconcile ("Balance মিলান"), copy entry, due-date reminders, backup, "unbudgeted spending", bank-style statements.
**Candidates for grouping or progressive disclosure:** charge/VAT/reference/receipt/note on the entry form; lend/borrow/collect/repay behind a "ধার" choice; categories, backup, profile and subscription under one "More/Settings" place; recurring + budgets + goals under "Plan"; statement-level figures behind "details".

## Database
| Table | Important columns |
|---|---|
| users | name, email, password, phone, address, is_super_admin, status, trial_ends_at, subscription_ends_at, soft delete |
| mm_accounts | user_id, name, type, account_number, opening_balance, current_balance, currency, color, icon, include_in_total, is_active, sort_order, note, soft delete |
| mm_categories | user_id, parent_id, name, type, color, icon, is_active, sort_order, soft delete |
| mm_people | user_id, name, phone, relation, opening_balance, is_active, note, soft delete |
| mm_transactions | user_id, type, amount, fee, vat, account_id, to_account_id, category_id, person_id, txn_date, due_date, title, note, reference, attachment, soft delete |
| mm_budgets | user_id, category_id, month, amount (unique per user, category, month) |
| mm_savings_goals | user_id, name, target_amount, saved_amount, target_date, account_id, status, note |
| mm_recurrings | user_id, type, amount, fee, vat, account/category/person ids, title, note, frequency, start_date, runs, next_date, is_active |
| subscription_payments | user_id, plan, months, amount, method, sender, trx_id, screenshot, status, admin_note, reviewed_by, reviewed_at |

Money columns are decimal(15,2). Isolation: `BelongsToOwner` trait stamps `user_id` and scopes with `owned()`; controllers return 404 for others' records; foreign ids are validated against the user's own rows.

```mermaid
erDiagram
  USERS ||--o{ MM_ACCOUNTS : owns
  USERS ||--o{ MM_CATEGORIES : owns
  USERS ||--o{ MM_PEOPLE : owns
  USERS ||--o{ MM_TRANSACTIONS : owns
  USERS ||--o{ MM_BUDGETS : owns
  USERS ||--o{ MM_SAVINGS_GOALS : owns
  USERS ||--o{ MM_RECURRINGS : owns
  USERS ||--o{ SUBSCRIPTION_PAYMENTS : submits
  MM_ACCOUNTS ||--o{ MM_TRANSACTIONS : "account_id"
  MM_ACCOUNTS ||--o{ MM_TRANSACTIONS : "to_account_id"
  MM_ACCOUNTS ||--o{ MM_SAVINGS_GOALS : tracks
  MM_CATEGORIES ||--o{ MM_CATEGORIES : parent
  MM_CATEGORIES ||--o{ MM_TRANSACTIONS : files
  MM_CATEGORIES ||--o{ MM_BUDGETS : limits
  MM_PEOPLE ||--o{ MM_TRANSACTIONS : "owes / owed"
```

## Frontend files
| Area | Path |
|---|---|
| Layout | `resources/views/layout/{app,header,sidebar,bottom-nav,nav-pills,access-banner,pwa}.blade.php` |
| Components | `resources/views/components/**` |
| Screens | `resources/views/money/**`, `auth/**`, `admin/**`, `billing/**`, `landing.blade.php` |
| Print | `resources/views/money/print/**` |
| CSS | `resources/css/app.css` |
| JS | `resources/js/app.js` (axios only), inline `<script>` in `layout/app`, Alpine `x-data` inside views |
| Build | `vite.config.js`; `npm run build` after adding classes |

UI libraries: Alpine, SweetAlert2, Font Awesome (all CDN). No component library, chart library or JS framework.

## Testing and automation
- `composer check` = Pint + Larastan + PHPUnit; Husky runs it before push. Tests use a separate `_testing` database and **wipe it**; `tests/TestCase.php` refuses any other database.
- No browser test suite (no Dusk or Playwright in the project). UI checks are manual.
- Several tests assert **visible text and attributes** (e.g. "Edit Food", "Delete" absence on dashboard, "Renew", "Balance after this day", Bengali labels). Renaming labels needs test updates.

## Project rules that constrain a redesign
Tailwind only (the offline page stays inline); every query user-scoped with a 404 test; additive migrations; brand vs money colours; push to `main` deploys.

## Where UI work can break money logic
- `txn-form` field names, `disabled` toggling by type, and hidden-field clearing (`TransactionRequest::prepareForValidation`).
- `return_to` and `return_account_id` hidden fields control redirects.
- Statement order, pagination and running balances come from `StatementService` + `ReadsPeriod`; do not re-sort or filter rows in the view.
- Recurring Post/Skip must send the shown `due` date (double-post protection).
- Person form sends a positive amount plus `balance_direction`.
- Unchecked checkboxes mean false (`is_active`, `include_in_total`): a form that omits them deactivates records.
- Figures computed in Blade (real position, spent share, recurring monthly, goal monthly) live in views; move carefully.
- `EntryCard` supplies the details sheet.
- Delete goes through `data-confirm-delete`.

## Implementing a redesign safely (recommendation)
1. Keep routes, controllers, requests and services unchanged.
2. Introduce missing components first (button, input, tabs, row, stat, sheet), then restyle screens one at a time.
3. Fix the number-wrapping issue early; it is in one component.
4. Keep input names and form actions identical; keep print views separate.
5. Verify each screen at 320, 390, 768, 1280 and 1440, with large amounts and Bengali text, and run `composer check`.
6. Decide terminology (one Bengali/English glossary) before layout work.
