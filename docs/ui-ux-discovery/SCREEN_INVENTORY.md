# Screen Inventory

Navigation shell (signed in): desktop left sidebar (Daily / Money / Planning / Admin or Account) + top bar (page title, date, account menu) + section tabs. Phone: top bar with menu button (drawer), bottom bar (Home, Day, +, History, Accounts). Section tabs are hidden on phones for the Daily group only.

Most screens start with a dark "hero panel" (title, subtitle, actions, 4–7 figures). Screenshot names are in `screenshots/`.

## Public and authentication
| Screen | Route | Main content / actions | Forms | Screenshots | Problems seen |
|---|---|---|---|---|---|
| Landing | `/` | marketing sections; Sign up / Sign in | – | `public_landing_*` | Phone mock-up starts below the fold on mobile |
| Sign in | `/login`, `/admin/login` | sign in, forgot, sign up link | email, password, remember | `auth_login_*` | No show-password |
| Sign up | `/register` | create account | 5 fields | `auth_register_*` | 404 when sign-up is closed |
| Forgot password | `/forgot-password` | send link | email | `auth_forgot-password_*` | – |
| Reset password | `/reset-password/{token}` | set new password | 3 fields | `auth_reset-password_*` | – |
| Offline | `/offline` | retry | – | `public_offline_*` | – |

## Daily
| Screen | Route | Components | Primary / secondary actions | Screenshots | Desktop vs mobile, problems |
|---|---|---|---|---|---|
| Dashboard | `/dashboard` | panel, reminders, month tiles, lending tiles, account tiles, people, 2 charts, recent entries, budgets, goals | Add entry / Today's sheet; Post, Skip | `dashboard_*` | Desktop 2–3 columns. Mobile one long column; reminder row squeezes at 320px |
| Day sheet | `/day/{date?}` | panel with 4 figures, numbered rows, quick-add, balances, recent days | Add entry / prev, next, pick date, print | `day-sheet_*` | Three icons on every row on phones; side column moves below |
| Transactions | `/transactions` | panel with 5 figures, search, presets, dates, filters, rows | Add entry / CSV, print, filters | `transactions_*` | First row appears only after scrolling on phones; 3 icons per row |
| Add entry | `/transactions/create` | type chips (7), fields by type, balance preview, recent list | Save / Save & add another | `add-entry_*` | Long form; on phones Save is far below the fold |
| Edit entry | `/transactions/{id}/edit` | same form | Save changes / copy, receipt, delete | `edit-entry_*` | – |
| Entry pop-up (modal) | on statements and accounts | same form in a sheet | Deposit / Withdraw / Transfer / Cancel | `dialog_add-entry-popup_*` | Very tall |
| Entry details (modal) | statements, accounts | facts, debit/credit table | Edit, Copy, Receipt, Delete | `dialog_entry-details_*` | "Debit/Credit" wording |

## Money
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

## Planning
| Screen | Route | Components | Actions | Screenshots | Problems |
|---|---|---|---|---|---|
| Recurring | `/recurring` | panel, inline new/edit form, cards | New / post, skip, edit, delete | `recurring_*` | Post available before due date |
| Budgets | `/budgets?month=` | panel with progress, month stepper, filter, cards, unbudgeted list | Set budget / copy last month, edit, delete | `budgets_*` | Panel fills the first phone screen |
| Savings goals | `/goals` | panel, ring cards | Add goal / edit, delete | `savings-goals_*` | No "add money" action |
| Monthly report | `/reports/monthly?month=` | panel, 4 coloured tiles, day chart, category bars, account table, 12-month chart | month stepper / yearly, print, export | `report-monthly_*` | Day chart shows its own scrollbars; tiles use an older style |
| Yearly report | `/reports/yearly?year=` | panel, month table, category bars | year stepper / monthly, print | `report-yearly_*` | Charges column hidden on phones |

## Account and admin
| Screen | Route | Components | Actions | Screenshots |
|---|---|---|---|---|
| Profile | `/profile` | panel, print-header form, backup card | Save / backup, change password | `profile_*` |
| Change password (modal) | account menu, profile | 3 fields | Change password | `dialog_change-password_*` |
| Subscription | `/billing` | status panel, prices, payment form, history | Submit | `subscription_trial_*` |
| Payments (admin) | `/manage/payments` | panel, requests | Approve, Reject | `admin-payments_*` |
| Users (admin) | `/manage/users` | rows | Extend, Turn off/on | `admin-users_*` |

## Print pages (separate layout, A4)
`/day/{date}/print`, `/accounts/{id}/statement`, `/people/{id}/statement`, `/transactions/{id}/receipt`, `/transactions/print`, `/reports/monthly/print`, `/reports/yearly/print`. Screenshots `print_*`.

## States and overlays
Navigation drawer (`navigation_drawer_*`), filters open, delete confirm, success toast, validation error, empty states, expired read-only banner: `dialog_*`, `state_*`.

Not captured: password-reset email, Cloudflare Turnstile widget (no keys), the 403/404 error pages (framework defaults), a pop-up for attachment preview (files open in the browser).
