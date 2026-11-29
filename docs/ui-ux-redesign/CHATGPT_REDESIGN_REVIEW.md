# MoneyTracker Redesign Review (self-contained)

For a reviewer who has not seen the code. Screenshots are in screenshots/before and screenshots/after (invented data). Statuses used: implemented, verified, partial, not done, unverified.

---

## 1. Redesign Overview

Branch `rafi`. Starting point `f72cc3d` plus four pending files, committed as `f81fe79`. Not pushed, not deployed. `main` was not touched.

### What changed
- **Look:** warm white surfaces, one dark card only on Home, light page headers everywhere else.
- **Navigation:** grouped side menu on desktop; bottom bar (Home, History, +, Accounts, More) on phones; section tabs and the drawer removed.
- **Entry:** amount first, four type choices (the debt choice opens the four debt types), extras folded away, Save always in reach, double taps ignored.
- **History:** rows grouped by date; tapping a row opens details with Edit, Copy, Receipt, attachment and Delete. No icon clusters on rows.
- **Money screens:** wallet-style account rows with a menu, clearer reconciliation with a live difference, debt actions on each person.
- **Planning and reports:** recurring grouped by due/coming/paused; budgets and goals say what they count; the daily chart no longer scrolls inside the page; report tables fold on phones.
- **Words:** one dictionary (`lang/en/terms.php`), Bengali first, used on screens and print papers.
- **Readability:** amounts never break inside a number.
- **Read-only:** an ended subscription is no longer offered add/edit/delete controls.

### Component architecture
| Piece | File | Job |
|---|---|---|
| Amount | `components/money/amount` | one figure, never wrapped, signed and coloured |
| Page header + figures | `components/money/hero` (name kept) | title, actions, self-wrapping figure boxes |
| Card, modal | `components/money/{card,modal}` | surfaces; bottom sheet on phones |
| Entry form | `components/money/txn-form` | all seven types |
| Entry row + details | `components/money/txn-row`, `money/_entry-workspace` | one tap, all actions |
| Navigation list | `layout/nav.php` | drives side menu and More sheet |
| Classes | `resources/css/app.css` | `surface`, `btn*`, `field*`, `chip*`, `section-head`, `figure`, `stat-grid`, `stack-table`, `fold-table` |

### Commits
```
307c1ce Remove the stat tile component, no longer used
7d66665 Do not offer changes to an ended subscription
3d3cb4b Fix findings from the browser pass
f306036 Carry the same words and controls to print, sign-in and admin
905485c Redesign recurring, budgets, goals and reports
671fdc4 Redesign accounts, people and categories
cab076d Redesign the daily screens: shell, entry form, history and home
f81fe79 Make dashboard entries read-only and drop duplicate navigation on phones
```
63 files changed in the redesign commits (view with `git diff --stat f81fe79..HEAD`).

### PHP changes (presentation only)
`app/Support/EntryCard.php` (Bengali labels, amount and attachment link for the details sheet) and three screen titles in controllers. Services, models, observers, requests, routes, database, config and middleware are unchanged.

---

## 2. Design System

### Colour
| Role | Value |
|---|---|
| App background | paper #FAF8F6 |
| Surface / border | #FFFFFF / gray-200 |
| Text | slate-900; secondary slate-600 (slate-500 for small captions) |
| Brand (controls) | #C93C06 (brand-700), soft #FFF4ED |
| Money in / out | emerald-700 / rose-700 |
| Transfer, neutral | slate-600 |
| Warning, due | amber-50/200/800 |
| Balance card | slate-900, Home only |

Brand is for controls; green and red only for money direction (and destructive actions).

### Type and space
Hind Siliguri. Body 14–16px, captions 12px, balance 30–36px (smaller for very long figures). Form fields are 16px below 768px. Figures use tabular numbers and never wrap. Page padding 16px phone, 24px wider. Cards radius 16px, controls 12px. Controls at least 44px high (`btn`, `field`, `icon-btn`); chips 40px.

