# Deploying lahoresky.com.pk (Laravel)

No secrets in this file: every value comes from the server's `.env`. Commands assume the app lives in `/var/www/lahoresky` and runs as `www-data`; adjust to the host.

## 1. Server requirements
- **PHP 8.4** (CLI + FPM) with: `bcmath ctype curl dom fileinfo gd` (with WebP/JPEG/PNG support) `intl mbstring openssl pdo_mysql tokenizer xml zip`. OPcache on.
- `php.ini`: `upload_max_filesize = 8M`, `post_max_size = 10M` (the media upload accepts up to 5 MB), `memory_limit = 512M` (image re-encoding raises it to 512M itself).
- **MariaDB 10.4+** (or MySQL 8), database with `utf8mb4` / `utf8mb4_unicode_ci`.
- Web server (Nginx or Apache) with the document root on `public/`; HTTPS certificate.
- Composer 2, Node 20+ (only to copy one front-end library at deploy time), `supervisor`, `cron`.

## 2. First install
```sh
git clone <repository> /var/www/lahoresky && cd /var/www/lahoresky
composer install --no-dev --optimize-autoloader
npm ci && npm run vendor:copy            # copies libphonenumber-js to public/vendor/
cp .env.production.example .env          # production defaults; then fill it (section 3)
php artisan key:generate
php artisan migrate --force              # creates the tables and fills the page sections
php artisan filament:assets              # admin panel CSS/JS (git-ignored)
```
Then the data (section 7), the uploads (section 6) and the first admin (section 8).

