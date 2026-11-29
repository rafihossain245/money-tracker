# Design System Audit

## Verdict
**Partly centralised.** Colour and font tokens live in `resources/css/app.css` (`@theme`), and a handful of Blade components are shared. Buttons, inputs, tabs, tables and badges have **no component**: their Tailwind class strings are repeated in each view (often as local `$input`, `$field`, `$button` variables) and differ in small ways.

## Brand
- Name "MoneyTracker", Bengali tagline "আমার টাকার হিসাব".
- Logo (`components/logo.blade.php`, `resources/pwa/logo.svg`): rounded square, vermilion gradient #ff7a2f → #c22f06, white ৳ stroke, rising line #ffe5d3, gold coin #ffd166.

## Colour tokens
| Token | Hex |
|---|---|
| brand-50…900 | #fff4ed #ffe5d3 #ffc7a6 #ffa06e #ff7338 #f4510b #e14707 #c93c06 #9f3109 #7f2b0c |
| paper (app background) | #faf8f6 |
| theme-color (PWA) | #0f172a |

Tailwind palette used directly: slate-900 (dark panels, selected chips), slate/gray (text, borders), emerald (money in), rose (money out, errors), amber (warnings, "almost", পাবো on People), indigo (দিবো on People, transfers), cyan (some tiles).
Project rule: brand = interface; emerald/rose = money in/out only.
Rule breaks seen: emerald status box on auth pages; budget "On track" chip is emerald; People uses amber/indigo for পাবো/দিবো while dashboard and People's own panel use emerald/rose; person statement uses brand/indigo.

Account default colours: cash #16a34a, bank #2563eb, mobile #db2777, investment #7c3aed, savings #0891b2, other #64748b. Categories have user colours (starter set of 19).

SweetAlert2 buttons use their own colours: #e11d48 (delete), #d33 (error), #3085d6 (blue, info), #f6c23e (yellow, warning).

## Typography
- One family: **Hind Siliguri** 400/500/600/700 for Bengali and English (`--font-sans`).
- Sizes in use (class occurrences in views): text-xs (12px) ×205, text-sm (14px) ×188, base ×14, lg ×22, xl ×15, 2xl–5xl rare; a few `text-[11px]`, `text-[10px]`, `text-[9px]` (chart labels).
- Weights: mostly semibold and bold; very little regular text hierarchy.
- Figures: `tabular-nums`.
- Bengali renders at the same px size as Latin and looks visually smaller at 11–12px (**Opinion**).

## Spacing, radius, shadow
- Spacing: Tailwind scale; page padding 16px phone, 24px desktop; card gap 12–16px.
- Radius (occurrences): lg 142, full 44, xl 28, 2xl 19, md 5, 3xl 1. Cards are rounded-xl in some places and rounded-2xl in others.
- Shadow: sm ×19, md ×10, lg ×3, xl ×2, 2xl ×5.

## Components (`resources/views/components`)
| Component | Use |
|---|---|
| `money/hero` | dark panel with figures; most screens |
| `money/card` | titled box with orange left bar |
| `money/stat` | tinted tile with icon (now only on monthly report) |
| `money/modal` | centred dialog, bottom sheet on phones |
| `money/txn-form` | the entry form |
| `money/txn-row` | entry row, optional actions |
| `money/type-badge` | coloured type chip |
| `money/empty` | empty state with optional button |
| `logo` | mark and wordmark |
Partials: `_entry-modal`, `_entry-workspace` (details sheet), `_ledger-toolbar`, `_ledger-pages`, `_reminders`, `layout/*`.

## Element notes
- **Buttons:** primary brand-700, white; also brand-500 on landing; secondary bordered; dark-panel buttons white or white/10; Deposit mint and Withdraw pink on statements. Heights vary 32–48px.
- **Cards:** at least four styles: titled card (orange bar), white tile, account card with coloured left edge (Accounts) vs coloured top edge (Dashboard), tinted stat tile.
- **Tables:** statement tables with sticky nothing; fold into stacked rows below 640px (`.stack-table` in `app.css`).
- **Inputs:** bordered, brand focus ring; 16px forced below 768px; native selects, date, month, colour and file controls.
- **Dropdowns:** native only, except the account menu.
- **Tabs:** section pills (`layout/nav-pills`), segmented period controls, type chips, side filters: four patterns.
- **Modals/drawers:** one modal component plus two hand-built sheets; left drawer on phones with backdrop.
- **Header/sidebar/bottom bar:** `layout/header`, `layout/sidebar`, `layout/bottom-nav`.
- **Toasts:** SweetAlert2 toast top-right for success; modal alerts for error/info/warning.
- **Loading:** none beyond disabling a few buttons and "Saving…" in the password modal. No skeletons or spinners.
- **Empty:** `money/empty` used widely.
- **Errors:** inline field messages (rose); no error summary on the entry form; framework 404/403/500 pages.
- **Mobile-specific:** bottom bar with raised +, bottom sheets, stacked statement rows, PWA install.
- **Icons:** Font Awesome solid.
- **Print:** separate stylesheet block `.print-page` in `app.css`; A4; navy headers.

## Inconsistencies to resolve
Card and radius variants; পাবো/দিবো colours; "Debit (in)/Credit (out)" vs "Money in/out" vs "আয়/খরচ" vs "Received/Paid"; mixed Bengali/English labels; row actions (3 icons) vs single pencil; confirm dialogs and alerts styled unlike the app.
