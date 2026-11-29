# Financial Logic (verified from code)

All figures in examples are invented demo data. **A redesign must not change these rules.**

## Entry types (`app/Models/Money/Transaction.php:46-55`)
| Type | Meaning | Account effect | Person effect | Needs |
|---|---|---|---|---|
| income | money earned | + | – | category |
| expense | money consumed | − | – | category |
| transfer | between own accounts | source −, destination + | – | two different accounts |
| lend | I give a loan | − | they owe me more (+) | person |
| borrow | I take a loan | + | I owe more (−) | person |
| collect | a loan comes back to me | + | they owe me less (−) | person |
| repay | I pay my debt | − | I owe less (+) | person |

## Charges and VAT
Every entry may carry `fee` and `vat`. Both are **always deducted from the main account**, on top of the amount, even for money-in types (`Transaction::effectOnAccount`, line 96). The destination of a transfer receives only the amount.

Example: transfer ৳8,000 with ৳25 charge: source −8,025, destination +8,000.

## Account balance
`current_balance = opening_balance + Σ(own side) + Σ(amounts transferred in)` where own side = `±amount − fee − vat` (`BalanceService::recalculate`). Always recomputed from all non-deleted entries (never incremented), triggered by `TransactionObserver` on every create, update, delete and restore, including the account an entry was moved away from. "Recalculate balances" rebuilds all. Includes future-dated entries. Negative balances are allowed (no overdraft check).

## Account types
cash, bank, mobile, investment, savings, other. **The type changes only the default icon and colour.** No type has special arithmetic.

## Opening balance
Per account (what was there before tracking) and per person (signed: + they owe me, − I owe them; entered as a positive number plus a direction).

## Totals (`ReportService`)
| Name on screen | Formula | Code |
|---|---|---|
| Available balance / "spendable" | Σ current_balance of **active** accounts with `include_in_total` | line 68 |
| With parked money | Σ current_balance of **all active** accounts | line 76 |
| Parked money | accounts with `include_in_total = false` (e.g. DPS, money held by others) | – |
| Real position | Available + (receivable − payable) | `dashboard.blade.php:41` |

Demo: available 3,24,328; with parked 4,44,328; receivable 3,500; payable 5,750 → real position 3,22,078.

## People: receivable and payable
`balance = opening + Σ(lend, repay) − Σ(borrow, collect)` (`Person::balance`, `ReportService::peopleBalances`, line 86).
- balance > 0: **পাবো** (receivable); < 0: **দিবো** (payable); 0: settled.
- receivable = Σ positive balances; payable = |Σ negative balances|; net = receivable − payable (line 120).
- No separate "loan" record: a loan is just entries against a person, netted. There is no per-loan settlement, instalment plan or interest. Repaying more than owed simply flips the sign.

Demo: lend 5,000, collect 1,500 → পাবো 3,500.

## Loan reminders (`ReminderService`)
For each person with an open balance: the earliest `due_date` of a `lend` (if they owe me) or `borrow` (if I owe) that is within 7 days or past. **A due date from an already repaid loan can still trigger while any balance remains in that direction.**

## Period summary (`ReportService::summary`, line 27)
- income = Σ amount of `income` only; expense = Σ amount of `expense` only. Loans are **not** income or expense.
- lent, borrowed, collected, repaid, transferred reported separately.
- **net ("Saved") = income − expense − fees − VAT** (line 63). Fees and VAT of every type, including transfers and loans, are included.
- entries = count of **all** entries of any type.

Demo month: 61,000 − 24,389 − 43 − 25 = **36,543**.

## Dashboard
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

## Day sheet
Money in/out use the same cash definition as "Today". Day net = in − out. "Balance after this day" = `balanceAsOf` (line 246): opening balances plus all movements up to that date for accounts with `include_in_total` (**including inactive ones**, unlike "Available balance", so the two can differ).

## Accounts screen feed and statements (`StatementService`)
- Statement: brought forward = opening + effects before "from"; each row's running balance; in = Σ positive effects; out = Σ negative; closing.
- Combined feed: balance = sum over **all** non-deleted accounts, including excluded (parked) and inactive. So its "Balance (closing)" is larger than "spendable".
- Person statement: same method with person effects; "আমি দিয়েছি" = raised the balance, "আমি নিয়েছি" = lowered it.
- Rows are paginated 10 per page after balances are computed; shown newest first.

## Match to actual balance
Difference = actual − statement closing **as of today** (future-dated entries ignored). If ≥ 0.01, creates an ordinary income or expense in a "Balance Adjustment" category (`AccountController::reconcile`).

## Transfers
Excluded from income and expense; only their charges reduce "net".

## Recurring (`Recurring`, `RecurringController`)
- Post creates a normal entry (amount editable) dated `min(next_date, today)`, then advances. Skip only advances.
- Dates: n-th occurrence from the start date (no month overflow). A row lock and the shown due date stop double posting.
- Monthly commitment on the screen: weekly × 52/12, monthly × 1, yearly ÷ 12, amounts only (no fee/VAT).
- Demo: 1,200 monthly + 3,600 yearly → ৳1,500 per month.
- A posted lend/borrow gets no due date.

## Budgets (`BudgetController`)
- One per category per month. spent = Σ expense **amount** of exactly that category in the month (fees/VAT not counted; **sub-categories not rolled up**).
- The controller's percent = min(100, spent/limit) and drives sorting, the dashboard bars and the "Almost" (≥ 80%) state; over if spent > limit. The number printed on a budget card is calculated in the view **without** the cap (so it can read 104%); only the bar is capped.
- Totals count only budgeted categories. "Per day from here" = left ÷ days left including today.
- Demo: Food limit 5,000, spent 5,200 → Over by 200; ৳780 spent in sub-category "Restaurant" is not counted.

## Savings goals (`SavingsGoal`)
progress = linked account's current balance, else "saved so far"; percent = min(100, progress/target); remaining = max(0, target − progress); monthly needed = remaining ÷ months to target date, rounded up (view). A goal does not move or reserve money.

## Reports
Monthly: summary, previous month comparison, category totals (amount only), daily income/expense, account movement (cash effect incl. fees), 12-month trend. Yearly: calendar year summary, per month income, expense, charges, saved = income − expense − charges.

## Money formatting
`bd_number` (lakh/crore grouping), `taka` (৳ prefix, 0 decimals by default; statements use 2), `short_taka` (K/L/Cr) in a few places, `taka_in_words` on printed papers.

## How the concepts connect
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

## Inconsistencies found in the logic (do not silently "fix" in a redesign)
1. "In/Out" means cash movement on Today and Day sheet, but earned/consumed on month tiles, Transactions and Reports.
2. Three different "total" scopes: available (active + counted), balance after a day (counted, any status), accounts feed (everything).
3. Budget spend ignores sub-categories, fees and VAT.
