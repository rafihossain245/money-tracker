# User Workflows

Step counts are taps/fields from the dashboard on a phone, derived from the screens. "Req" = required.

## Shared entry form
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

## Check available balance
Open app → dashboard, first card. 0 extra steps. Per account: scroll, or Accounts tab.

## Check today's expenses
Bottom bar "Day" → panel "Money out" (includes loans and charges). 1 tap.

## Review monthly expenses
Menu → Reports (2 taps), or dashboard "Report". Month picker or arrows. Category detail needs Budgets "খরচগুলো দেখুন" or Transactions filters.

## Find an old entry
History → period is this month by default → "All" or search. Results are rows with print/edit/delete; no detail view on this screen.

## Edit or delete
Transactions/Day: pencil or bin on the row (delete asks for confirmation; "cannot be undone" wording). Statements: pencil opens a details sheet → Edit/Copy/Receipt/Delete.

## Create account
Accounts → Add account → name*, type* (+ number, opening balance, colour, note, two checkboxes) → Save. Friction: "Count in my total" concept; colour picker.

## Create category
Menu → Categories → Expense/Income category → name*, type* (+ parent, colour, sort order, active). Or type it on the entry form.

## Create budget
Menu → Budgets → Set budget → category*, limit* → Save. "Copy last month" for later months. Applies to the month being viewed.

## Create savings goal
Menu → Savings Goals → Add goal → name*, target* (+ date, linked account or saved amount, status, note). Updating manual progress means editing the goal.

## Set up and handle recurring
Menu → Recurring → New → type, description, amount, account, category/person, repeats, first due date → Save. When due: dashboard reminder → check amount → Post or Skip (1 tap).

## Match a balance
Accounts → account → "Balance মিলান" → type actual → Adjust.

## Print or share a statement
Account/person → Print → choose period → "Print / Save as PDF". No direct share button.

## Review reports
Reports → monthly (default) → Yearly; Print; Export CSV (monthly).

## Sign up and pay (new subscriber)
Landing → sign up (5 fields) → dashboard with starter accounts and categories (trial). Later: Subscription → send money outside the app → submit plan, method, sender, transaction ID → wait for admin approval. No notification when approved.

## Typical day (as built)
Open → check balance → + → fill 4 fields → scroll → Save → lands on Day sheet. "Save & add another" supports entering several.
