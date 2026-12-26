# Design System

## Colour
| Role | Value |
|---|---|
| App background | paper #FAF8F6 |
| Surface / border | #FFFFFF / gray-200 |
| Text | slate-900; secondary slate-600 (slate-500 for small captions) |
| Brand (controls) | ink blue #2F3B8C (brand-700), soft #F2F4FC |
| Money in / out | emerald-700 / rose-700 |
| Transfer, neutral | slate-600 |
| Warning, due | amber-50/200/800 |
| Balance card | brand-900 #1B2352, Home only |
| Admin sidebar | brand-900, so the admin area never looks like a customer's screen |
| Coin yellow | #FFD166, the logo and the active item in the admin sidebar only |

Brand is for controls; green and red only for money direction (and destructive actions). The brand was vermilion until December 2026. It sat so close to rose that a Save button looked like money going out; ink blue is well clear of both money colours. The options side by side: [colour-options.png](screenshots/colour-options.png).

## Type and space
Hind Siliguri. Body 14–16px, captions 12px, balance 30–36px (smaller for very long figures). Form fields are 16px below 768px. Figures use tabular numbers and never wrap. Page padding 16px phone, 24px wider. Cards radius 16px, controls 12px. Controls at least 44px high (`btn`, `field`, `icon-btn`); chips 40px.

## Components
See REDESIGN_OVERVIEW.md. Dialogs are bottom sheets on phones, centred on wider screens; Tab stays inside and Escape closes. SweetAlert2 uses the same buttons and corners. Success is a top toast.

## Words (`lang/en/terms.php`)
ব্যবহারযোগ্য টাকা · সব সক্রিয় অ্যাকাউন্টের মোট টাকা · হিসাবের বাইরে রাখা টাকা · আয় · খরচ · টাকা এসেছে · টাকা গেছে · আমি পাবো · আমি দেবো · টাকা স্থানান্তর · ধার দিলাম · ধার নিলাম · ধার ফেরত পেলাম · ধার শোধ করলাম · চার্জ · ভ্যাট · আয় থেকে অবশিষ্ট · শুরুর/শেষ ব্যালেন্স · ব্যালেন্স মিলিয়ে নিন · ধার-দেনা ধরে অবস্থান

Not a language switch: many labels (Edit, Save, Category, Account, period names, chart headings) are still English or mixed. See REMAINING_ISSUES.md.