### Components
See section 1. Dialogs are bottom sheets on phones, centred on wider screens; Tab stays inside and Escape closes. SweetAlert2 uses the same buttons and corners. Success is a top toast.

### Words (`lang/en/terms.php`)
ব্যবহারযোগ্য টাকা · সব সক্রিয় অ্যাকাউন্টের মোট টাকা · হিসাবের বাইরে রাখা টাকা · আয় · খরচ · টাকা এসেছে · টাকা গেছে · আমি পাবো · আমি দেবো · টাকা স্থানান্তর · ধার দিলাম · ধার নিলাম · ধার ফেরত পেলাম · ধার শোধ করলাম · চার্জ · ভ্যাট · আয় থেকে অবশিষ্ট · শুরুর/শেষ ব্যালেন্স · ব্যালেন্স মিলিয়ে নিন · ধার-দেনা ধরে অবস্থান

Not a language switch: many labels (Edit, Save, Category, Account, period names, chart headings) are still English or mixed. See section 7.

---

## 3. Navigation and Workflows

### Desktop side menu
New entry button, then: প্রতিদিন (Home, Day Book, Transactions) · আমার টাকা (Accounts, People) · পরিকল্পনা (Recurring, Budgets, Savings Goals, Reports) · পছন্দ (Categories, Profile, Subscription for non-admins, Backup) · Admin (Payments, Users; admins only) · Change password · Sign out.

### Phone
Bottom bar: Home, History, +, Accounts, More. History switches between all transactions and Day Book. More holds every other destination, change password and sign out. People are also on Home.

### Daily workflows
| Task | Steps now |
|---|---|
| Add an expense | + → amount, account, category, description → Save (visible without scrolling at 390px) |
| Add income/transfer | + → tap type → fields → Save; or the Home quick buttons (one tap to a pre-chosen type) |
| Lend/borrow/collect/repay | Home ধার-দেনা → choose; or from a person's page (person pre-filled) |
| Edit, copy, delete, receipt | tap the row → choose |
| Check available money | first thing on Home; পুরো হিসাব explains every total |
| Match a balance | account → ব্যালেন্স মিলিয়ে নিন → type actual → see difference → confirm |
| Due bill | Home মনে রাখুন → check amount → Post or Skip |

Description is still required (server rule). A suggestion (category name, "From → To", or "type: person") is offered as a button and only used if tapped.

---

## 4. Screen implementation status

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

### Test strings changed (same intent)
- Dashboard: no row-level delete, rows open details (PagesTest)
- 'Balance after this day' -> 'দিনশেষে ব্যালেন্স' (PagesTest)
- 'Reminders' -> 'মনে রাখুন' (PlanningTest)
- 'Money in/out', 'Deposit', 'Withdraw' -> cash_in/cash_out terms, 'আয় যোগ', 'খরচ যোগ'
- 'পাবো — they owe me' / 'দিবো — I owe them' -> data-side="receivable|payable"
- 'Opening balance</td>', 'Balance brought forward', 'Balance মিলান' -> terms

### Found while building (fixed)
- data-confirm-delete-message was never read, so account/person/category delete
  dialogs showed the generic text. Now the text is on data-confirm-delete.
### Found while building (not changed)
- BalanceService casts to float: a balance at the very top of decimal(15,2)
  (9999999999999.99) rounds up and overflows. Input is capped far below that.
- 'Day by day' -> 'দিন ধরে', 'Debt repaid' -> terms.repay, 'Month by month' -> 'মাস ধরে'

---

## 5. Financial Invariants Verification

### How it was checked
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

### Form contract
All field names unchanged; the seven `type` values are submitted as before; both `category_id` selects stay mutually disabled; folded fields are hidden (still sent) not removed; `return_to`, `return_account_id`, `due`, `balance_direction`, `include_in_total`, `is_active` behave as before. All seven types, "save & add another", edit with a receipt upload, copy and delete were submitted through the browser.

