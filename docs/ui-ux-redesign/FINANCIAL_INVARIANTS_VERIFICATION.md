# Financial Invariants Verification

## How it was checked
1. **No logic changed.** `git diff f81fe79..HEAD` is empty for `app/Services`, `app/Models`, `app/Observers`, `app/Http/Requests`, `app/Helpers`, `routes`, `database`, `config`, `bootstrap`.
2. **Tests:** 129 pass (550 assertions), including balance, statement, report, planning and isolation tests.
3. **On screen, with demo data:**

| Invariant | Observed |
|---|---|
| Net = income − expense − all fees − all VAT | 61,000 − 32,040 − 68 = 28,892, shown on Home and Report |
| Day "money out" includes lending, repayment, fees, VAT | 60 + 499 + 25 = 584 |
| Person balance | lend 5,000 − collect 1,500 = পাবো 3,500 |
| Budget counts exact category only | Food 5,200 of 5,000 (104%); child "Restaurant" not counted |
| Available excludes flagged accounts | Home and Accounts both 3,25,588; excluded shown separately |
| Different total scopes remain | Day Book closing (3,26,688) differs from Available (3,25,588) because it counts inactive accounts and ignores future entries; each is labelled |
| Reconcile writes an ordinary entry | "Balance adjustment" appeared in the account |
| Recurring: manual post, advances once | Post moved the due bill a month; Skip advanced the next |

## Form contract
All field names unchanged; the seven `type` values are submitted as before; both `category_id` selects stay mutually disabled; folded fields are hidden (still sent) not removed; `return_to`, `return_account_id`, `due`, `balance_direction`, `include_in_total`, `is_active` behave as before. All seven types, "save & add another", edit with a receipt upload, copy and delete were submitted through the browser.

## Not changed on purpose (rule proposals, need approval)
See REMAINING_ISSUES.md, "Business rules".
