# MoneyTracker

A personal money manager that replaces the paper হিসাব — the daily notebook page
where the day's entries get written one line at a time, with the account boxes
and the "কে কত পাবে" list underneath.

Built on Laravel 12 + Tailwind 4. Single sign-in, everything scoped to the
signed-in user.

---

## Getting in

Run `php artisan db:seed` on a fresh install. It creates the admin login and
prints a random password once (or uses `SEED_ADMIN_PASSWORD` if set). Running
it again never changes an existing password.

| Who | Where |
| --- | --- |
| Customers | `/login`, and `/register` for a new account |
| Admins (the super admin, or anyone with the `admin` role) | `/admin/login`, which refuses customer accounts |

Sign-up stays closed until `.env` has `BILLING_REGISTRATION=true`.

### Sign in with Google

The button appears on `/login` and `/register` once `.env` has both keys.

1. In [Google Cloud Console](https://console.cloud.google.com/apis/credentials),
   set up the consent screen, then create an **OAuth client ID** of type
   **Web application**.
2. Under **Authorised redirect URIs** add `https://your-domain/auth/google/callback`.
   For a local copy add `http://localhost:8000/auth/google/callback` and open the
   site at exactly that address. Google does not accept names like `money.test`.
3. Put the keys in `.env` and run `php artisan migrate`:

   ```
   GOOGLE_CLIENT_ID=
   GOOGLE_CLIENT_SECRET=
   ```
4. Publish the app on the consent screen. Until then only the test users listed
   there can sign in.

What Google opens:

| Who comes back from Google | What happens |
| --- | --- |
| Already linked | Signed in, even if the Google email has changed since |
| Same email, proven earlier (by a password reset, say) | Linked and signed in |
| Same email, never proven | Asked for the account's password once, then linked |
| Nobody we know | A new account on the free trial, if sign-up is open |
| An admin, or an account that is turned off | Refused; admins use a password |

---

## Security

Built in: CSRF protection, escaped output, every record scoped to its owner,
private receipt files, sign-in limits per email and per address, signing out
other devices after a password change, and browser security headers.

### Live `.env`

```
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=cloudflare
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
```

### Cloudflare

1. Add the domain and turn the proxy (orange cloud) on for its DNS record.
2. SSL/TLS mode: **Full (strict)**. The server needs a valid certificate first
   (Let's Encrypt or a Cloudflare Origin certificate), or the site shows error 526.
3. Set `TRUSTED_PROXIES=cloudflare` **at the same time** as the proxy goes on.
   Then sign in from two different devices. If the host runs its own proxy in
   front of PHP, add that proxy's address too, or everyone shares one limit.
4. Turnstile: add a widget for the domain, put both keys in `.env`. The sign-in,
   sign-up and forgot-password forms then require it.
5. Security → Bots: turn on Bot Fight Mode.
6. Add a rate-limiting rule for `/login` and `/admin/login`.
7. On the server, accept web traffic only from
   [Cloudflare's addresses](https://www.cloudflare.com/ips/), so nobody can go
   around it.

The address list in `config/trustedproxy.php` is a copy; compare it with that
page now and then.

---

## How the notebook maps onto the app

| On paper | In the app |
| --- | --- |
| `Aug-16-2026` heading with numbered lines | **Day Sheet** — one page per date, entries numbered in order |
| `Invest +5K`, `Abbu SB −19K`, `DBBL 10K` | **Accounts**, each with a running balance |
| `5K আরিফ ভাইকে দেওয়া হয়েছে` | A **Lend** entry against a person |
| `9K ঢাকা বাসার এডভান্স থেকে আসা` | An **Income** entry |
| `4.5K cash out → 3.5K` | A **Transfer** with a charge |
| `আমার খরচ 8K + 2K transportation` | Two **Expense** entries with categories |
| `3K saving` | A **Transfer** into the Savings account |
| `Remaining 7.4K` | Computed for you — never typed |

---

## Day-to-day use

The one screen that matters is **Day Sheet**. Open it, and add the day's lines as
they happen.

1. **Day Sheet** → "Quick add to this day"
2. Pick what happened (the seven types below)
3. Amount, description, which account
4. Save — or **Save & add another** to keep going down the page

The day's totals (money in, money out, net, closing balance) recalculate on every
save. Arrows at the top move between dates; the date picker jumps anywhere.

---

## The seven entry types

Everything is one of these. The type decides which fields appear and which way
the money runs.

| Type | Money | Needs | Use it for |
| --- | --- | --- | --- |
| **Income** | in | category | Salary, rent received, an advance |
| **Expense** | out | category | Food, transportation, anything spent |
| **Transfer** | moves | two accounts | Cash out, bank → bKash, putting money into savings |
| **Lend** | out | person | Money given to someone — they now owe you |
| **Borrow** | in | person | Money taken from someone — you now owe them |
| **Collect** | in | person | A loan coming back to you |
| **Repay** | out | person | Paying back what you borrowed |

**Lending is not spending.** Money lent out leaves your wallet but is still yours,
so it is reported on its own line and never inflates your expenses. Same in
reverse for collecting — it is not income.

### Charges

Cash-out and send-money fees go in the **Charge / fee** field, not as a separate
expense. The charge always leaves the source account *on top of* the amount, and
the receiving side gets the amount only. Send 4,500 with a 100 charge and the
source drops by 4,600 while the destination rises by 4,500.

---

## Concepts

**Accounts** — every wallet money passes through: Cash, DBBL, bKash, Nagad,
Savings, Invest, Abbu SB. Each has an *opening balance* (what was in it before you
started tracking); the current balance is always computed from that plus every
transaction, so it can never drift.

*Count in my total* — turn this **off** for money that is real but not spendable
today, like Invest or a balance parked with family. The dashboard then shows
"Available now" (spendable) separately from the full total. Invest and Abbu SB
ship with this already off.

**People** — আরিফ ভাই, আব্বু, মামা. Each has a ledger and a net position:
positive means **পাবো** (they owe you), negative means **দিবো** (you owe them).
The dashboard totals both sides, and "Real position" is your cash adjusted for
what is owed in each direction.

**Categories** — two trees, income and expense, one level of sub-categories deep.
An income entry cannot be filed under an expense category; the form blocks it,
because that would quietly poison every report.

**Budgets** — a monthly ceiling per category. Set per month, so raising the food
budget for Eid does not rewrite history. "Copy last month" saves retyping.

**Savings Goals** — link one to your Savings account and its balance becomes the
progress bar, so paying in is all it takes to move it. Leave it unlinked to track
by hand.

---

## Screens

| Screen | What it is for |
| --- | --- |
| **Dashboard** | Where you stand: balances, this month, পাবো/দিবো, trend, budgets, goals |
| **Day Sheet** | The notebook page — the daily driver |
| **Transactions** | Full history with filters and CSV export |
| **Accounts** | Add/edit wallets, per-account ledger with running balance |
| **People** | Who owes whom, per-person ledger |
| **Categories** | Manage the income and expense trees |
| **Budgets** | Monthly ceilings and how much is left |
| **Savings Goals** | Targets and progress |
| **Reports** | Month in review, day-by-day bars, category splits, 12-month trend |

---

## Commands

```bash
# Set up a fresh database (login + role + starter accounts and categories)
php artisan migrate
php artisan db:seed

# Starter accounts and categories only — safe to re-run, matched on name
php artisan db:seed --class=MoneySetupSeeder

# Front-end assets (needed after editing any Blade file, since Tailwind
# scans them at build time)
npm run build

# Tests — 51 of them, against the moneytracker_testing database
php artisan test
```

### Adding another login

```bash
php artisan tinker
>>> $u = App\Models\User::create(['name' => 'Name', 'email' => 'you@example.com', 'password' => 'yourpassword']);
>>> $u->assignRole('admin');
```

Then give them their own starter accounts:

```bash
php artisan db:seed --class=MoneySetupSeeder
```

Each user only ever sees their own accounts, people and entries.

---

## If a balance ever looks wrong

**Accounts → Recalculate.** It rebuilds every balance from the transactions.
Balances are recomputed from scratch on every write rather than nudged up and
down, so this should never be necessary — but it is there, and it is safe.

---

## For future development

```
app/Models/Money/            Account, Category, Person, Transaction, Budget, SavingsGoal
app/Services/Money/
  BalanceService             Recomputes account balances from the ledger
  ReportService              Every aggregate the dashboard and reports read
app/Observers/Money/         Fires BalanceService on any ledger write
app/Http/Requests/Money/     Type-dependent validation for the entry form
app/Http/Controllers/Money/  One controller per screen
app/Helpers/money.php        taka(), short_taka(), bd_number() — ৳ and lakh grouping
resources/views/money/       Screens
resources/views/components/  <x-money.stat>, <x-money.card>, <x-money.txn-form>, …
```

Three rules worth keeping:

1. **`App\Models\Money\Transaction` owns the direction rules.** `MONEY_IN`,
   `MONEY_OUT`, `PERSON_TYPES`, `CATEGORY_TYPES` and `effectOnAccount()` are the
   single source of truth. Nothing else should hard-code a list of types.
2. **Never write `current_balance` by hand.** The observer keeps it in step.
   If you add a way to change a transaction, the observer already covers it.
3. **Tailwind needs literal class names.** `text-{{ $color }}-600` will not
   survive a build. Use full class strings (see `components/money/stat.blade.php`)
   and pass colours that vary through inline `style`.

Money is stored as `decimal(15,2)`; amounts are always positive and direction
comes from `type`, so no row is ever ambiguous.

---

## Backups

Snapshots from the build, in `/home/rafi/www/moneytracker-backup/`:

| File | What it holds |
| --- | --- |
| `code-2026-08-17.tar.gz` | The original e-commerce clone |
| `db-moneytracker-2026-08-17.sql.gz` | Its database |
| `code-2026-08-17-money-module-added.tar.gz` | Money module added, e-commerce still present |
| `db-2026-08-17-money-module-added.sql.gz` | Its database |

`.env.backup-pre-strip` in the project root is the `.env` from before the
storefront keys were removed.

---

## Development and maintenance

```
composer install && npm install     # npm install also enables the git hooks
npm run dev                         # Tailwind / Vite while working
composer format                     # fix code style (Pint)
composer check                      # style + static analysis + tests
```

- Tests use the MySQL database `moneytracker_testing` and wipe it.
- `git push` runs the same checks through Husky (`.husky/pre-push`).
- Pull requests run `.github/workflows/ci.yml`; a push to `main` runs the same
  checks and then deploys (`deploy.yml`, see the variables listed at its top).
- Front end: Tailwind only. Run `npm run build` after adding classes.
