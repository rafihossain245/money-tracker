# Redesign Overview

Branch `rafi`. Starting point `f72cc3d` plus four pending files, committed as `f81fe79`. Not pushed, not deployed. `main` was not touched.

## What changed
- **Look:** warm white surfaces, one dark card only on Home, light page headers everywhere else.
- **Navigation:** grouped side menu on desktop; bottom bar (Home, History, +, Accounts, More) on phones; section tabs and the drawer removed.
- **Entry:** amount first, four type choices (the debt choice opens the four debt types), extras folded away, Save always in reach, double taps ignored.
- **History:** rows grouped by date; tapping a row opens details with Edit, Copy, Receipt, attachment and Delete. No icon clusters on rows.
- **Money screens:** wallet-style account rows with a menu, clearer reconciliation with a live difference, debt actions on each person.
- **Planning and reports:** recurring grouped by due/coming/paused; budgets and goals say what they count; the daily chart no longer scrolls inside the page; report tables fold on phones.
- **Words:** one dictionary (`lang/en/terms.php`), Bengali first, used on screens and print papers.
- **Readability:** amounts never break inside a number.
- **Read-only:** an ended subscription is no longer offered add/edit/delete controls.

## Component architecture
| Piece | File | Job |
|---|---|---|
| Amount | `components/money/amount` | one figure, never wrapped, signed and coloured |
| Page header + figures | `components/money/hero` (name kept) | title, actions, self-wrapping figure boxes |
| Card, modal | `components/money/{card,modal}` | surfaces; bottom sheet on phones |
| Entry form | `components/money/txn-form` | all seven types |
| Entry row + details | `components/money/txn-row`, `money/_entry-workspace` | one tap, all actions |
| Navigation list | `layout/nav.php` | drives side menu and More sheet |
| Classes | `resources/css/app.css` | `surface`, `btn*`, `field*`, `chip*`, `section-head`, `figure`, `stat-grid`, `stack-table`, `fold-table` |

## Commits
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

## PHP changes (presentation only)
`app/Support/EntryCard.php` (Bengali labels, amount and attachment link for the details sheet) and three screen titles in controllers. Services, models, observers, requests, routes, database, config and middleware are unchanged.
