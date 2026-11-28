# Money Tracker — working rules

- Front end is Tailwind CSS only. Run `npm run build` after adding classes.
  (`resources/views/pwa/offline.blade.php` stays inline: it must render offline.)
- This is meant to become a multi-user subscription product: every query and
  record is scoped to the signed-in user, with a test that others get a 404.
- Migrations are additive, with a working `down()`.
- Tests wipe `moneytracker_testing`. Never point them at real data.
- Before pushing: `composer check`. A push to `main` deploys.
