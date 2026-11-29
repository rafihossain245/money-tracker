# Module Inventory

Source: `routes/web.php` and `app/Http/Controllers`. All modules listed are implemented. "Limits" are verified from code unless marked **Opinion**.

## 1. Landing (public)
`HomeController`, `resources/views/landing.blade.php`
- Purpose: explain the product; signed-in visitors are redirected to the dashboard.
- Shows: hero with a phone mock-up (made-up figures), 3 steps, 6 features, statement and lending sections, pricing, FAQ, final call to action.
- Rules: sign-up buttons and trial bar appear only when sign-up is open; pricing only when a plan has a price.
- Limits: no contact details, terms or privacy page.

## 2. Authentication
`Auth/*Controller`, `resources/views/auth`
- Pages: sign in, sign up, forgot password, reset password; change password is a modal.
- Inputs: sign in (email, password, remember); sign up (name, email, phone optional, password 8+, confirm); reset (email, password, confirm).
- Limits: no show-password toggle, no email verification, no 2FA; auth pages use a different background (`bg-gray-100`) from the app.

## 3. Dashboard
`Money/DashboardController`. Calculations are in the financial logic report, "Dashboard".
- Shows: balance panel, reminders, month figures, lending figures, account cards, people list, 6-month bars, category bars, recent entries, budgets, goals.
- Actions: add entry, open today's sheet (desktop), post/skip due recurring items.
- Limits: very long (about 3,900px at 390px width); no choice of period.

## 4. Day Sheet
`Money/DaySheetController`, `money/day.blade.php`
- Purpose: one date's entries, numbered like a paper page.
- Shows: money in, money out, day net, balance after the day, entries, current account balances, last 14 days that have entries.
- Actions: previous/next/pick date, print, add entry, collapsible quick-add form, per-row receipt/edit/delete.
- Limits: "Account balances" are today's even when viewing a past day (labelled "Right now").

## 5. Transactions
`Money/TransactionController`, `TransactionRequest`, `TransactionSearch`
- Pages: list, add, edit, print list; attachment view.
- Entry types: income, expense, transfer, lend, borrow, collect, repay.
- Inputs: type, amount*, date*, account*, to account (transfer*), category (income/expense*), person (lend/borrow/collect/repay*), due date (lend/borrow, optional), description*, reference, receipt file (jpg/png/webp/pdf ≤4MB), charge, VAT, note. A new category or person can be typed instead of picked.
- Filters: period presets, from/to, search (title, note, reference, account, category, person, exact amount), type, account, category, person.
- Actions: save, save & add another, copy, edit, delete, receipt, CSV export, print.
- Helpers: live "balance after saving" preview; recently added list on the add page.
- Limits: 10 per page; default period is this month; delete is a soft delete with no restore screen; one attachment per entry.

## 6. Accounts
`Money/AccountController`, `StatementService`
- Pages: all accounts (cards + combined feed, default last 14 days), one account's statement, printed statement.
- Types: cash, bank, mobile banking, investment, savings, other.
- Inputs: name*, type*, account number, opening balance, colour, note, count in my total, active. (`sort_order` is accepted by the server.)
- Actions: add, edit, delete (deactivates instead if it has entries), recalculate balances, deposit, withdraw, match to actual balance ("Balance মিলান"), print.
- Limits: no archive view; no drag ordering.

## 7. People (lending)
`Money/PersonController`
- Pages: people cards, one person's statement, printed statement.
- Inputs: name*, relation (Family, Friend, Colleague, Neighbour, Business, Other), phone, opening balance + direction (পাবো/দিবো), note, active.
- Filters: client-side name search; All / পাবো / দিবো / Settled.
- Actions: add, edit, delete (deactivates if used), record payment (opens add entry pre-filled), statement.
- Limits: no pagination of people; no reminder messages to the person; no interest.

## 8. Categories
`Money/CategoryController`
- Inputs: name*, type* (income/expense), parent (one level), colour, sort order, active.
- Shows: this month's amount per category.
- Limits: amounts are not rolled up into parents; no icon picker (column exists); a new user starts with 12 expense and 7 income categories (`StarterData`).

## 9. Recurring
`Money/RecurringController`, `RecurringRequest`
- Inputs: type, description, amount, account(s), category/person, repeats (weekly, monthly, yearly), first due date, charge, VAT, note, active.
- Actions: post (amount editable), skip, edit, delete.
- Rules: nothing posts automatically.
- Limits: no push notification; Post is offered even before the due date.

## 10. Budgets
`Money/BudgetController`
- Inputs: category*, monthly limit*.
- Shows: budgeted, spent, left, per day from here, per-category progress (Over ≥ limit, Almost ≥80%, On track), spending that has no budget.
- Actions: set/change, remove, copy last month, month navigation, status filter, open that category's entries.
- Limits: expense only; sub-category spending does not count toward the parent's budget; no weekly budgets or rollover.

## 11. Savings Goals
`Money/GoalController`, `SavingsGoal`
- Inputs: name*, target*, target date, linked account or manual "saved so far", status (active, achieved, archived), note.
- Shows: ring progress, remaining, needed per month.
- Limits: no contribution history; status is changed by hand; two goals linked to one account both count its whole balance.

## 12. Reports
`Money/ReportController`, `ReportService`
- Pages: monthly (with print and CSV), yearly (with print).
- Shows: income, expense, saved, charges, change vs previous period, loan movements, day-by-day bars, category split, account movement, 12-month trend.
- Limits: no custom range report, no per-category trend.

## 13. Profile and backup
`Money/ProfileController`
- Inputs: name*, phone, address (printed on every statement).
- Actions: download JSON backup, change password, open subscription.
- Limits: email cannot be changed; no restore; receipts are not in the backup. **There is no separate Settings screen.**

## 14. Subscription (billing)
`BillingController`
- Shows: status and days left, plan prices, payment numbers, payment history.
- Inputs: plan, method (bKash/Nagad/Bank), sender number, transaction ID, screenshot (optional).
- Limits: manual verification only; no payment gateway, invoices or notifications.

## 15. Admin
`AdminController`
- Payments: pending first; approve, reject with reason, view screenshot; totals.
- Users: status, extend by 1/3/6/12 months, turn off/on.
- Limits: no user search; no audit log of manual extensions.

## 16. PWA / offline
`PwaController`: manifest (with shortcuts "Add entry", "Day sheet"), service worker that shows an offline page when navigation fails. **No offline data entry.**

## Cross-cutting
Reminders (due recurring items, and loans due within 7 days or overdue) appear on the dashboard only. Toasts and alerts use SweetAlert2.