## 3. `.env` keys to fill (names only)
Start from `.env.production.example` (committed; key names and safe defaults only: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`). Fill every empty value.
- **App:** `APP_NAME`, `APP_ENV=production`, `APP_KEY`, `APP_DEBUG=false`, `APP_URL` (https, no trailing slash), `ADMIN_PATH` (required, e.g. `lahoresky-admin`; 5-40 of `a-z 0-9 -`, not a site path; empty falls back to `lahoresky-admin` locally but fails `launch:check`), `LOG_CHANNEL`, `LOG_LEVEL`.
- **Database:** `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. Only while the final import runs: `LEGACY_DB_HOST`, `LEGACY_DB_PORT`, `LEGACY_DB_DATABASE`, `LEGACY_DB_USERNAME`, `LEGACY_DB_PASSWORD` (a `SELECT`-only user).
- **Runtime:** `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_ENCRYPT=true`, `SESSION_DOMAIN`, `CACHE_STORE`, `QUEUE_CONNECTION=database` (or `redis` with `REDIS_*`).
- **Security:** `SESSION_SECURE_COOKIE` (leave unset: Secure in production; never set it empty), `TRUSTED_PROXIES` (empty unless a load balancer/CDN sits in front: its IPs/CIDR, comma-separated; `*` only if PHP is reachable through the proxy alone).
- **Mail:** `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`. The template is set for Gmail (`smtp`, `smtp.gmail.com`, `587`, `MAIL_SCHEME=null` = STARTTLS, the sending address as username and from). `MAIL_PASSWORD` is a Gmail **app password** (Google account → Security → 2-Step Verification → App passwords), never the account password; it is added by hand. Admin 2FA codes depend on mail. Locally `MAIL_MAILER=log` writes each email, code included, to `storage/logs/laravel.log`.
- **Site contact data:** `SITE_PHONE_PRIMARY`, `SITE_PHONE_SECONDARY`, `SITE_EMAIL`, `SITE_PRIVACY_EMAIL`, `SITE_WHATSAPP`, `FORMS_DEFAULT_DIAL_CODE`.
- **Tracking:** `GTM_ID`, `GTM_NOSCRIPT_ID`, `GOOGLE_TAG_ID`, `META_PIXEL_ID`, `GOOGLE_ADS_CONVERSION`, `TAWK_PROPERTY_ID`, `FACEBOOK_SHARE_APP_ID`.
- **Forms:** `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY`, `LEADS_NOTIFY_TO`, `LEADS_WEBHOOK_URL`, `LEADS_PROPERTY_WEBHOOK_URL`, `LEADS_WEBHOOK_ENABLED`. The CRM (Make.com) webhook is called only when `LEADS_WEBHOOK_ENABLED=true` (production template); everywhere else leave it `false`, so test leads are marked "skipped" and never reach the CRM. `launch:check` fails in production unless it is `true` and both webhook URLs are set. Lead mails and the webhook are queued: they need the queue worker (section 4).

`.env` is never committed; keep a copy in the team's password manager.

## 4. Queue worker (lead emails, CRM webhooks, password reset emails)
Leads are saved first, then mailed and pushed to the webhooks by queued jobs (5 tries with backoff). The admin "Forgot password?" email is queued too: **without a running worker no reset link is ever sent.** (The 2FA sign-in code email is sent at once, not queued.) Supervisor example, `/etc/supervisor/conf.d/lahoresky-worker.conf`:
```ini
[program:lahoresky-worker]
command=php /var/www/lahoresky/artisan queue:work --sleep=3 --tries=5 --max-time=3600
user=www-data
numprocs=1
autostart=true
autorestart=true
stopwaitsecs=60
redirect_stderr=true
stdout_logfile=/var/www/lahoresky/storage/logs/worker.log
```
`supervisorctl reread && supervisorctl update`. After every deploy: `php artisan queue:restart`. Check failed jobs with `php artisan queue:failed` (the admin's Leads list shows each lead's webhook status).

## 5. Scheduler and permissions
- Cron (no scheduled tasks today; kept for future ones such as pruning): `* * * * * www-data cd /var/www/lahoresky && php artisan schedule:run >> /dev/null 2>&1`
- Writable by the PHP user: `storage/` and `bootstrap/cache/` (`chown -R www-data: storage bootstrap/cache && chmod -R ug+rwX storage bootstrap/cache`), and `public/wp-content/uploads/` (admin uploads go there, as `YYYY/MM/` like WordPress).
- Nothing else in `public/` needs to be writable.

## 5a. Web server hardening
- **No PHP in uploads, no folder listings.** Nginx: include `docs/server/nginx-uploads.conf` in the `server` block, above the `\.php$` location. Apache 2.4: the committed `public/.htaccess` (`Options -Indexes`) and `public/wp-content/uploads/.htaccess` (scripts denied) do it; the vhost needs `AllowOverride All` (at least `FileInfo Options AuthConfig`) and `mod_rewrite`.
- Apache: `public/.htaccess` has no trailing-slash redirect on purpose (the app adds the slash, as WordPress did).
- Security headers come from the app (`X-Content-Type-Options`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, HSTS on HTTPS). No CSP yet (inline and third-party scripts). Do not add the same headers again in the web server.
- Check after deploy: `curl -I https://<site>/wp-content/uploads/` answers 403/404 (no listing), a `.php` URL under uploads answers 403.

## 6. Uploads
`public/wp-content/uploads/` is not in git (except its `.htaccess` files and Elementor CSS). First copy it from the WordPress backup (same paths), then before cut-over copy only new files from live: `rsync -a --ignore-existing --exclude='.htaccess' --exclude='*.php' <live>/wp-content/uploads/ public/wp-content/uploads/` (use the same excludes for the first copy: WordPress's old `.htaccess` files must not replace the committed ones). Check that every media file exists: the admin's Media list shows a missing preview otherwise. Back up this folder with the database.

## 7. Data go-live plan (details: `docs/DATA_MIGRATION.md` section 6)
1. Content freeze on live WordPress; export the database and `wp-content/uploads`.
2. `python -I tools/data/clean_dump.py database.sql clean.sql` (same rules as the tested extract), load `clean.sql` into the `legacy` database.
3. First install: `php artisan legacy:import`. If the new admin was already used: `php artisan legacy:import --only-new` (adds new WordPress rows, never changes existing ones).
4. Sync uploads (section 6), check comments made on live after the backup.
5. After cut-over: drop the legacy database, remove `LEGACY_DB_*` from `.env`, archive `clean.sql` offline.

## 8. First admin
`php artisan admin:create` asks for name, email and password (interactive only, nothing on the command line). Two-factor is required and needs no setup: at every login a 6-digit code is emailed to the admin's own address (valid 10 minutes, single use; 5 wrong codes lock 2FA for 15 minutes; a new code at most once a minute). So mail (section 3) and a shared `CACHE_STORE` (database/redis/file, not array) must work before the first login. Admin URL: `APP_URL/ADMIN_PATH`.

Forgotten password: the login page has a **Forgot password?** link (Filament's reset). It emails a link to the admin's own address, valid 60 minutes and single use (`auth.passwords.users.expire`); 2 requests a minute per IP, at most one email a minute per account. Every address gets the same answer, so the page never shows whether it belongs to an admin. The new password follows the same rule as `admin:create`; the reset ends the admin's other sessions and does not log in: the emailed sign-in code is still required. The email is **queued** (section 4) and its link uses `APP_URL`. On the server without mail: `php artisan admin:password` asks for the admin's email, then the new password twice (hidden, same rule; interactive only, never printed). It logs out that admin's other sessions; 2FA is unchanged.

Code email not arriving (mail down): `php artisan admin:login-code` asks for the admin's email and prints a one-time 6-digit code to type into the same code field (valid 10 minutes, single use; also lifts a wrong-code lockout). It needs shell access to the server. Then fix mail.

## 9. Caching (after every deploy)
```sh
php artisan migrate --force
php artisan optimize          # config, routes, views, events
php artisan filament:optimize
php artisan queue:restart
```
`php artisan optimize:clear` undoes it. Site content is cached by the app and refreshed automatically on every admin save.

## 10. Pre-launch checklist
- [ ] `php artisan launch:check` prints only PASS (exit code 0). It checks the production settings, mail, forms keys, writable folders, no PHP in uploads, `public/.htaccess`, an explicit `ADMIN_PATH` and an admin with email 2FA (and a shared cache for the codes), and prints no values.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, HTTPS forced, `APP_URL` correct (compare `.env` with `.env.production.example`).
- [ ] All `.env` keys of section 3 filled; contact data, tracking IDs and webhooks show correctly (view source of the home page, test the forms).
- [ ] `php artisan test` passed on a staging copy; HTML sweep 0 differences against the last approved baseline.
- [ ] A test lead from each form arrives by email and in the CRM (`LEADS_WEBHOOK_ENABLED=true`); the queue worker is running.
- [ ] Admin login → "Forgot password?" → the reset email arrives (needs the queue worker) and its link opens on the production domain.
- [ ] A test comment (wait a few seconds before sending; the form refuses instant posts and filled honeypots) shows in admin → Comments as pending.
- [ ] Admin created, 2FA working, `ADMIN_PATH` set; logins limited to 5 a minute per IP and per IP+email; `/wp-admin` and `/wp-login.php` answer 404.
- [ ] Uploads complete; `/sitemap.xml` and `/robots.txt` correct; old URLs redirect (301) as planned.
- [ ] Database and uploads backups scheduled; one restore tried.
- [ ] Old WordPress host kept running (read-only) for the rollback window.

## 11. Rollback plan
- Keep the WordPress site and its DNS records unchanged for at least 7 days after cut-over (lower the DNS TTL to 300 s a day before).
- **Problem on the new site:** point DNS back to the WordPress host. Leads received meanwhile are in the `leads` table; export them (admin → Leads → Export CSV) and give them to the sales team.
- **Bad deploy:** `git checkout <previous tag>`, `composer install --no-dev`, `php artisan migrate:rollback` only if that deploy added migrations, then `php artisan optimize` and `php artisan queue:restart`.
- **Bad data change:** restore the last database backup (taken before every deploy: `mysqldump --single-transaction`).
