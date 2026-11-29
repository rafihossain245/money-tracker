# Remaining Issues

## Design, not done or partial
- Wording is still mixed in many places (Edit, Save, Account, Category, period chips, "Expenses by category", report change line, auth and admin screens).
- Landing page, subscription and admin screens only inherited the shared styles; no dedicated redesign.
- Recent-account or amount suggestions, suggested full-amount repayment, balance hide toggle: not built.
- Transfer preview shows before/after balances, not a separate line for the charge.
- Statement tables below 640px stack; between 640 and 1279px they may scroll sideways inside their box.
- Home is shorter but still about three phone screens.
- The accounts list is long with many accounts (one row each).
- Add/edit dialogs for accounts, people, categories, goals and budgets keep their earlier field layout.
- No loading indicator on page navigation.
- Categories list still shows edit and delete icons per row.
- Print pages: words updated; layout unchanged and not re-photographed.

## Technical notes
- `EntryCard` data is printed into the page for each row.
- Read-only hiding is done with CSS; the server remains the guard.
- A balance at the very top of decimal(15,2) overflows because `BalanceService` uses floats (input is capped far lower).
- Alpine, SweetAlert2 and Font Awesome still come from CDNs.

## Business rules: proposals only, nothing changed
1. Let a parent category's budget include its sub-categories.
2. Use one meaning of "in/out" (today counts loans, the month does not).
3. Align the three "total" scopes (available, day closing, accounts feed).
4. Loan reminders can fire from an already repaid loan's due date.
5. Description could be optional, or default to the category.
6. Recurring "Post" before the due date could ask first.
