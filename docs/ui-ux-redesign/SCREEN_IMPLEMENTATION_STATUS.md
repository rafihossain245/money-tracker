# Screen implementation status

Baseline: branch rafi, f81fe79, 129 tests passing. Now: 307c1ce, 129 tests passing. "Before" screenshots: screenshots/before (discovery set); "after": screenshots/after.

Status words: implemented, verified (seen in a browser), partial, not started.

| Area | Status | Notes |
|---|---|---|
| Foundation: terms (lang/en/terms.php), CSS pieces, amount, page header, card, modal, dialogs | implemented | |
| Shell: side menu, header, phone bar + More sheet | verified (390, 1440) | section tabs and drawer removed |
| Entry form (all 7 types), entry pop-up, create, edit | verified | all types submitted in the browser |
| Transaction row + details sheet | verified | |
| Transactions, Day Book | verified 390/320 | |
| Dashboard | verified 390/1440 | |
| Accounts, statements, reconcile | verified 390/320 | rows with overflow menu, live difference on reconcile |
| People, person statement | verified 390 | four debt actions on a person |
| Categories | verified 390 | colour and order under advanced |
| Recurring, Budgets, Goals, Reports | verified 390 (yearly 320), monthly 1440 | day chart no longer scrolls; tables fold on phones |
| Profile, Subscription, Admin | partial | shared styles and header; verified by screenshot |
| Auth, Landing, Offline, Print | partial | password reveal, surfaces, print wording; landing unchanged; offline colour only; print pages load, output not reviewed |

## Test strings changed (same intent)
- Dashboard: no row-level delete, rows open details (PagesTest)
- 'Balance after this day' -> 'দিনশেষে ব্যালেন্স' (PagesTest)
- 'Reminders' -> 'মনে রাখুন' (PlanningTest)
- 'Money in/out', 'Deposit', 'Withdraw' -> cash_in/cash_out terms, 'আয় যোগ', 'খরচ যোগ'
- 'পাবো — they owe me' / 'দিবো — I owe them' -> data-side="receivable|payable"
- 'Opening balance</td>', 'Balance brought forward', 'Balance মিলান' -> terms

## Found while building (fixed)
- data-confirm-delete-message was never read, so account/person/category delete
  dialogs showed the generic text. Now the text is on data-confirm-delete.
## Found while building (not changed)
- BalanceService casts to float: a balance at the very top of decimal(15,2)
  (9999999999999.99) rounds up and overflows. Input is capped far below that.
- 'Day by day' -> 'দিন ধরে', 'Debt repaid' -> terms.repay, 'Month by month' -> 'মাস ধরে'
