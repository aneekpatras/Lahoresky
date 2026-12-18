# Lahore Sky (Laravel)

Laravel 13 port of the Lahore Sky WordPress site: same URLs, same HTML/CSS, content in normalized tables.

- Plan: `PLAN.md` · progress, decisions and owner actions: `PROGRESS.md`
- Deploying: `docs/DEPLOY.md` · data migration and go-live data plan: `docs/DATA_MIGRATION.md`
- Requirements: PHP 8.4, MariaDB/MySQL, Node (for `npm run vendor:copy`)
- Setup: `composer install`, copy `.env.example` to `.env` and fill it in (contact values, tracking IDs, mail, webhooks
  and reCAPTCHA keys come only from `.env`), `php artisan key:generate`, `php artisan migrate`,
  `php artisan legacy:import` (needs the legacy WordPress database), `npm ci && npm run vendor:copy`,
  `php artisan filament:assets`, then `php artisan admin:create` for the first admin.
- Uploads: `public/wp-content/uploads/` is not in git; restore it from the WordPress backup.
- Tests: `php artisan test`
- Do not run a queue worker locally with real webhook URLs in `.env`.