### Not changed on purpose (rule proposals, need approval)
See section 7, "Business rules".

---

## 6. QA Report

### Automated
`composer check` (Pint, Larastan, PHPUnit): pass. 129 tests, 550 assertions. `npm run build`: pass. Baseline was 129 / 548.

Test text updated where labels changed, keeping intent: details-instead-of-delete on the dashboard, Bengali labels for day closing balance, reminders, statement headings, money in/out, report headings, and `data-side` for the people list. Two assertions added for hidden controls after expiry.

### Browser (Chrome, demo database, invented data)
Method: each route in a same-origin frame at 320, 375, 390, 430, 768, 1024, 1280, 1440, 1920px (390–1920 for the money screens; admin and planning screens at 320, 390, 768, 1024, 1280). The browser window could not be resized to phone sizes.

- Page-level horizontal overflow: found at 768px on three statement screens (hidden header text), fixed; none afterwards.
- Figures wrapping inside or across lines: none, including ৳99,00,00,00,000.50.
- Controls without a name or label: none found.
- Controls under 36px: a few text links (Transactions "Filter সরান", day headings), the admin reason box and user buttons.
- Contrast (text vs background, automated, approximate): light grey numbers and one grey helper line fixed. Letter avatars on category colours are below 4.5:1 and are now hidden from screen readers as decoration; names sit beside them.
- Keyboard: dialog takes focus, Tab stays inside, Escape closes (checked on the balance breakdown).

### Workflows exercised
All 7 entry types; save & add another; edit; receipt upload and open; copy; delete with confirmation; double tap saves once; reconcile; recurring post and skip; set a budget; update a manual goal; CSV export; JSON backup; seven print pages load; pop-up entry from an account (type and return account kept, Save visible); expired user: writes redirect to billing, export and backup work, change controls hidden; another user's records 404.

### Measurements at 390px (new demo data has more accounts than the discovery set, so not exactly like for like)
| Screen | Discovery | Now |
|---|---|---|
| Home height | 3,918px | 2,526px (−36%) |
| Add entry height | 2,253px | 1,573px (−30%), Save in the first screen |
| Transactions | 1,935px, first row after scrolling | 1,430px, rows in the first screen |
| Day | 2,371px | 979px |
| Account statement | 2,774px | 1,945px |
| Monthly report | 2,570px | 2,642px (about the same; no inner scrolling, daily figures added) |
| Accounts | 2,272px | 2,916px with 11 accounts instead of 7 (one full row each) |

### Not verified
Real phone, touch, on-screen keyboard (including whether the sticky Save stays above it), safe-area insets, iOS Safari, other browsers, screen readers, full WCAG audit, actual paper/PDF output of print pages, PWA install and offline fallback after the change, Turnstile widget, reset e-mail, reduced-motion behaviour, the admin approve/reject buttons in the browser (covered by tests), the "extend access" dialog click, category and person add/edit dialogs submitted in the browser (covered by tests). Browser console: no errors captured during the entry and delete runs; not captured on every screen.

---

## 7. Remaining Issues

### Design, not done or partial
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

### Technical notes
- `EntryCard` data is printed into the page for each row.
- Read-only hiding is done with CSS; the server remains the guard.
- A balance at the very top of decimal(15,2) overflows because `BalanceService` uses floats (input is capped far lower).
- Alpine, SweetAlert2 and Font Awesome still come from CDNs.

### Business rules: proposals only, nothing changed
1. Let a parent category's budget include its sub-categories.
2. Use one meaning of "in/out" (today counts loans, the month does not).
3. Align the three "total" scopes (available, day closing, accounts feed).
4. Loan reminders can fire from an already repaid loan's due date.
5. Description could be optional, or default to the category.
6. Recurring "Post" before the due date could ask first.
