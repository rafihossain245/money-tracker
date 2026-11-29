# MoneyTracker: Redesign Context (self-contained)

You are helping redesign the UI/UX of an existing application you have never seen. Everything you need is below; no source access is assumed. Screenshots (invented demo data) are in the accompanying `screenshots/` folder; file names are quoted in the text.

## In one page
- **What it is:** a Bangladeshi personal money notebook (Laravel 12, Blade, Tailwind v4, Alpine). Not an ERP.
- **Who:** individuals using cash, bank, bKash/Nagad; later paying subscribers; one admin.
- **Goal of the redesign:** simplicity, speed of daily entry, financial clarity, excellent mobile use (most users will be on phones). Bengali and English are both in use.
- **Do not change:** the money rules (section 4), routes, database, form field names, per-user isolation.
- **Biggest problems found:** large amounts break inside the number; a very long entry form; delete/edit/print icons on every list row; mixed vocabulary for the same idea; two meanings of "in/out"; hero panels pushing content off the first phone screen.
- **Constraints:** server-rendered pages, Tailwind only, no component or chart library, keep print views.

## What to produce (suggested)
1. Information architecture and navigation for phone and desktop.
2. A glossary (Bengali/English) and tone rules.
3. Design tokens and a small component set.
4. Screen-by-screen wireframes, starting with Home, Add entry, History, Accounts, People.
5. A staged implementation prompt that respects section 8.

Reading order: 1 Overview, 2 Modules, 3 Screens, 4 Financial logic, 5 Workflows, 6 Design system, 7 Findings, 8 Constraints, data model and assessment.

---

## 1. MoneyTracker: Project Overview

**Evidence labels used in every report:** statements are *verified* from source code (path cited) or from the running app (screenshot named). Anything else is marked **Assumption** or **Opinion**.

**Code version documented:** branch `rafi`, commit `f72cc3d`, plus 4 uncommitted working-tree changes (dashboard recent entries made read-only; section tabs and two dashboard buttons hidden on phones; entry-row date moved to the second line; one test). Not pushed. The live site (deployed from `main`) may be older than what is described here.

**Screenshots** come from a throwaway database filled with invented data.

### Purpose
A personal "হিসাব" (money notebook): record daily money movements, see what is in each wallet, track who owes whom, plan with budgets, savings goals and recurring bills, and print bank-style statements. It is intended to become a multi-user subscription product (project rules). It is not an accounting or ERP system: there is no chart of accounts, journal or double entry.

### Target users
- An individual in Bangladesh keeping their own accounts with cash, bank and mobile wallets (bKash, Nagad).
- Future paying subscribers (free trial, then manual payment).
- One platform admin (the owner) who approves payments and manages users.

