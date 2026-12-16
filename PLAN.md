# Lahore Sky — WordPress → Laravel migration plan (Step 2)

Source data: `lahoresky-rea/src/clean.sql` (Step 1). Source UI: `src/themes/themes/generatepress_child`.
Goal: same data, same URLs, pixel-identical UI. Fix the security issues from REPORT.md along the way. Do **not** fix design issues during the port.

---

## 0. Decisions needed before scaffolding

| # | Decision | Options | Recommendation |
|---|---|---|---|
| D1 | **Laravel version vs local PHP.** Latest stable is **Laravel 13.46**, which requires **PHP ≥ 8.3**. Local XAMPP has **PHP 8.2.12**. | (a) Install PHP 8.3/8.4 (e.g. Laragon/Herd or a newer XAMPP) and use Laravel 13 · (b) Use Laravel 12 (supports PHP 8.2; security fixes until ~Feb 2027) | **(a)**: you asked for latest stable, and the production host will need PHP 8.3+ anyway. |
| D2 | **Uploads.** The 610 MB `uploads` zip is not in the backup folder. | Provide `…-uploads.zip`, or download `wp-content/uploads` from the server. | Required before Step 3 QA (images in posts point to `/wp-content/uploads/...`). |
| D3 | **Reference snapshots of the live site** for pixel comparison. | Fetch HTML + Playwright screenshots of every live URL once. | Yes. It is the only reliable way to prove "pixel-identical" and to capture CSS that WordPress injects (`wp_head`). |

---

## 1. Data strategy

```
clean.sql ──import──▶ MySQL schema "lahoresky_legacy"  (read-only connection `legacy`, wp_* tables untouched)
                              │
                 php artisan legacy:import   (idempotent; keeps wp_id on every row)
                              ▼
                     Laravel schema "lahoresky"  (normalized tables below)
```

- Keeping `wp_id` on every imported row lets us re-run the import, build redirects, and audit against WordPress.
- After cut-over, the `legacy` connection and `clean.sql` can be retired.
- Contact phone, email, WhatsApp and the webhook URLs come from **`.env` → `config/site.php`**. They were deliberately removed from `clean.sql`.

