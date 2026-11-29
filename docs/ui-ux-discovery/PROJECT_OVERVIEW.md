# MoneyTracker: Project Overview

**Evidence labels used in every report:** statements are *verified* from source code (path cited) or from the running app (screenshot named). Anything else is marked **Assumption** or **Opinion**.

**Code version documented:** branch `rafi`, commit `f72cc3d`, plus 4 uncommitted working-tree changes (dashboard recent entries made read-only; section tabs and two dashboard buttons hidden on phones; entry-row date moved to the second line; one test). Not pushed. The live site (deployed from `main`) may be older than what is described here.

**Screenshots** come from a throwaway database filled with invented data.

## Purpose
A personal "হিসাব" (money notebook): record daily money movements, see what is in each wallet, track who owes whom, plan with budgets, savings goals and recurring bills, and print bank-style statements. It is intended to become a multi-user subscription product (project rules). It is not an accounting or ERP system: there is no chart of accounts, journal or double entry.

## Target users
- An individual in Bangladesh keeping their own accounts with cash, bank and mobile wallets (bKash, Nagad).
- Future paying subscribers (free trial, then manual payment).
- One platform admin (the owner) who approves payments and manages users.

## Capabilities
Day sheet; transaction list with search, filters, CSV and print; 7 entry types; accounts with statements and "match to actual balance"; people ledgers (পাবো = they owe me, দিবো = I owe them); two-level categories; monthly budgets; savings goals; recurring entries (posted only by the user's tap); monthly and yearly reports; printable statements, receipts and day sheet; receipt photo/PDF upload; JSON backup; installable PWA; free trial and manually approved subscriptions; admin screens; public landing page.

## Core use cases
1. Add today's expense or income (most frequent).
2. Check how much money is available and where it is.
3. Record a loan given or taken, and its repayment.
4. Move money between accounts, with a charge.
5. Review the day or month.
6. Hand someone a printed statement.

## Technology stack
| Layer | Choice |
|---|---|
| Backend | PHP ^8.2 (8.3 locally), Laravel 12.74 |
| Database | MySQL 5.7 |
| Views | Server-rendered Blade |
| CSS | Tailwind CSS v4 via Vite 6 (`resources/css/app.css`) |
| JS | Alpine.js 3.17.5 (CDN), SweetAlert2 v11 (CDN), a few inline scripts |
| Icons | Font Awesome 6.5.0 (CDN) |
| Font | Hind Siliguri (Google Fonts), Bengali and Latin |
| Charts | None. Bars, rings and sparklines are hand-built with divs and SVG |
| PWA | Manifest, service worker and offline page served by routes (`PwaController`) |
| Quality | PHPUnit 11 (129 tests passing at the last run), Pint, Larastan level 1, Husky pre-push, GitHub Actions |

**Installed but not used** (do not count as features): Laravel Socialite (no social sign-in), the TipTap packages (no rich text), spatie/laravel-permission (seeder creates roles, but no route or view checks a role). axios is only imported globally in `resources/js/app.js`.

## Architecture
- **Frontend:** multi-page app; each screen is a full page load. Alpine drives modals, tabs, filters and the entry form. No client-side routing, state store or API.
- **Backend:** controllers in `app/Http/Controllers` (money screens under `Money/`), read-side calculations in `app/Services/Money`, form rules in `app/Http/Requests/Money`, two shared traits for entry pickers and period filters.
- **Database:** 7 `mm_*` tables for money data, plus `users`, `subscription_payments` and Laravel's own tables. Account balances are cached in `mm_accounts.current_balance` and rebuilt from entries by `TransactionObserver` + `BalanceService`.

## Authentication
Email and password, with "keep me signed in", forgot/reset password by email, public sign-up (off unless `BILLING_REGISTRATION=true`), sign-in rate limits (per email+IP, per email, per IP), optional Cloudflare Turnstile (off until keys are set), password change that signs out other devices, security headers. No two-factor authentication. No social sign-in.

## Roles and access
| Who | How | Can |
|---|---|---|
| Guest | not signed in | landing, sign in, sign up (if open), password reset |
| User | normal account | all money screens, own data only (others get 404) |
| Expired user | trial/subscription ended | read, print, export, backup, pay; cannot add or change (`AccountGate`) |
| Turned-off user | `status=inactive` | signed out |
| Super admin | `users.is_super_admin` | everything above plus Payments and Users; never expires; cannot see other users' money data |

## Status
Working and used for the owner's own records. Not yet done for selling it: production billing settings, Turnstile keys, mail setup, and CI has not been observed running on GitHub (**Assumption** based on the work history).

## Responsive approach
Tailwind breakpoints. Below 768px: sidebar becomes a drawer, a bottom bar appears (Home, Day, +, History, Accounts), statement tables fold into stacked rows (below 640px), pop-ups become bottom sheets, form fields are forced to 16px.

## Language
No localisation system (`APP_LOCALE=en`, no translation files). Bengali and English are mixed directly in the templates, often in one line. Numbers use Latin digits with Bangladeshi grouping (৳4,44,328; `app/Helpers/money.php`). Dates print as `29 Nov 2026`; native date inputs follow the browser's locale (shown as mm/dd/yyyy in the screenshots). Time zone Asia/Dhaka. Currency is BDT only.