### Capabilities
Day sheet; transaction list with search, filters, CSV and print; 7 entry types; accounts with statements and "match to actual balance"; people ledgers (পাবো = they owe me, দিবো = I owe them); two-level categories; monthly budgets; savings goals; recurring entries (posted only by the user's tap); monthly and yearly reports; printable statements, receipts and day sheet; receipt photo/PDF upload; JSON backup; installable PWA; free trial and manually approved subscriptions; admin screens; public landing page.

### Core use cases
1. Add today's expense or income (most frequent).
2. Check how much money is available and where it is.
3. Record a loan given or taken, and its repayment.
4. Move money between accounts, with a charge.
5. Review the day or month.
6. Hand someone a printed statement.

### Technology stack
| Layer | Choice |
|---|---|
| Backend | PHP ^8.2 (8.3 locally), Laravel 12.74 |
| Database | MySQL 5.7 |
| Views | Server-rendered Blade |
| CSS | Tailwind CSS v4 via Vite 6 (`resources/css/app.css`) |
| JS | Alpine.js 3.17.5 (CDN), SweetAlert2 v11 (CDN), a few inline scripts |
| Icons | Font Awesome 6.5.0 (CDN) |
| Font | Hind Siliguri (Google Fonts), Bengali and Latin |
| Charts | None. Bars, rings and sparklines are hand-built with divs and SVG |
| PWA | Manifest, service worker and offline page served by routes (`PwaController`) |
| Quality | PHPUnit 11 (129 tests passing at the last run), Pint, Larastan level 1, Husky pre-push, GitHub Actions |

**Installed but not used** (do not count as features): Laravel Socialite (no social sign-in), the TipTap packages (no rich text), spatie/laravel-permission (seeder creates roles, but no route or view checks a role). axios is only imported globally in `resources/js/app.js`.

### Architecture
- **Frontend:** multi-page app; each screen is a full page load. Alpine drives modals, tabs, filters and the entry form. No client-side routing, state store or API.
- **Backend:** controllers in `app/Http/Controllers` (money screens under `Money/`), read-side calculations in `app/Services/Money`, form rules in `app/Http/Requests/Money`, two shared traits for entry pickers and period filters.
- **Database:** 7 `mm_*` tables for money data, plus `users`, `subscription_payments` and Laravel's own tables. Account balances are cached in `mm_accounts.current_balance` and rebuilt from entries by `TransactionObserver` + `BalanceService`.

### Authentication
Email and password, with "keep me signed in", forgot/reset password by email, public sign-up (off unless `BILLING_REGISTRATION=true`), sign-in rate limits (per email+IP, per email, per IP), optional Cloudflare Turnstile (off until keys are set), password change that signs out other devices, security headers. No two-factor authentication. No social sign-in.

### Roles and access
| Who | How | Can |
|---|---|---|
| Guest | not signed in | landing, sign in, sign up (if open), password reset |
| User | normal account | all money screens, own data only (others get 404) |
| Expired user | trial/subscription ended | read, print, export, backup, pay; cannot add or change (`AccountGate`) |
| Turned-off user | `status=inactive` | signed out |
| Super admin | `users.is_super_admin` | everything above plus Payments and Users; never expires; cannot see other users' money data |

### Status
Working and used for the owner's own records. Not yet done for selling it: production billing settings, Turnstile keys, mail setup, and CI has not been observed running on GitHub (**Assumption** based on the work history).

### Responsive approach
Tailwind breakpoints. Below 768px: sidebar becomes a drawer, a bottom bar appears (Home, Day, +, History, Accounts), statement tables fold into stacked rows (below 640px), pop-ups become bottom sheets, form fields are forced to 16px.

### Language
No localisation system (`APP_LOCALE=en`, no translation files). Bengali and English are mixed directly in the templates, often in one line. Numbers use Latin digits with Bangladeshi grouping (৳4,44,328; `app/Helpers/money.php`). Dates print as `29 Nov 2026`; native date inputs follow the browser's locale (shown as mm/dd/yyyy in the screenshots). Time zone Asia/Dhaka. Currency is BDT only.


---

## 2. Module Inventory

Source: `routes/web.php` and `app/Http/Controllers`. All modules listed are implemented. "Limits" are verified from code unless marked **Opinion**.

### 1. Landing (public)
`HomeController`, `resources/views/landing.blade.php`
- Purpose: explain the product; signed-in visitors are redirected to the dashboard.
- Shows: hero with a phone mock-up (made-up figures), 3 steps, 6 features, statement and lending sections, pricing, FAQ, final call to action.
- Rules: sign-up buttons and trial bar appear only when sign-up is open; pricing only when a plan has a price.
- Limits: no contact details, terms or privacy page.

### 2. Authentication
`Auth/*Controller`, `resources/views/auth`
- Pages: sign in, sign up, forgot password, reset password; change password is a modal.
- Inputs: sign in (email, password, remember); sign up (name, email, phone optional, password 8+, confirm); reset (email, password, confirm).
- Limits: no show-password toggle, no email verification, no 2FA; auth pages use a different background (`bg-gray-100`) from the app.

### 3. Dashboard
`Money/DashboardController`. Calculations are in the financial logic report, "Dashboard".
- Shows: balance panel, reminders, month figures, lending figures, account cards, people list, 6-month bars, category bars, recent entries, budgets, goals.
- Actions: add entry, open today's sheet (desktop), post/skip due recurring items.
- Limits: very long (about 3,900px at 390px width); no choice of period.

### 4. Day Sheet
`Money/DaySheetController`, `money/day.blade.php`
- Purpose: one date's entries, numbered like a paper page.
- Shows: money in, money out, day net, balance after the day, entries, current account balances, last 14 days that have entries.
- Actions: previous/next/pick date, print, add entry, collapsible quick-add form, per-row receipt/edit/delete.
- Limits: "Account balances" are today's even when viewing a past day (labelled "Right now").

### 5. Transactions
`Money/TransactionController`, `TransactionRequest`, `TransactionSearch`
- Pages: list, add, edit, print list; attachment view.
- Entry types: income, expense, transfer, lend, borrow, collect, repay.
- Inputs: type, amount*, date*, account*, to account (transfer*), category (income/expense*), person (lend/borrow/collect/repay*), due date (lend/borrow, optional), description*, reference, receipt file (jpg/png/webp/pdf ≤4MB), charge, VAT, note. A new category or person can be typed instead of picked.
- Filters: period presets, from/to, search (title, note, reference, account, category, person, exact amount), type, account, category, person.
- Actions: save, save & add another, copy, edit, delete, receipt, CSV export, print.
- Helpers: live "balance after saving" preview; recently added list on the add page.
- Limits: 10 per page; default period is this month; delete is a soft delete with no restore screen; one attachment per entry.

### 6. Accounts
`Money/AccountController`, `StatementService`
- Pages: all accounts (cards + combined feed, default last 14 days), one account's statement, printed statement.
- Types: cash, bank, mobile banking, investment, savings, other.
- Inputs: name*, type*, account number, opening balance, colour, note, count in my total, active. (`sort_order` is accepted by the server.)
- Actions: add, edit, delete (deactivates instead if it has entries), recalculate balances, deposit, withdraw, match to actual balance ("Balance মিলান"), print.
- Limits: no archive view; no drag ordering.

### 7. People (lending)
`Money/PersonController`
- Pages: people cards, one person's statement, printed statement.
- Inputs: name*, relation (Family, Friend, Colleague, Neighbour, Business, Other), phone, opening balance + direction (পাবো/দিবো), note, active.
- Filters: client-side name search; All / পাবো / দিবো / Settled.
- Actions: add, edit, delete (deactivates if used), record payment (opens add entry pre-filled), statement.
- Limits: no pagination of people; no reminder messages to the person; no interest.

### 8. Categories
`Money/CategoryController`
- Inputs: name*, type* (income/expense), parent (one level), colour, sort order, active.
- Shows: this month's amount per category.
- Limits: amounts are not rolled up into parents; no icon picker (column exists); a new user starts with 12 expense and 7 income categories (`StarterData`).

### 9. Recurring
`Money/RecurringController`, `RecurringRequest`
- Inputs: type, description, amount, account(s), category/person, repeats (weekly, monthly, yearly), first due date, charge, VAT, note, active.
- Actions: post (amount editable), skip, edit, delete.
- Rules: nothing posts automatically.
- Limits: no push notification; Post is offered even before the due date.

### 10. Budgets
`Money/BudgetController`
- Inputs: category*, monthly limit*.
- Shows: budgeted, spent, left, per day from here, per-category progress (Over ≥ limit, Almost ≥80%, On track), spending that has no budget.
- Actions: set/change, remove, copy last month, month navigation, status filter, open that category's entries.
- Limits: expense only; sub-category spending does not count toward the parent's budget; no weekly budgets or rollover.

### 11. Savings Goals
`Money/GoalController`, `SavingsGoal`
- Inputs: name*, target*, target date, linked account or manual "saved so far", status (active, achieved, archived), note.
- Shows: ring progress, remaining, needed per month.
- Limits: no contribution history; status is changed by hand; two goals linked to one account both count its whole balance.

### 12. Reports
`Money/ReportController`, `ReportService`
- Pages: monthly (with print and CSV), yearly (with print).
- Shows: income, expense, saved, charges, change vs previous period, loan movements, day-by-day bars, category split, account movement, 12-month trend.
- Limits: no custom range report, no per-category trend.

### 13. Profile and backup
`Money/ProfileController`
- Inputs: name*, phone, address (printed on every statement).
- Actions: download JSON backup, change password, open subscription.
- Limits: email cannot be changed; no restore; receipts are not in the backup. **There is no separate Settings screen.**

### 14. Subscription (billing)
`BillingController`
- Shows: status and days left, plan prices, payment numbers, payment history.
- Inputs: plan, method (bKash/Nagad/Bank), sender number, transaction ID, screenshot (optional).
- Limits: manual verification only; no payment gateway, invoices or notifications.

### 15. Admin
`AdminController`
- Payments: pending first; approve, reject with reason, view screenshot; totals.
- Users: status, extend by 1/3/6/12 months, turn off/on.
- Limits: no user search; no audit log of manual extensions.

### 16. PWA / offline
`PwaController`: manifest (with shortcuts "Add entry", "Day sheet"), service worker that shows an offline page when navigation fails. **No offline data entry.**

### Cross-cutting
Reminders (due recurring items, and loans due within 7 days or overdue) appear on the dashboard only. Toasts and alerts use SweetAlert2.


---

## 3. Screen Inventory

Navigation shell (signed in): desktop left sidebar (Daily / Money / Planning / Admin or Account) + top bar (page title, date, account menu) + section tabs. Phone: top bar with menu button (drawer), bottom bar (Home, Day, +, History, Accounts). Section tabs are hidden on phones for the Daily group only.

Most screens start with a dark "hero panel" (title, subtitle, actions, 4–7 figures). Screenshot names are in `screenshots/`.

### Public and authentication
| Screen | Route | Main content / actions | Forms | Screenshots | Problems seen |
|---|---|---|---|---|---|
| Landing | `/` | marketing sections; Sign up / Sign in | – | `public_landing_*` | Phone mock-up starts below the fold on mobile |
| Sign in | `/login`, `/admin/login` | sign in, forgot, sign up link | email, password, remember | `auth_login_*` | No show-password |
| Sign up | `/register` | create account | 5 fields | `auth_register_*` | 404 when sign-up is closed |
| Forgot password | `/forgot-password` | send link | email | `auth_forgot-password_*` | – |
| Reset password | `/reset-password/{token}` | set new password | 3 fields | `auth_reset-password_*` | – |
| Offline | `/offline` | retry | – | `public_offline_*` | – |

### Daily
| Screen | Route | Components | Primary / secondary actions | Screenshots | Desktop vs mobile, problems |
|---|---|---|---|---|---|
| Dashboard | `/dashboard` | panel, reminders, month tiles, lending tiles, account tiles, people, 2 charts, recent entries, budgets, goals | Add entry / Today's sheet; Post, Skip | `dashboard_*` | Desktop 2–3 columns. Mobile one long column; reminder row squeezes at 320px |
| Day sheet | `/day/{date?}` | panel with 4 figures, numbered rows, quick-add, balances, recent days | Add entry / prev, next, pick date, print | `day-sheet_*` | Three icons on every row on phones; side column moves below |
| Transactions | `/transactions` | panel with 5 figures, search, presets, dates, filters, rows | Add entry / CSV, print, filters | `transactions_*` | First row appears only after scrolling on phones; 3 icons per row |
| Add entry | `/transactions/create` | type chips (7), fields by type, balance preview, recent list | Save / Save & add another | `add-entry_*` | Long form; on phones Save is far below the fold |
| Edit entry | `/transactions/{id}/edit` | same form | Save changes / copy, receipt, delete | `edit-entry_*` | – |
| Entry pop-up (modal) | on statements and accounts | same form in a sheet | Deposit / Withdraw / Transfer / Cancel | `dialog_add-entry-popup_*` | Very tall |
| Entry details (modal) | statements, accounts | facts, debit/credit table | Edit, Copy, Receipt, Delete | `dialog_entry-details_*` | "Debit/Credit" wording |

### Money
| Screen | Route | Components | Actions | Screenshots | Problems |
|---|---|---|---|---|---|
| Accounts | `/accounts` | account cards, combined feed panel (6 figures), filter bar, table | Add account, Add entry / recalculate, edit, delete, print | `accounts_*` | Names truncate on phones; edit and delete sit on every card |
| Account statement | `/accounts/{id}/ledger` | cards, panel (7 figures), filters, statement table (stacks on phones) | Deposit, Withdraw / match balance, print | `account-statement_*` | Large figures break mid-number at 320, 768 and 1280px |
| Add/edit account (modal) | – | form | Save / Cancel | `dialog_add-account_*` | – |
| People | `/people` | panel, search, side filter, person cards | Add person / record payment, statement, edit, delete | `people_*` | Colours differ from dashboard |
| Person statement | `/people/{id}/ledger` | panel (7 figures), filters, table | Record payment / print | `person-statement_*` | – |
| Add/edit person (modal) | – | form | Save | `dialog_add-person_*` | – |
| Categories | `/categories` | panel, two lists | Add expense/income category / edit, delete | `categories_*` | Long list; small icon buttons |
| Add/edit category (modal) | – | form | Save | `dialog_add-category_*` | "Sort order" is technical |

### Planning
| Screen | Route | Components | Actions | Screenshots | Problems |
|---|---|---|---|---|---|
| Recurring | `/recurring` | panel, inline new/edit form, cards | New / post, skip, edit, delete | `recurring_*` | Post available before due date |
| Budgets | `/budgets?month=` | panel with progress, month stepper, filter, cards, unbudgeted list | Set budget / copy last month, edit, delete | `budgets_*` | Panel fills the first phone screen |
| Savings goals | `/goals` | panel, ring cards | Add goal / edit, delete | `savings-goals_*` | No "add money" action |
| Monthly report | `/reports/monthly?month=` | panel, 4 coloured tiles, day chart, category bars, account table, 12-month chart | month stepper / yearly, print, export | `report-monthly_*` | Day chart shows its own scrollbars; tiles use an older style |
| Yearly report | `/reports/yearly?year=` | panel, month table, category bars | year stepper / monthly, print | `report-yearly_*` | Charges column hidden on phones |

### Account and admin
| Screen | Route | Components | Actions | Screenshots |
|---|---|---|---|---|
| Profile | `/profile` | panel, print-header form, backup card | Save / backup, change password | `profile_*` |
| Change password (modal) | account menu, profile | 3 fields | Change password | `dialog_change-password_*` |
| Subscription | `/billing` | status panel, prices, payment form, history | Submit | `subscription_trial_*` |
| Payments (admin) | `/manage/payments` | panel, requests | Approve, Reject | `admin-payments_*` |
| Users (admin) | `/manage/users` | rows | Extend, Turn off/on | `admin-users_*` |

### Print pages (separate layout, A4)
`/day/{date}/print`, `/accounts/{id}/statement`, `/people/{id}/statement`, `/transactions/{id}/receipt`, `/transactions/print`, `/reports/monthly/print`, `/reports/yearly/print`. Screenshots `print_*`.

### States and overlays
Navigation drawer (`navigation_drawer_*`), filters open, delete confirm, success toast, validation error, empty states, expired read-only banner: `dialog_*`, `state_*`.

Not captured: password-reset email, Cloudflare Turnstile widget (no keys), the 403/404 error pages (framework defaults), a pop-up for attachment preview (files open in the browser).


---

## 4. Financial Logic (verified from code)

All figures in examples are invented demo data. **A redesign must not change these rules.**

### Entry types (`app/Models/Money/Transaction.php:46-55`)
| Type | Meaning | Account effect | Person effect | Needs |
|---|---|---|---|---|
| income | money earned | + | – | category |
| expense | money consumed | − | – | category |
| transfer | between own accounts | source −, destination + | – | two different accounts |
| lend | I give a loan | − | they owe me more (+) | person |
| borrow | I take a loan | + | I owe more (−) | person |
| collect | a loan comes back to me | + | they owe me less (−) | person |
| repay | I pay my debt | − | I owe less (+) | person |

### Charges and VAT
Every entry may carry `fee` and `vat`. Both are **always deducted from the main account**, on top of the amount, even for money-in types (`Transaction::effectOnAccount`, line 96). The destination of a transfer receives only the amount.

Example: transfer ৳8,000 with ৳25 charge: source −8,025, destination +8,000.

### Account balance
`current_balance = opening_balance + Σ(own side) + Σ(amounts transferred in)` where own side = `±amount − fee − vat` (`BalanceService::recalculate`). Always recomputed from all non-deleted entries (never incremented), triggered by `TransactionObserver` on every create, update, delete and restore, including the account an entry was moved away from. "Recalculate balances" rebuilds all. Includes future-dated entries. Negative balances are allowed (no overdraft check).

### Account types
cash, bank, mobile, investment, savings, other. **The type changes only the default icon and colour.** No type has special arithmetic.

### Opening balance
Per account (what was there before tracking) and per person (signed: + they owe me, − I owe them; entered as a positive number plus a direction).

### Totals (`ReportService`)
| Name on screen | Formula | Code |
|---|---|---|
| Available balance / "spendable" | Σ current_balance of **active** accounts with `include_in_total` | line 68 |
| With parked money | Σ current_balance of **all active** accounts | line 76 |
| Parked money | accounts with `include_in_total = false` (e.g. DPS, money held by others) | – |
| Real position | Available + (receivable − payable) | `dashboard.blade.php:41` |

Demo: available 3,24,328; with parked 4,44,328; receivable 3,500; payable 5,750 → real position 3,22,078.

### People: receivable and payable
`balance = opening + Σ(lend, repay) − Σ(borrow, collect)` (`Person::balance`, `ReportService::peopleBalances`, line 86).
- balance > 0: **পাবো** (receivable); < 0: **দিবো** (payable); 0: settled.
- receivable = Σ positive balances; payable = |Σ negative balances|; net = receivable − payable (line 120).
- No separate "loan" record: a loan is just entries against a person, netted. There is no per-loan settlement, instalment plan or interest. Repaying more than owed simply flips the sign.

Demo: lend 5,000, collect 1,500 → পাবো 3,500.

### Loan reminders (`ReminderService`)
For each person with an open balance: the earliest `due_date` of a `lend` (if they owe me) or `borrow` (if I owe) that is within 7 days or past. **A due date from an already repaid loan can still trigger while any balance remains in that direction.**

### Period summary (`ReportService::summary`, line 27)
- income = Σ amount of `income` only; expense = Σ amount of `expense` only. Loans are **not** income or expense.
- lent, borrowed, collected, repaid, transferred reported separately.
- **net ("Saved") = income − expense − fees − VAT** (line 63). Fees and VAT of every type, including transfers and loans, are included.
- entries = count of **all** entries of any type.

Demo month: 61,000 − 24,389 − 43 − 25 = **36,543**.

### Dashboard
| Element | Calculation | Source | Why useful | Duplicates | Phone behaviour / problem |
|---|---|---|---|---|---|
| Available balance | see Totals | accounts | the key number | Accounts page "spendable" | large, clear |
| Today in | today's income **+ borrowed + collected** | summary | cash movement | Day sheet | 2×2 grid |
| Today out | expense **+ lent + repaid + fees + VAT** | summary | cash movement | Day sheet | different definition from "month" tiles |
| Active accounts | count of active accounts | accounts | low value | account tiles below | takes a quarter of the grid |
| With parked money | all active balances | accounts | net holdings | Accounts page | label unclear |
| Reminders | due recurring (`next_date ≤ today`) + loans (above) | recurring, people | action needed | – | Post/Skip row squeezes at 320px |
| আয় (month) | income | summary | – | Reports | caption shows the count of **all** entries |
| খরচ (month) | expense; caption = fees+VAT | summary | – | Reports, Categories | – |
| এই মাসে থাকল + bar | net; bar = (expense+fees+VAT)/income % (`:43`) | summary | pace | Reports "Kept" | no bar when income is 0 |
| পাবো / দিবো | lending totals | people | debts | People page | – |
| Real position | above | – | – | – | label is jargon |
| Account tiles | each active account's current balance | accounts | where money is | Accounts, Day sheet | 2 columns, long with many accounts |
| People list | 6 largest non-zero balances | people | follow-up | পাবো/দিবো tiles, People page | colours differ from tiles (amber/indigo) |
| Last 6 months | income vs expense per month | monthlyTrend | trend | Reports 12 months | no values without hover |
| Where the money went | top 6 expense categories this month | categoryBreakdown | – | Reports | sub-categories separate |
| Recent entries | last 8 by date | transactions | check what was added | Transactions | read-only |
| Budgets | up to 5, by percent used | budgets | warning | Budgets page | – |
| Savings goals | up to 3 active | goals | motivation | Goals page | – |

**Opinion:** essential daily = available balance, today in/out, due reminders, add entry, month income/expense/saved, পাবো/দিবো. Secondary = account count, parked total, real position, trends, category bars, goals.

### Day sheet
Money in/out use the same cash definition as "Today". Day net = in − out. "Balance after this day" = `balanceAsOf` (line 246): opening balances plus all movements up to that date for accounts with `include_in_total` (**including inactive ones**, unlike "Available balance", so the two can differ).

### Accounts screen feed and statements (`StatementService`)
- Statement: brought forward = opening + effects before "from"; each row's running balance; in = Σ positive effects; out = Σ negative; closing.
- Combined feed: balance = sum over **all** non-deleted accounts, including excluded (parked) and inactive. So its "Balance (closing)" is larger than "spendable".
- Person statement: same method with person effects; "আমি দিয়েছি" = raised the balance, "আমি নিয়েছি" = lowered it.
- Rows are paginated 10 per page after balances are computed; shown newest first.

### Match to actual balance
Difference = actual − statement closing **as of today** (future-dated entries ignored). If ≥ 0.01, creates an ordinary income or expense in a "Balance Adjustment" category (`AccountController::reconcile`).

### Transfers
Excluded from income and expense; only their charges reduce "net".

### Recurring (`Recurring`, `RecurringController`)
- Post creates a normal entry (amount editable) dated `min(next_date, today)`, then advances. Skip only advances.
- Dates: n-th occurrence from the start date (no month overflow). A row lock and the shown due date stop double posting.
- Monthly commitment on the screen: weekly × 52/12, monthly × 1, yearly ÷ 12, amounts only (no fee/VAT).
- Demo: 1,200 monthly + 3,600 yearly → ৳1,500 per month.
- A posted lend/borrow gets no due date.

### Budgets (`BudgetController`)
- One per category per month. spent = Σ expense **amount** of exactly that category in the month (fees/VAT not counted; **sub-categories not rolled up**).
- The controller's percent = min(100, spent/limit) and drives sorting, the dashboard bars and the "Almost" (≥ 80%) state; over if spent > limit. The number printed on a budget card is calculated in the view **without** the cap (so it can read 104%); only the bar is capped.
- Totals count only budgeted categories. "Per day from here" = left ÷ days left including today.
- Demo: Food limit 5,000, spent 5,200 → Over by 200; ৳780 spent in sub-category "Restaurant" is not counted.

### Savings goals (`SavingsGoal`)
progress = linked account's current balance, else "saved so far"; percent = min(100, progress/target); remaining = max(0, target − progress); monthly needed = remaining ÷ months to target date, rounded up (view). A goal does not move or reserve money.

### Reports
Monthly: summary, previous month comparison, category totals (amount only), daily income/expense, account movement (cash effect incl. fees), 12-month trend. Yearly: calendar year summary, per month income, expense, charges, saved = income − expense − charges.

### Money formatting
`bd_number` (lakh/crore grouping), `taka` (৳ prefix, 0 decimals by default; statements use 2), `short_taka` (K/L/Cr) in a few places, `taka_in_words` on printed papers.

### How the concepts connect
```mermaid
flowchart LR
  E[Entry] -->|amount, fee, VAT| A[Account balance]
  E -->|person types| P[Person balance]
  E -->|income / expense| S[Period summary]
  E -->|expense category| B[Budget spent]
  A --> AV[Available / With parked]
  A -->|linked| G[Goal progress]
  P --> R[Receivable / Payable]
  AV --> RP[Real position]
  R --> RP
  RC[Recurring] -->|user taps Post| E
```

### Inconsistencies found in the logic (do not silently "fix" in a redesign)
1. "In/Out" means cash movement on Today and Day sheet, but earned/consumed on month tiles, Transactions and Reports.
2. Three different "total" scopes: available (active + counted), balance after a day (counted, any status), accounts feed (everything).
3. Budget spend ignores sub-categories, fees and VAT.


---

## 5. User Workflows

Step counts are taps/fields from the dashboard on a phone, derived from the screens. "Req" = required.

### Shared entry form
Entry points: bottom-bar **+**, sidebar "Add Entry", day sheet "Add"/quick add, account Deposit/Withdraw, person "Record payment", copy. Default type **Expense**, date today. Account is **not** preselected from the + button. Validation: browser required checks, then server messages shown under each field after a reload (the form keeps what was typed). New category/person can be typed in place. A preview shows the balance after saving and warns if it goes negative (it does not block).

| Workflow | Req inputs | Optional | Steps (approx.) | Friction | Simplification opportunity (Opinion) |
|---|---|---|---|---|---|
| Add expense | amount, account, category, description | date, reference, receipt, charge, VAT, note | 1 tap + 4 fields + Save (save is below the fold) | description mandatory; no default account; long form | amount-first keypad, remember last account/category, optional description, collapse extras |
| Add income | same, income category | same | + 1 tap to switch type | type chips | separate quick actions |
| Transfer | amount, from, to, description | charge etc. | type + 4 fields | description needed for a self-explaining action | auto-title "Cash → bKash" |
| Lend | amount, account, person, description | due date | type + 4–5 | "Lend/Borrow/Collect/Repay" are 4 similar words | ask from the person's page: "দিলাম / নিলাম" |
| Borrow | same | due date | same | same | same |
| Receive outstanding (collect) | amount, account, person, description | – | People → Record payment (pre-selects person and likely type) → fill | outstanding amount not pre-filled | offer "full amount" |
| Repay debt | same | – | same | same | same |

### Check available balance
Open app → dashboard, first card. 0 extra steps. Per account: scroll, or Accounts tab.

### Check today's expenses
Bottom bar "Day" → panel "Money out" (includes loans and charges). 1 tap.

### Review monthly expenses
Menu → Reports (2 taps), or dashboard "Report". Month picker or arrows. Category detail needs Budgets "খরচগুলো দেখুন" or Transactions filters.

### Find an old entry
History → period is this month by default → "All" or search. Results are rows with print/edit/delete; no detail view on this screen.

### Edit or delete
Transactions/Day: pencil or bin on the row (delete asks for confirmation; "cannot be undone" wording). Statements: pencil opens a details sheet → Edit/Copy/Receipt/Delete.

### Create account
Accounts → Add account → name*, type* (+ number, opening balance, colour, note, two checkboxes) → Save. Friction: "Count in my total" concept; colour picker.

### Create category
Menu → Categories → Expense/Income category → name*, type* (+ parent, colour, sort order, active). Or type it on the entry form.

### Create budget
Menu → Budgets → Set budget → category*, limit* → Save. "Copy last month" for later months. Applies to the month being viewed.

### Create savings goal
Menu → Savings Goals → Add goal → name*, target* (+ date, linked account or saved amount, status, note). Updating manual progress means editing the goal.

### Set up and handle recurring
Menu → Recurring → New → type, description, amount, account, category/person, repeats, first due date → Save. When due: dashboard reminder → check amount → Post or Skip (1 tap).

### Match a balance
Accounts → account → "Balance মিলান" → type actual → Adjust.

### Print or share a statement
Account/person → Print → choose period → "Print / Save as PDF". No direct share button.

### Review reports
Reports → monthly (default) → Yearly; Print; Export CSV (monthly).

### Sign up and pay (new subscriber)
Landing → sign up (5 fields) → dashboard with starter accounts and categories (trial). Later: Subscription → send money outside the app → submit plan, method, sender, transaction ID → wait for admin approval. No notification when approved.

### Typical day (as built)
Open → check balance → + → fill 4 fields → scroll → Save → lands on Day sheet. "Save & add another" supports entering several.


---

## 6. Design System Audit

### Verdict
**Partly centralised.** Colour and font tokens live in `resources/css/app.css` (`@theme`), and a handful of Blade components are shared. Buttons, inputs, tabs, tables and badges have **no component**: their Tailwind class strings are repeated in each view (often as local `$input`, `$field`, `$button` variables) and differ in small ways.

### Brand
- Name "MoneyTracker", Bengali tagline "আমার টাকার হিসাব".
- Logo (`components/logo.blade.php`, `resources/pwa/logo.svg`): rounded square, vermilion gradient #ff7a2f → #c22f06, white ৳ stroke, rising line #ffe5d3, gold coin #ffd166.

### Colour tokens
| Token | Hex |
|---|---|
| brand-50…900 | #fff4ed #ffe5d3 #ffc7a6 #ffa06e #ff7338 #f4510b #e14707 #c93c06 #9f3109 #7f2b0c |
| paper (app background) | #faf8f6 |
| theme-color (PWA) | #0f172a |

Tailwind palette used directly: slate-900 (dark panels, selected chips), slate/gray (text, borders), emerald (money in), rose (money out, errors), amber (warnings, "almost", পাবো on People), indigo (দিবো on People, transfers), cyan (some tiles).
Project rule: brand = interface; emerald/rose = money in/out only.
Rule breaks seen: emerald status box on auth pages; budget "On track" chip is emerald; People uses amber/indigo for পাবো/দিবো while dashboard and People's own panel use emerald/rose; person statement uses brand/indigo.

Account default colours: cash #16a34a, bank #2563eb, mobile #db2777, investment #7c3aed, savings #0891b2, other #64748b. Categories have user colours (starter set of 19).

SweetAlert2 buttons use their own colours: #e11d48 (delete), #d33 (error), #3085d6 (blue, info), #f6c23e (yellow, warning).

### Typography
- One family: **Hind Siliguri** 400/500/600/700 for Bengali and English (`--font-sans`).
- Sizes in use (class occurrences in views): text-xs (12px) ×205, text-sm (14px) ×188, base ×14, lg ×22, xl ×15, 2xl–5xl rare; a few `text-[11px]`, `text-[10px]`, `text-[9px]` (chart labels).
- Weights: mostly semibold and bold; very little regular text hierarchy.
- Figures: `tabular-nums`.
- Bengali renders at the same px size as Latin and looks visually smaller at 11–12px (**Opinion**).

### Spacing, radius, shadow
- Spacing: Tailwind scale; page padding 16px phone, 24px desktop; card gap 12–16px.
- Radius (occurrences): lg 142, full 44, xl 28, 2xl 19, md 5, 3xl 1. Cards are rounded-xl in some places and rounded-2xl in others.
- Shadow: sm ×19, md ×10, lg ×3, xl ×2, 2xl ×5.

### Components (`resources/views/components`)
| Component | Use |
|---|---|
| `money/hero` | dark panel with figures; most screens |
| `money/card` | titled box with orange left bar |
| `money/stat` | tinted tile with icon (now only on monthly report) |
| `money/modal` | centred dialog, bottom sheet on phones |
| `money/txn-form` | the entry form |
| `money/txn-row` | entry row, optional actions |
| `money/type-badge` | coloured type chip |
| `money/empty` | empty state with optional button |
| `logo` | mark and wordmark |
Partials: `_entry-modal`, `_entry-workspace` (details sheet), `_ledger-toolbar`, `_ledger-pages`, `_reminders`, `layout/*`.

### Element notes
- **Buttons:** primary brand-700, white; also brand-500 on landing; secondary bordered; dark-panel buttons white or white/10; Deposit mint and Withdraw pink on statements. Heights vary 32–48px.
- **Cards:** at least four styles: titled card (orange bar), white tile, account card with coloured left edge (Accounts) vs coloured top edge (Dashboard), tinted stat tile.
- **Tables:** statement tables with sticky nothing; fold into stacked rows below 640px (`.stack-table` in `app.css`).
- **Inputs:** bordered, brand focus ring; 16px forced below 768px; native selects, date, month, colour and file controls.
- **Dropdowns:** native only, except the account menu.
- **Tabs:** section pills (`layout/nav-pills`), segmented period controls, type chips, side filters: four patterns.
- **Modals/drawers:** one modal component plus two hand-built sheets; left drawer on phones with backdrop.
- **Header/sidebar/bottom bar:** `layout/header`, `layout/sidebar`, `layout/bottom-nav`.
- **Toasts:** SweetAlert2 toast top-right for success; modal alerts for error/info/warning.
- **Loading:** none beyond disabling a few buttons and "Saving…" in the password modal. No skeletons or spinners.
- **Empty:** `money/empty` used widely.
- **Errors:** inline field messages (rose); no error summary on the entry form; framework 404/403/500 pages.
- **Mobile-specific:** bottom bar with raised +, bottom sheets, stacked statement rows, PWA install.
- **Icons:** Font Awesome solid.
- **Print:** separate stylesheet block `.print-page` in `app.css`; A4; navy headers.

### Inconsistencies to resolve
Card and radius variants; পাবো/দিবো colours; "Debit (in)/Credit (out)" vs "Money in/out" vs "আয়/খরচ" vs "Received/Paid"; mixed Bengali/English labels; row actions (3 icons) vs single pencil; confirm dialogs and alerts styled unlike the app.


---

## 7. UI/UX Findings

Method: real Chrome. Each route rendered in a same-origin frame at 1440, 1280, 768, 390 and 320px; screenshots taken and DOM measured. The browser window itself could not be narrowed, so phone and tablet widths are frame widths: touch behaviour, the on-screen keyboard, iOS Safari and a physical device were **not** tested. Colour contrast and screen-reader behaviour were not measured.

### Measured (signed in, demo data)
- Horizontal page overflow: **none** on any measured route at any of the five widths.
- Inputs without a label: 0. Icon-only links/buttons without an accessible name: 0.
- Controls smaller than 40×40px inside page content (390px width, small/total): dashboard 10/28, day 13/37, transactions 32/45, add entry 26/36, accounts 21/45, account statement 26/53, people 17/29, categories 42/47, recurring 15/20, budgets 14/27, monthly report 33/40.
- Page height at 390px: dashboard 3,918px; account statement 2,774; monthly report 2,570; day 2,371; accounts 2,272; add entry 2,253.
- Figures that wrap onto two lines: account statement (1 at 1280, 4 at 768, 2 at 320), transactions (3 at 768), dashboard, day and person statement (1 at 768), yearly report (2 at 768).

### Critical
None found that blocks use or loses data.

### High
| # | Screen / component | Finding | Evidence |
|---|---|---|---|
| H1 | Hero panel figures (`components/money/hero.blade.php:45`, `break-all`) | Large amounts break **inside the number** (e.g. "৳3,38,000.0 / 0"), which can be misread | `account-statement_mobile-320_*`, `_tablet-768_*`, `_laptop-1280_table` |
| H2 | Add entry (`txn-form`) | 2,253px tall on a phone; 7 type chips, then amount, date, account, category, description before extras; Save far below the fold | `add-entry_*` |
| H3 | Transactions and Day sheet rows (`txn-row`) | Print, edit and **delete** icons on every row; noisy and easy to mis-tap; rows are not tappable | `transactions_mobile-390_rows`, `day-sheet_mobile-390` |
| H4 | Terminology | Same idea named differently: Debit (in)/Credit (out), Money in/out, আয়/খরচ, Received/Paid today, Deposit/Withdraw, আমি দিয়েছি/নিয়েছি, "Real position", "With parked money" | multiple |
| H5 | "In/Out" definitions | Today/Day include loans; month tiles do not. Nothing on screen says so | financial logic report |
| H6 | Monthly report, day-by-day chart | The chart has its own vertical scrollbar on desktop, and vertical + horizontal on phones; only 14 days visible | `report-monthly_*` |
| H7 | Budgets | Sub-category spending silently not counted in the parent budget | `budgets_desktop-1440` (Food 5,200 while Restaurant 780 excluded) |

### Medium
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

### Low
- L1 Drawer on phones is a long list; no user block, profile or sign-out in it.
- L2 "Sort order", "Reference", "Include in total" are system words.
- L3 Voucher/receipt print says "Authorised signature" and "Voucher", business wording for a personal app.
- L4 Auth pages use a different background and no show-password control.
- L5 Charts show values only on hover (not available on touch).
- L6 Goals have no "add money" action; progress is edited in the full form.
- L7 Month/year captions like "Jan 26" can be read as 26 January.
- L8 Empty yearly months fill the table with ৳0 rows.
- L9 Landing mock-up appears below the fold on phones.

### Missing states
Offline entry, error pages in the app's style, loading states, restore/undo after delete, "no search results" on People cards (**Assumption:** not seen).


---

## 8. Technical Constraints, Data Model and Safe Redesign

### Product assessment (Opinion)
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

### Database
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

### Frontend files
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

### Testing and automation
- `composer check` = Pint + Larastan + PHPUnit; Husky runs it before push. Tests use a separate `_testing` database and **wipe it**; `tests/TestCase.php` refuses any other database.
- No browser test suite (no Dusk or Playwright in the project). UI checks are manual.
- Several tests assert **visible text and attributes** (e.g. "Edit Food", "Delete" absence on dashboard, "Renew", "Balance after this day", Bengali labels). Renaming labels needs test updates.

### Project rules that constrain a redesign
Tailwind only (the offline page stays inline); every query user-scoped with a 404 test; additive migrations; brand vs money colours; push to `main` deploys.

### Where UI work can break money logic
- `txn-form` field names, `disabled` toggling by type, and hidden-field clearing (`TransactionRequest::prepareForValidation`).
- `return_to` and `return_account_id` hidden fields control redirects.
- Statement order, pagination and running balances come from `StatementService` + `ReadsPeriod`; do not re-sort or filter rows in the view.
- Recurring Post/Skip must send the shown `due` date (double-post protection).
- Person form sends a positive amount plus `balance_direction`.
- Unchecked checkboxes mean false (`is_active`, `include_in_total`): a form that omits them deactivates records.
- Figures computed in Blade (real position, spent share, recurring monthly, goal monthly) live in views; move carefully.
- `EntryCard` supplies the details sheet.
- Delete goes through `data-confirm-delete`.

### Implementing a redesign safely (recommendation)
1. Keep routes, controllers, requests and services unchanged.
2. Introduce missing components first (button, input, tabs, row, stat, sheet), then restyle screens one at a time.
3. Fix the number-wrapping issue early; it is in one component.
4. Keep input names and form actions identical; keep print views separate.
5. Verify each screen at 320, 390, 768, 1280 and 1440, with large amounts and Bengali text, and run `composer check`.
6. Decide terminology (one Bengali/English glossary) before layout work.