> **Production DB user.** Local development uses XAMPP `root` (local only; XAMPP's `mysql.db` grant table is corrupt and is deliberately left untouched). On the real server, create a dedicated **least-privilege** user:
> - full rights on the app database only;
> - `SELECT` only on the legacy database (if it is deployed at all; it can be dropped after `legacy:import`).
>
> Use a strong unique password stored only in the server `.env`. Never use root or a shared account in production.

### Source facts (from clean.sql)

| Item | Count | Notes |
|---|---|---|
| Pages | 18 published (+1 draft) | 16 have **empty content**: the PHP template *is* the page. |
| Posts | 54 published | All Gutenberg block HTML, so they render as stored after stripping `<!-- wp:* -->` comments. 17 `[embed]` shortcodes. |
| Properties | 43 (+1 draft) | Empty content; data in meta `type, bedrooms, floors, price, unit_size, address, logo_image_url, ads_image_url`. |
| Sliders | 28 | `_page` = `construction` (26) / `home` (2); `_image_id`, `_image_id2`, `_image_link`, `_image_link2`. |
| Testimonials | 2 | Content + `_testimonial` meta. |
| Categories / tags | 53 / 409 | |
| Menus | 4 | `left-side`, `right-side`, `mobile-menu`, `quicklinks` (44 items). |
| Attachments | 924 | 716 WebP, 170 JPEG, 30 PNG, 6 PDF, 1 MP4, 1 HEIC; 407 have alt text. |
| AIOSEO meta | 156 objects | title, description, keywords, OG, Twitter. Only smart tag used: `#post_excerpt` (8), resolved at import. |

---

## 2. Database schema (migrations)

| Table | Key columns | Source |
|---|---|---|
| `pages` | id, wp_id, slug (unique), title, content (longText), **template** (view key), status, published_at, timestamps | `wp_posts` type=page + `_wp_page_template` |
| `posts` | id, wp_id, slug (unique), title, content, excerpt, featured_media_id, status, published_at, timestamps | type=post |
| `categories` / `tags` | id, wp_id, name, slug, parent_id (categories), description | `wp_terms` + `wp_term_taxonomy` |
| `category_post`, `post_tag`, `category_property` | pivots | `wp_term_relationships` |
| `properties` | id, wp_id, slug, title, excerpt, type, bedrooms, floors (int), price (decimal 14,2), unit_size, address, logo_image_url, ads_image_url, featured_media_id, status, published_at | type=property + meta |
| `sliders` | id, wp_id, title, page_key (`home`/`construction`), media_id, media_id_2, link, link_2, sort_order, status | type=slider + meta |
| `testimonials` | id, wp_id, content, author/extra (from `_testimonial`), status, sort_order | type=testimonials |
| `media` | id, wp_id, path (relative to `/wp-content/uploads/`), mime, width, height, alt, sizes (json), title | type=attachment + `_wp_attached_file`, `_wp_attachment_metadata`, `_wp_attachment_image_alt` |
| `menus` / `menu_items` | menus: id, slug · items: id, menu_id, parent_id, title, url, target, classes, object_type, object_id, sort_order | nav_menu terms + nav_menu_item posts |
| `seo_meta` (polymorphic) | seoable_type, seoable_id, title, description, keywords, og_title, og_description, twitter_title, twitter_description, canonical, noindex | `_aioseo_*` meta + `aioseo_options` defaults |
| `settings` | key, value (json) | Kept `wp_options`: blogname, social links, `live_video`, `why_choose_page`, `generate_settings`, … |
| `leads` | id, form (`register_interest`/`schedule_visit`/`property_inquiry`), name, email, phone, message, visit_date, bedrooms, project, budget, call_time, page_url, utm (json), ip, user_agent, webhook_status, webhook_attempts, mailed_at, timestamps | **New.** Every lead is stored before mail/webhook, so a failure never loses it. |
| `redirects` | from_path (unique), to_path, status_code, hits | **New** (Step 6). |
| `jobs`, `failed_jobs`, `cache`, `sessions` | Laravel defaults | Queue for mail + webhook. |

Comments are **not migrated**: there are 12, all unapproved/spam, and the comment UI is dropped.

---

## 3. Models

`Page`, `Post`, `Category`, `Tag`, `Property`, `Slider`, `Testimonial`, `Media`, `Menu`, `MenuItem`, `SeoMeta` (morphTo), `Setting`, `Lead`, `Redirect`.

- Shared trait `HasSeo` (morphOne `SeoMeta`) on Page / Post / Property.
- Shared trait `Publishable` (`scopePublished`).
- Scopes: `Property::filter($request)` reproduces `property.php` exactly (`type`, `bedrooms`, `floors`, `min_price`, `max_price`, 10 per page). `Slider::forPage('home'|'construction')`.

---

## 4. Routes (same URLs as live, trailing slash preserved)

Live permalinks are `/%postname%/` **with a trailing slash**. Laravel's default `.htaccess` strips trailing slashes, so we remove that rule and add an `EnsureTrailingSlash` middleware (301 for non-slash GET URLs, excluding files and `sitemap.xml`).

| Method | URL | Controller@action | Replaces |
|---|---|---|---|
| GET | `/` | `HomeController` | page 6 / `frontpage.php` |
| GET | `/home-page/` | 301 → `/` | WP front-page canonical |
| GET | `/?s={q}` | `SearchController` (handled inside `HomeController` when `s` is present) | WP search |
| GET | `/blogs/` · `/blogs/page/{n}/` | `BlogController@index` | `blog-page.php` |
| GET | `/category/{slug}/` · `…/page/{n}/` | `BlogController@category` | `archive.php` |
| GET | `/tag/{slug}/` · `…/page/{n}/` | `BlogController@tag` | `archive.php` |
| GET | `/property/` · `/property/page/{n}/` (`?type&bedrooms&floors&min_price&max_price`) | `PropertyController@index` | `property.php` |
| GET | `/property-item/` | `PropertyController@archive` | CPT archive |
| GET | `/property-item/{slug}/` | `PropertyController@show` | CPT single |
| GET | `/feed/` | `FeedController` (RSS) | WP feed |
| GET | `/sitemap.xml` | `SitemapController` (Step 6) | — |
| POST | `/leads/register-interest` · `/leads/schedule-visit` · `/leads/property-inquiry` | `LeadController` (Step 5) | `admin-ajax.php` actions |
| GET | `/{slug}/` (catch-all, **last**) | `ContentController@show` | pages + posts |

**Catch-all resolution order** (same as WordPress):
1. Published page by slug → view from `pages.template`.
2. Published post by slug → `blog.show`.
3. `redirects` table.
4. 404.

The slug `our-location` exists as **both** a page and a post. WordPress serves the page, so we do the same, and Step 6 gives the post a 301 to a new slug.

Legacy endpoints `wp-admin/*`, `wp-login.php`, `xmlrpc.php`, `wp-json/*`, `/slider/*`, `/testimonials/*` and `?p=ID` are handled in Step 6 (410 or 301).

---

## 5. Controllers & services

| Class | Responsibility |
|---|---|
| `HomeController` | Home sliders (`home` and `construction`), testimonials, latest posts. |
| `ContentController` | Catch-all resolver; maps `pages.template` to a Blade view; passes template-specific data. |
| `BlogController`, `PropertyController`, `SearchController`, `FeedController`, `SitemapController` | As in the routes table. |
| `LeadController` + `StoreLeadRequest` | Validation, CSRF, reCAPTCHA (Step 5). |
| `App\Services\Recaptcha` | Server-side verification via `Http::asForm()`, with the secret from `.env`. |
| `App\Jobs\SendLeadNotifications`, `App\Jobs\PushLeadToWebhook` | Queued jobs with retries and backoff; independent of each other. |
| `App\Support\MenuRenderer` | Outputs **the exact WordPress `wp_nav_menu` markup** (`ul.menu`, `li.menu-item menu-item-type-* menu-item-object-* menu-item-{id} current-menu-item`). The CSS depends on it (e.g. `.custom-menu-class li:nth-child(4)`). |
| `App\Support\BodyClass` | Reproduces `body_class()` (`home page-template page-template-frontpage page page-id-6` …). |
| `App\Support\ContentRenderer` | Strips block comments; expands `[embed]` to the same iframe markup WordPress produced. |
| `App\Console\Commands\LegacyImport` | `legacy:import` (idempotent, `--fresh` option). |
| View composers | Header and footer: menus, settings, `config('site.*')` contact data. |

---

## 6. Blade structure

```
resources/views/
├─ layouts/app.blade.php          ← header.php <head> + wp_head output (captured from live) + footer.php
├─ partials/
│  ├─ header.blade.php            ← header.php (nav, mobile menu)
│  ├─ footer.blade.php            ← footer.php (928 lines incl. form JS → AJAX URLs + @csrf token)
│  ├─ modals.blade.php            ← popup() from functions.php (3 forms)
│  ├─ social-links.blade.php      ← template-parts/social_links.php
│  ├─ lightbox-script.blade.php   ← lightbox() from functions.php
│  ├─ tracking.blade.php          ← GTM / Meta Pixel / Ads IDs from .env
│  └─ seo.blade.php               ← title, description, canonical, OG, Twitter, JSON-LD (Step 6)
├─ pages/                         ← one per WordPress template (Step 3)
│  front-page, about-us, blog-page, contact-us, dfo-mall, food-court, hotel-apartments,
│  it-park, lahore-sky-project, live-lahore-sky, location, privacy, property,
│  residential-apartments, sky-terraces, thank-you, default (page.php), elementor-our-project
├─ blog/{index,show,archive,search}.blade.php   ← index.php / single.php / archive.php / parent search.php
├─ property/{show,archive}.blade.php
└─ errors/404.blade.php
```

**Pixel-identical rules:**
- Copy the child-theme assets **unchanged** to `public/wp-content/themes/generatepress_child/assets/`, keeping identical URLs. This also preserves image-search URLs.
- Uploads go to `public/wp-content/uploads/`, so URLs inside post HTML need no rewriting.
- Vendor the CSS that WordPress injects through `wp_head` (GeneratePress `main.min.css`, `generate_dynamic_css_output`, block-library CSS) into `public/legacy/`, in the same load order.
- No Vite or Tailwind during the port, and no markup "clean-ups".
- Verify with Playwright: screenshot each live URL against the Laravel URL at 375 / 768 / 1440 px and diff.

### Page template → view map

| WP template | Page (slug) | Blade view |
|---|---|---|
| frontpage.php | `/` | `pages.front-page` |
| it-park.php | `/it-park/` | `pages.it-park` |
| blog-page.php | `/blogs/` | `pages.blog-page` |
| property.php | `/property/` | `pages.property` |
| contact-us.php | `/contact-us/` | `pages.contact-us` |
| about-us.php | `/about-us/` | `pages.about-us` |
| live-lahore-sky.php | `/lahore-sky-live/` | `pages.live-lahore-sky` |
| lahore-sky-project.php | `/lahore-sky-project/` | `pages.lahore-sky-project` |
| thanku-page.php | `/thank-you/` | `pages.thank-you` |
| privacy.php | `/privacy-policy/` | `pages.privacy` |
| location.php | `/our-location/` | `pages.location` |
| sky-terraces.php | `/studio-and-1-bedroom-apartments/` | `pages.sky-terraces` |
| food_court.php | `/food-court/` | `pages.food-court` |
| dfo_mall.php | `/dfo-mall/` | `pages.dfo-mall` |
| residential_appartments.php | `/residential-appartments/` | `pages.residential-apartments` |
| hotel_appartments.php | `/hotel-appartments/` | `pages.hotel-apartments` |
| (default) page.php | `/why-choose-us/` | `pages.default` |
| Elementor | `/our-project/` | `pages.our-project` (static Blade gallery, using Elementor's rendered markup and CSS captured from live) |

URLs with typos (`/residential-appartments/`, `/hotel-appartments/`) **stay as they are** to preserve rankings. Renaming them is optional in Step 6, with 301s.

---

## 7. Config / .env (placeholders only)

```dotenv
APP_URL=https://lahoresky.com.pk
DB_DATABASE=lahoresky
LEGACY_DB_DATABASE=lahoresky_legacy
QUEUE_CONNECTION=database
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
LEADS_NOTIFY_TO=            # comma-separated
LEADS_WEBHOOK_URL=
LEADS_PROPERTY_WEBHOOK_URL=
RECAPTCHA_SITE_KEY=
RECAPTCHA_SECRET_KEY=       # new key: the old one is exposed
SITE_PHONE_PRIMARY=
SITE_PHONE_SECONDARY=
SITE_WHATSAPP=
SITE_EMAIL=
GTM_ID=
META_PIXEL_ID=
GOOGLE_ADS_CONVERSION=
```

---

## 8. Delivery steps & estimates

| Step | Content | Estimate |
|---|---|---|
| 1 | clean.sql ✅ | done |
| 2 | This plan ✅ | done |
| 3 | Scaffold, asset copy, layout + 17 templates → Blade, live snapshots, visual diff | 4–6 days |
| 4 | Migrations, models, `legacy:import`, SEO meta | 2 days |
| 5 | Lead forms: CSRF, reCAPTCHA, rate limit, queue, mail, webhook, `leads` table | 1–1.5 days |
| 6 | Redirects, sitemap.xml, canonical/meta/OG/JSON-LD, robots.txt | 1 day |
| QA | Playwright visual + form end-to-end tests, cut-over checklist | 1–2 days |

> Practical note: Step 3's views need data, so the schema and importer (Step 4) are built at the start of Step 3. Running the importer against `clean.sql` gives real content to compare against live.
