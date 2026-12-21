# Progress: WordPress → Laravel 13 migration

See `PLAN.md` for the full plan.

## ▶ Resume here (after Step 7 part 1, commit e47d0a0, and docs/DATA_MIGRATION.md, commit a2b5551)
- Step 7 part 1 is approved and committed: Filament admin, security, posts, properties, cache refresh.
- **Owner decisions (2026-12-16):**
  1. The editable page sections plan (7.3) is **approved**.
  2. thank-you, contact-us, our-location, the blogs header and the property header **stay hard-coded**.
  3. Order: **first the remaining admin resources** (list below), **then the page sections**.
- **Data risks before go-live** (details in `docs/DATA_MIGRATION.md` section 6) — **all three handled in 7.4b** (ID range 100000, `--only-new`, `clean_dump.py`):
  1. **A re-import overwrites admin content.** `legacy:import` updates every row by `wp_id`, rebuilds the category/tag links, rewrites options, menus, sliders and testimonials, and deletes rows not in WordPress (including anything created in the new admin). Plan: content freeze, then one final import before cut-over. If admin edits must happen earlier, build an `--only-new` mode first.
  2. **ID clash.** New admin items get max `wp_id` + 1, which can collide with IDs live WordPress hands out after the 2026-12-14 backup. Before any real admin content is created, give the new admin its own ID range (for example from 100000) in `App\Support\Site\WpIds`.
  3. **The clean step is not scripted.** `clean.sql` was filtered by hand in Step 1. Before the freeze, write `tools/data/clean_dump.py` and prove it reproduces today's `clean.sql` from today's dump.
- **Groups A, B and C (7.2c–e) approved** (owner, 2026-12-18: local placeholder avatar instead of Gravatar; comments stay plain text; Reply link as it is).
- **Page sections (7.3c):** Batch 1 approved (labels stay as generated; rename once at the end). **Batches 2 and 3 approved.** Final polish (owner, 2026-12-19), one commit per group: 1. clear admin labels ✅; 2. go-live data risks ✅; 3. live-site bugs ✅; 4. `docs/DEPLOY.md` ✅ (approved). Pre-launch audit fixes (7.5): Groups 1–3 ✅ (approved). `launch:check` (7.6) ✅. All page sections planned in 7.3 are now editable (11 pages, 1,001 sections; why-choose-us keeps its block content); hard-coded by decision: thank-you, contact-us, our-location, blogs header, property header.
  - Later: rename the generated block/field labels once, at the end. Per batch: run `tools/sections/convert.py` on each view, add a `seed_page_sections_batchN` migration, tests, full suite + sweep once, commit.
  - Hard-coded by decision: thank-you, contact-us, our-location, the blogs header, the property header.
- Next resources, in order. Per group: only the new tests while developing; the full suite and the 167-URL sweep once at the end of the group; commit after a clean secrets scan.
  1. ~~Sliders~~ ✅
  2. ~~Testimonials~~ ✅
  3. ~~Categories~~ ✅
  4. ~~Menus and menu items~~ ✅
  5. ~~Media library~~ ✅
  6. ~~Comments moderation (approve/spam/delete; show approved comments on posts) + comment-save test~~ ✅
  7. ~~Leads (read-only list, filters, CSV export)~~ ✅
  8. ~~Site settings (whitelisted options only)~~ ✅
- How to verify:
  - build the baseline from the last approved commit in a separate `git worktree` with its own `composer install`;
  - run `python -I tools/snapshot/sweep.py baseline|compare <base>`;
  - start servers with `PHP_CLI_SERVER_WORKERS=4 QUEUE_CONNECTION=null`;
  - remove the worktree afterwards (it holds a copy of `.env`).
- Owner actions still open: `LEADS_NOTIFY_TO` holds a test address; replace it with the two final addresses (comma separated), then `php artisan config:clear` and `php artisan queue:restart`. (`SITE_PRIVACY_EMAIL` and `MAIL_PASSWORD` are set, 2026-12-21.)

## Steps 1–2 ✅
- `lahoresky-rea/src/clean.sql`: 7 WordPress tables only; `wp_options_log`, triggers, secrets, contact data and webhooks excluded.
- `PLAN.md`: schema, routes, controllers, Blade structure.

## Step 3 setup ✅
- Laravel 13.46 on PHP 8.4.28.
- MariaDB 10.4 (XAMPP) databases `lahoresky` (app) and `lahoresky_legacy` (`clean.sql` import, verified).
- Connection `legacy` is read-only (`SET SESSION TRANSACTION READ ONLY`).
- Local development uses XAMPP root. XAMPP system data stays untouched (its `mysql.db` grant table is corrupt). Production needs a least-privilege user (see `PLAN.md`).
- Live reference capture: `tools/snapshot/capture.mjs` → `reference/`. Tracking domains are blocked and the request rate is about 1 every 3 s.

## Batch 1: shared layout + Home page

### Done
- **Assets** copied to identical public URLs:
  - `public/wp-content/themes/generatepress_child/` (CSS, JS, images, `style.css`, `custom-footer.js`);
  - GeneratePress `main.min.css` and `menu.min.js`;
  - Elementor `frontend.min.css`;
  - `public/wp-content/uploads/` (4,682 files; scanned clean: no PHP, no disguised files).
- **`config/site.php`**: every ID and contact value comes from `.env`; placeholders only.
- **`App\Support\Legacy\LegacyContent`**: read-only data layer (options, meta, permalinks, sliders, testimonials, latest posts, logo, WordPress-identical `<img srcset>`). Step 4 swaps it to Eloquent behind the same methods.
- **`App\Support\Wp\Texturize`**: port of the common `wptexturize` rules.
- **`App\Support\Legacy\Excerpt`**: `the_excerpt()` incl. block filtering, 55 words, GeneratePress "Read more".
- **`App\Support\Wp\MenuRenderer`**: `wp_nav_menu` walker output, byte-identical.
- **`App\Support\Wp\BodyClass`**: `body_class()`.
- **Views**: layout (`layouts/app`), header, footer, modals, social links, tracking partials, legacy `wp_head`/`wp_footer` blocks, `pages/front-page`. Generated by `tools/convert/batch1.py` from the original theme. The script fails if PHP tags, IDs, phone numbers, ipify/ipapi or unpkg survive.
- **Route/controller**: `GET /` → `HomeController`; view composer `LayoutComposer`. `POST /leads/submit` returns 503 until Step 5.
- **HTML check vs live**: body class, 4 menus, logo and testimonials are byte-identical; the hero slider and post cards are identical apart from whitespace.
- **Tools**: `tools/snapshot/compare.mjs` (pixel diff) and `sidebyside.mjs`.

### Visual comparison (Home, carousels frozen on slide 1) ✅
- Tool: `tools/snapshot/frozen.mjs` (capture + diff); live baseline in `reference/frozen/`, local in `comparison/frozen-local/`.
- Fixed: `mobile_logo_home()` inline CSS was not included → +130 px header offset. Now pushed into `wp_head` by the Home view.
- Result: 1440 0.13 % diff, same height; 768 0.16 %, same height; 375 0.57 %, local 7 CSS px shorter.
- Remaining differences:
  - Footer phone/email blank (empty `.env`); expected.
  - Sub-pixel anti-aliasing in the features carousel; not visible.
  - 375 only: 7 px height gap, explained in Batch 3 (see *375 px height gap: root cause* below).

### Reference capture ✅
- 127 URLs fetched as HTML: 125 returned HTTP 200.
- Screenshots: 28 pages × 3 widths, all complete.
- 10 shots timed out at 60 s. All succeeded on one retry with a 120 s timeout (`reference/retry-results.json`).

## Batch 2: inner-page shared pieces + about-us, contact-us, blogs ✅ (approved)

### Shared inner-page pieces
- `PageController`: maps the page's `_wp_page_template` to a view; 404 for unknown pages or out-of-range pages.
- Routes:
  - `/about-us/`, `/contact-us/`, `/blogs/`, `/blogs/page/{n}/`;
  - `/blogs/page/1/` → 301 to `/blogs/`;
  - `/blogs/page/7/` → 404.
- Titles and canonicals as on live (`About Us &#8211; Lahore Sky`, `Blogs &#8211; Page 2 &#8211; Lahore Sky`, canonical `/blogs/` on paged URLs).
- `BodyClass` supports paged URLs (`paged … paged-2 page-paged-2`).
- Menus keep "Blogs" as the current item on `/blogs/page/N/`.
- `App\Support\Wp\Paginate`: `paginate_links()` port (end_size 1, mid_size 2, prev/next).
- `LegacyContent`: `postCards()` (offset/limit), `publishedPostCount()`, 150×150 `attachmentImageSize()`, `categoryListHtml()` (hierarchical hide_empty and `/category/parent/child/` links), `pageBySlug()`.
- `tools/convert/batch2.py`, sharing `tools/convert/wpconv.py` with `batch1.py`.
- Facebook share `api_key` moved to `.env` (`FACEBOOK_SHARE_APP_ID`, placeholder).

### Fixes to Batch 1 found during Batch 2
- Laravel `url()` strips trailing slashes. New `wp_url()` helper (`app/Support/helpers.php`); `/why-choose-us/` and `/feed/` were affected.
- The converter's link rule wrote `href=\"…\"` (literal backslashes). Fixed in `wpconv.common()` and all views regenerated.
- Asset URLs now carry the live `?ver=` strings (theme CSS/JS 7.1.5, child `style.css` 1717149673, `post-1927.css` 1797251112).
- Read-more `title`/`aria-label` are texturized (`&#8217;`) like GeneratePress.

### HTML check (`tools/snapshot/htmldiff.py`, token diff vs `reference/html`)
Home, about-us, contact-us, blogs and blogs page 2 have **0 unexpected differences**. Expected differences only:
- tracking, contact and Tawk/WhatsApp values (empty `.env`);
- the lead endpoint;
- libphonenumber served locally;
- no geo-IP lookup;
- emoji, speculation-rules and Hostinger scripts omitted;
- the LiteSpeed comment.

### Pixel comparison (frozen carousels, `tools/snapshot/frozen.mjs`)
| Page | 375 | 768 | 1440 |
|---|---|---|---|
| about-us | 0.64 % | 0.22 % | 1.76 % |
| contact-us | 0.92 % | 0.07 % | 0.09 % |
| blogs | 0.38 % | 0.01 % | 0.01 % |

Heights are identical at 768/1440. At 375 the local page is 7 px shorter (the known blank-footer effect).

Every remaining region is one of:
- the autoplaying YouTube video at the top of about-us (different frame);
- blank phone/email lines (contact block + footer, empty `.env`);
- the 375 footer offset caused by those blanks.

### Known minor issues
- 375 px: 7 px height gap, root cause found in Batch 3 (see below).
- The commented-out `blogcategories` block is rendered inside its HTML comment as on live (invisible).

## Batch 3: project and floor pages ✅ (approved)

### Pages
| URL | Source | View |
|---|---|---|
| `/lahore-sky-project/` | `lahore-sky-project.php` | `pages/lahore-sky-project` |
| `/dfo-mall/` | `dfo_mall.php` | `pages/dfo-mall` |
| `/food-court/` | `food_court.php` | `pages/food-court` |
| `/it-park/` | `it-park.php` | `pages/it-park` |
| `/studio-and-1-bedroom-apartments/` | `sky-terraces.php` | `pages/sky-terraces` |
| `/residential-appartments/` | `residential_appartments.php` | `pages/residential-appartments` |
| `/hotel-appartments/` | `hotel_appartments.php` | `pages/hotel-appartments` |
| `/our-project/` | Elementor page (`elementor_header_footer`) | `pages/elementor` + `App\Support\Elementor\Renderer` |

- `tools/convert/batch3.py`; `page_shell()` moved into `wpconv.py`.
- Two hard-coded `tel:` links (dfo-mall, residential) now use `config('site.contact.phone_primary_tel')`. That number was added to the converter's forbidden-literal check.
- **Elementor renderer** (`app/Support/Elementor/Renderer.php`):
  - Reads `_elementor_data` read-only and prints Elementor 4.3 markup for container (flex/grid, boxed/full, data-settings), heading, text-editor and image.
  - Images: size, srcset, first image `fetchpriority`, the rest `loading="lazy"`, links with `esc_url` scheme fix.
  - Unknown widgets throw instead of rendering wrongly.
- Elementor assets: `widget-heading/-image.min.css` and the `*.min.js` files were copied from the backup (the 57 `.php` asset manifests were not copied).
- Fetched once from live: `uploads/elementor/css/post-1928.css` (generated CSS, not in the backup) and `wp-includes/js/jquery/ui/core.min.js` 1.14.2. Both scanned: no PHP, no script.
- `elementorFrontendConfig` comes from `resources/elementor/frontend-config.json`. The two WordPress AJAX nonces are blank: they are session-bound and there is no `admin-ajax` here.
- `LegacyContent::attachmentImageFor()`: `wp_get_attachment_image()` for any size, incl. the content-filter attribute order.
- `BodyClass`: `elementor-template-full-width`; de-duplicated `page-template-elementor_header_footer`.

### Fixes to shared code found during Batch 3
- Menu: `current-custom-ancestor/-parent` classes removed. WordPress only adds `current-{object}-*` for real page ancestors, and no published content has a parent.
- Converter: query strings stay outside `url()`, so `&` is no longer escaped to `&amp;` (sky-terraces video URL).

### HTML check: 0 unexpected differences on all 13 converted URLs
Covers Home, about-us, contact-us, blogs (+ page 2) and the 8 Batch 3 pages. The `<head>` stylesheet order of our-project matches live (Hostinger CSS intentionally omitted).

### Pixel comparison (frozen carousels; 120 s timeout + 1 retry)
| Page | 375 | 768 | 1440 | Note |
|---|---|---|---|---|
| our-project | 0.65 % | 0.02 % | 0.01 % | |
| dfo-mall | 0.34 % | 0.04 % | 0.02 % | |
| food-court | 0.48 % | 0.05 % | 0.02 % | |
| it-park | 0.32 % | 0.04 % | 3.82 % | 1440: the live frozen shot was 60 px short (7,151 px). The original live capture is 7,211 px, the same as local. Live capture glitch, not a code difference. |
| residential-appartments | 0.37 % | 0.05 % | 0.02 % | |
| hotel-appartments | 0.27 % | 0.03 % | 0.01 % | |
| lahore-sky-project | 1.02 % | 1.75 % | 2.10 % | Live frozen capture timed out twice (120 s + retry). Compared with the non-frozen reference: the differing regions are carousel/video frames; heights are identical. |
| studio-and-1-bedroom-apartments | 4.12 % | 8.69 % | 14.91 % | Same as above: three large slider/video blocks on different frames; heights are identical. |

The remaining small regions on every page are the footer PHONE 2 line and the contact rows (see below).

### 375 px height gap: root cause (hypothesis 3 of 3)
- Measured by rendering the saved live HTML with local assets: only the footer "Contact info" column differs (live 7 px taller).
- On live, footer PHONE 2 is written with a space inside the number (it, so it wraps in the narrow mobile column). `.env` `SITE_PHONE_SECONDARY` holds a different number without a space, which fits on one line.
- Putting the live text into the local page adds exactly 7 px; restoring the removed HTML comment changes nothing.
- **No code issue.** Pages match at 375 when `SITE_PHONE_SECONDARY` holds the same text as the live footer.
- The Batch 2 explanation ("blank contact values") was incomplete; this replaces it.

## Batch 4: remaining static/info pages ✅ (approved)

### What was left (published pages vs PLAN.md)
| Page | Template | Status |
|---|---|---|
| `/why-choose-us/` | `page.php` (default) | converted → `pages/default` |
| `/thank-you/` | `thanku-page.php` | converted → `pages/thank-you` |
| `/lahore-sky-live/` (Updates) | `live-lahore-sky.php` | converted → `pages/live-lahore-sky` |
| `/privacy-policy/` | `privacy.php` | converted → `pages/privacy` |
| `/our-location/` | `location.php` | converted → `pages/location` (the page wins over the post of the same slug) |
| `/property/` | `property.php` | later (property list, excluded) |
| `home-page` (ID 6) | `frontpage.php` | already served at `/`; the `/home-page/` → `/` redirect belongs to Step 6 |
| — | `archive.php`, `single.php`, `index.php` | later (blog/property single, archives) |

### Built
- `tools/convert/batch4.py`. `wpconv.page_shell()` now accepts a `//` comment after `get_header();` (Updates template).
- `App\Support\Wp\Content`: `the_content()` for block content, as live prints it:
  - block comments removed;
  - `wp-block-paragraph` class added to paragraphs;
  - text texturized;
  - images get width/height, srcset/sizes, `fetchpriority` on the first and `loading="lazy"` on the rest, plus `decoding="async"`;
  - no `wpautop`.
- `LegacyContent::sizeForFile()`.
- Updates page: construction sliders via `sliders('construction')`, same desktop/mobile markup. The commented-out iframe still prints the `live_video` option, as on live.
- Thank-you: the hard-coded Google Ads conversion snippet moved to `partials/tracking/ads-conversion`. It reads `GOOGLE_ADS_CONVERSION`; nothing is printed while that key is empty.
- Breadcrumb calls map to nothing (they print nothing on live).

### HTML check
All 18 converted URLs have 0 unexpected differences. The only Batch 4 difference is the Ads conversion snippet on thank-you, which is expected because `GOOGLE_ADS_CONVERSION` is empty.

### Pixel comparison (frozen carousels)
| Page | 375 | 768 | 1440 |
|---|---|---|---|
| why-choose-us | 0.85 % | 0.02 % | 0.01 % |
| thank-you | 0.72 % | 0.02 % | 0.01 % |
| lahore-sky-live | 0.59 % | 3.28 % | 0.01 % |
| privacy-policy | 0.55 % | 0.02 % | 0.01 % |
| our-location | 1.13 % | 0.02 % | 0.01 % |
| lahore-sky-project (new frozen baseline) | 0.17 % | 0.01 % | 1.33 % |
| studio-and-1-bedroom-apartments (new frozen baseline at 375/768) | 1.51 % | 2.78 % | 14.91 % (old non-frozen baseline) |

Heights are identical at 768/1440 on every page.

What explains the remaining differences:
- **375:** the PHONE 2 footer line (see the Batch 3 root cause).
- **lahore-sky-live 768:** the YouTube live player (controls and title overlay) differs between captures.
- **studio 375/768:** the autoplaying sky-terrace MP4 video is on a different frame. At 1440 the old baseline also has its sliders on different slides.
- **lahore-sky-project 1440:** the auto-opening "Schedule a visit" popup sits at a different height in the two captures, so it covers different content.

### Missing baselines (one-time 180 s retry, one width at a time)
- lahore-sky-project: all 3 widths captured; frozen comparison above.
- studio-and-1-bedroom-apartments: 375 and 768 captured. 1440 failed again. **Known limitation:** the older non-frozen baseline is accepted for 1440, with no further retries.

### Live-site bugs reproduced as-is (not fixed, for parity)
**Decision (owner):** keep parity now and fix both in the **final polish step**. Do not fix them earlier.
- lahore-sky-project has an `<img>` whose `src` is a PDF (the brochure), so the browser shows a broken image on live too.
- `style.css` references `assets/images/mapbg.jpg`, which returns 404 on live too (the theme ships `mapbg.webp`).

## Batch 5: dynamic pages ✅ (approved)
Scope: `/property/` (filters + pagination) + `/property-item/{slug}/` (43), blog single posts, category archives (incl. `/category/apartments/` + paged).
Notes so far:
- `property.php` overrides `$wp_query` (footer menu: no current item). Filters reproduce WP meta_query quirks exactly: `floors` present and not `'0'` → `absint` (empty → floor 0 → no results); price filters `CAST(meta_value AS SIGNED)` vs `floatval`; all clauses AND; 10 per page, date DESC.
- The card's WhatsApp/tel links hard-code the sales number → `config('site.contact.*')`.
- Card image: unregistered size `maisonco-featured-image-large` → WP uses the full file but keeps that size in the class; `post_class()` = `osf-property-article column-item cut-artical  post-ID property type-property status-publish has-post-thumbnail hentry` (double space).
- Property singles use `single.php` (no own template); property `post_content` is empty. Body class `property-template-default single single-property postid-ID ... featured-image-active`; posts: `post-template-default single single-post postid-ID single-format-standard ... featured-image-active`.
- `single.php`: thumbnail, title, `the_content()` (blocks → `Wp\Content`), tags (`/tag/slug/`), share buttons hard-coded to one post (keep; FB api_key → config), prev/next by date with 150×150 thumbs (only when they have a thumbnail), comment form (comments open; no comments exist; form posts to `wp-comments-post.php` → non-functional until later, like lead forms), sidebar = categories list + latest post per category.
- `archive.php`: `single_cat_title(' ')`, main query = category incl. children, 10/page, `paginate_links()` default; breadcrumbs print nothing.

### Built so far (checkpoint)
- `tools/convert/batch5.py` → `pages/property`, `pages/single`, `pages/archive`. All three pass the converter checks (no PHP/IDs/phones).
- `partials/comments.blade.php`: WordPress `comment_form()` markup from live (post ID/path variables; posting not wired).
- `App\Support\Legacy\LegacyQueries`: property filters, `post_class()`, adjacent posts, terms, categories (visible/tree/path), category post IDs.
- `App\Http\Controllers\ContentController`: `properties()`, `property()`, `post()`, `category()`.
- `Paginate::links()` now carries the query string (filters) onto page links, like `paginate_links()`.
- Routes: `/property/`, `/property/page/{n}/` (1 → 301), `/property-item/{slug}/`, `/category/{path}/` + `/page/{n}/` (404 past the last page), and `/{slug}/` for posts (after pages; excludes `property`).
- Smoke test: all routes respond; `/category/apartments/page/2/`, unknown category/property → 404 (live gives 404 for that page too).
- Fixed after the first diff: property cards get their `category-*` classes (the property type uses the category taxonomy); cards after the first get `loading="lazy"`; post content images are all `loading="lazy"` when the featured image already took `fetchpriority`.

### HTML check (final): `htmldiff.py` vs saved live HTML, known .env/tracking lines filtered
- **All 43 properties and all 53 posts** plus every Batch 1–4 URL (116 URLs) were swept after the last change. **114/116 have 0 unexpected differences.**
- `/thank-you/`: 1 = the Google Ads conversion snippet (expected, from .env).
- `/property/`: 6 = the old `reference/html` baseline is the logged-in LiteSpeed cache (see below). Against the fresh Batch 5 capture the card markup is identical; only the admin-bar parts differ.
- Category archive, 2 posts and 2 properties also checked against the fresh Batch 5 live HTML (`reference/html-b5/`): 0 unexpected differences.
- Every page shows 1 phone-text difference (2 on contact-us): `.env` PHONE 1 now has a space that live does not have (owner's edit; display only, `tel:` links are digit-normalized).
- `FACEBOOK_SHARE_APP_ID` in `.env` holds a page URL; live uses a numeric app ID in the share link. Owner to set the right value (not changed by me).

### Fixes after the first HTML check (all in shared code, no per-page hacks)
- **Route collision (serious, caught by the check):** page slugs and post slugs both used the URI `/{slug}/`. Laravel keeps one route per URI, so the post route silently replaced the page route. Now there is one `/{slug}/` route: converted page slugs go to `PageController` (the page wins on `our-location`), and everything else is a post lookup (404 when unknown).
- `Wp\Content` (block `the_content()`):
  - `core/gallery`: `wp-block-gallery-N is-layout-flex wp-block-gallery-is-layout-flex` and `data-id` on the inner images; the gap CSS goes into `core-block-supports-inline-css` in the footer.
  - `core/buttons`: flex layout classes and container CSS.
  - `core/button` "outline" style: `is-style-outline--N` plus `block-style-variation-styles-inline-css`. Galleries and variations share one `wp_unique_id()` counter, in document order.
  - `core/shortcode`: `[embed]` or a bare YouTube URL becomes the oEmbed HTML cached in post meta (key = md5(url + 900×1000 defaults), verified), wrapped by wpautop. When there is no cache, it prints a plain link.
  - `core/list`: adds `wp-block-list` when the saved content lacks it.
  - Images without dimensions (attachment missing from the database) get only `decoding="async"` and don't count as "first image". When the featured image exists, all content images are lazy.
- `post_class()`: `hentry` comes before the taxonomy term classes, and properties get `category-*` (the property type uses the category taxonomy).
- Property filters read the raw query string like `$_GET` (an empty `floors=` means floor 0, so no results, as in the template). Pagination links keep the filters the way `paginate_links()` does: urlencoded values, `=` dropped for empty values, `&#038;` separators.

- `/property/page/N/` past the last page → 404, the same rule as `/blogs/page/N/`. (Themed 404 page added in Step 6.4.)

- **Stylesheet set per page type (found in the pixel run; affects all batches):** the shared layout printed Elementor CSS and fonts on every page and never printed `wp-block-library`. On live, only Elementor-built pages (home, our-project) load Elementor CSS. All other pages load `wp-block-library` instead (WordPress 7.1.5 file, fetched once from live), every page loads the Hostinger block CSS (copied from the backup plugin), and singles with comments open load GeneratePress `comments.min.css` (copied from the backup theme). The layout now follows that via the `elementorStyles` / `commentsOpen` flags. Verified: the `<link>` sequence matches live for home, our-project, about-us, a property and a post. (`htmldiff.py` skips `<link>` tags, which is why the HTML check missed this.)
- Comments closed on a post (`comment_status`) → no comment form and no comments CSS, as on live.
- `the_title()` is texturized before escaping (`NOC&#8217;s`); images with an inline `width: Npx` style get scaled `width`/`height` and matching `sizes`, as WordPress does.

### Live-site problems found during Batch 5 (not migration issues; for the owner)
- **`/property/` is served from the LiteSpeed cache in a logged-in admin state.** Anonymous visitors get the WordPress admin bar (an admin username, Customize/Edit Page/Hostinger links), `logged-in admin-bar` body classes and old `?ver=7.0.1` assets. This was seen in both the earlier snapshot and the Batch 5 capture. Recommended now on live: purge the LiteSpeed cache for `/property/` and make sure logged-in pages are never publicly cached. The Laravel version never renders an admin bar.
- It also explains the `/property/` screenshot difference: the admin bar adds 32 px (1440) / 46 px (768, 375) at the top.

### Known limitation (Batch 5)
- **Buttons layout hash:** WordPress names the buttons container `wp-container-core-buttons-is-layout-<hash>`. Its exact hash input could not be reproduced without the core source (time-boxed). The content uses only 2 layouts, so `Wp\Content::BUTTON_LAYOUT_HASH` maps them to the hashes seen on live. A new layout (once the admin exists) would get a stable but non-WordPress hash; that is harmless, because the CSS is generated with the same class.
- **Property filter pagination with query arguments** follows WordPress's code path (`add_query_arg` + `esc_url`) but was not checked against live, to stay within the live-capture budget.
- The template echoes `min_price` / `max_price` unescaped on live (an XSS hole). Locally they are escaped; for normal input the output is identical.
- The comment form is printed as on live, but posting is not wired up yet (no comments exist; comments are handled with the forms later).

- Image width fix: only a style that is exactly `width: Npx[;]` scales an image's dimensions (live keeps the full size for `width:856px;height:auto`).

### Pixel comparison (frozen carousels; live captured once, no retries needed)
After the stylesheet fix the local side was re-captured (no new live requests) and diffed against the same live shots.

| Page | 375 | 768 | 1440 | Cause of what remains |
|---|---|---|---|---|
| `/property/` | 23.10 % | 24.04 % | 28.64 % | Live is the logged-in cache: admin bar shifts everything 46/46/32 px. After removing that offset: 3.97 / 8.74 / 10.51 %, all in the first viewport: the fixed "Schedule a visit" popup + overlay does not move with the admin bar, plus an admin-only image over the first card. Card markup identical. |
| property-item `1-bed-apartments-at-lahore-sky` | 0.01 % (was 9.37) | 0.01 % (was 6.42) | 0.00 % | — |
| property-item `2-bed-apartment-on-installments-…` | 0.01 % (was 9.37) | 0.01 % (was 6.42) | 0.00 % | — |
| post `how-to-buy-commercial-property-in-2024` | 0.00 % (was 3.98) | 6.60 % (was 9.29) | 11.86 % | Live capture: lazy-loaded content images still blank when the shot was taken; local shows them. HTML identical. |
| post `studio-vs-1-bedroom-apartments` | 0.00 % (was 4.33) | 0.00 % (was 3.22) | 0.00 % | — |
| `/category/apartments/` | 0.03 % | 0.01 % | 0.01 % | — |

Before → after causes: the 9 % / 26 px on singles was the missing comments CSS (the consent checkbox wrapped); the gallery bands were the missing `wp-block-library` CSS.

Regression (Batches 1–4, local re-capture vs existing live shots): all ≤ 0.21 % except the known ones: about-us 1440 8.61 % (autoplaying YouTube background, different frame), it-park 1440 3.82 % (live shot 60 px short, known), lahore-sky-live 768 2.64 % (YouTube live player). our-location 768 showed 13.35 % once (popup and fixed buttons 70 px lower); a second local capture gave 0.02 %, so it was a capture glitch.

### Batch 5 status: approved
- Owner decisions: the `/property/` live cache will be purged by the owner (its known difference stays logged above); `FACEBOOK_SHARE_APP_ID` and the PHONE 1 spacing are set by the owner in `.env` (never edited by me).

## Step 4: Laravel tables + data import ✅ (approved; no Filament)

### Tables (`database/migrations/2026_12_15_000100_create_content_tables.php`)
`media`, `pages`, `posts`, `properties`, `categories`, `tags`, `categorizables`, `taggables` (polymorphic pivots, morph map `post`/`property`/`page`), `menus`, `menu_items`, `sliders`, `testimonials`, `options`, `seo`. Models in `app/Models` (`Page`, `Post`, `Property` share `Concerns\WpPostShape`: `wp()` gives the WordPress-shaped object the ported helpers expect).
- Every row keeps its WordPress ID in `wp_id` (printed in the HTML as post-N / page-id-N / menu-item-N / wp-image-N, and the key for future redirects). Posts/properties also keep `old_slugs` (`_wp_old_slug`, 21 values) for redirects.
- Elementor data is stored as the raw JSON string (longText): its key order is printed in `data-settings`. Media sizes are stored as an ordered list (srcset order follows it).
- Property fields (`type`, `bedrooms`, `floors`, `price`, …) are strings, null when the WordPress meta row was absent, so the filters behave exactly as the old `meta_query`.
- `seo`: one row per published URL (114). `title` / `description` / `canonical` are overrides and stay null = the WordPress defaults live prints today (live prints no meta description; its AIOSEO plugin is inactive). The old AIOSEO values are kept in `seo.aioseo` for Step 6.

### Importer: `php artisan legacy:import`
- Reads the `legacy` connection only; matches rows on `wp_id` (update in place), deletes rows that disappeared, rebuilds pivots, one transaction. Ran twice: identical counts (idempotent).
- Counts: options 32, media 924, categories 53, tags 409, pages 19 (18 published + 1 draft), posts 54, properties 44 (43 + 1 draft), category links 88, tag links 404, menus 4 / items 44, sliders 28, testimonials 2, seo 114, thumbnails pointing at missing media 0.
- Not copied: wp_options outside a 32-name whitelist (no plugin settings, keys, webhooks or admin email), users, comments, revisions, attachment `image_meta` (camera/credit/copyright). A guard stops the import if a copied field contains an email address or a webhook URL (retina upload file names with an "at 2x" suffix are allowed). Pre-scan: no real email/webhook in the content. Some blog post bodies (and one AIOSEO description) contain the sales phone number as visible text; that is page content shown on live, so it is copied as content (not code, not PROGRESS).

### Switching page types (each followed by the full 116-URL HTML sweep vs saved live HTML)
New data layer `App\Support\Site\SiteContent` (same method names/output as `LegacyContent`, reads the new models; all IDs are WordPress IDs).
| Step | Switched | Sweep (116 URLs) | Without legacy DB (port 8001, legacy connection pointed at a non-existent DB) |
|---|---|---|---|
| 1. Home + shared layout | `HomeController`, `LayoutComposer` (logo, options, footer social links), `MenuRenderer` (4 menus) | 114 × 0; only the known thank-you (Ads snippet) and /property/ (logged-in baseline) lines | `/` 200, 0 differences |
| 2. Blogs | `PageController` page lookup (slug + template from `pages`) and blog-page data (post cards, pagination, sidebar, category list) | 114 × 0, same known lines only | `/blogs/`, `/blogs/page/2/`, `/blogs/page/6/` 200 and 0 differences; `/blogs/page/99/` 404 |

| 3. Static + Elementor pages | rest of `PageController` (Elementor renderer reads `pages.elementor_data`, block content `Wp\Content` reads media + post oEmbed cache, construction sliders, about-us testimonials) | 114 × 0, same known lines | all 18 page URLs 200, 0 differences |
| 4. Properties + posts | `ContentController` property list (filters, pagination) + `single()` for properties and posts, via new `App\Support\Site\SiteQueries` | 114 × 0, same known lines | all 43 properties + 53 post URLs 200, 0 differences; only `/category/…` still failing (expected) |
| 5. Category archives | `ContentController::category()` | 114 × 0, same known lines | see final proof |

**Final proof (legacy database disabled):** a second server (port 8001) runs with the legacy connection pointed at a database that does not exist. Full 116-URL sweep: **114 × 0 differences, 0 errors**, and the 2 remaining pages (thank-you: Ads snippet; /property/: logged-in live baseline) differ by exactly the same lines as on the normal server. The sweep now records any non-200 answer as `ERR` (before, an error page was silently counted as 0 differences).

**Removed:** `App\Support\Legacy\LegacyContent` and `LegacyQueries` (the read-only WordPress layer). `Excerpt` (pure text helper) moved to `App\Support\Wp`. Only `php artisan legacy:import` still uses the `legacy` connection.

### Bugs found and fixed during Step 4
- **Property price filters returned a 500 error locally** (since Batch 5): the old raw SQL named `m.meta_value` without the table prefix. The Batch 5 "0 results" for `min_price` / `max_price` were error pages that the article count read as 0. The new query matches the WordPress-equivalent SQL (same rows, same order) for six price cases, e.g. `min_price=3` → 11, `max_price=1` → 7.
- **URLs without the trailing slash answered 200** (duplicate pages). WordPress `redirect_canonical()` sends a 301 to the slash URL; now `App\Http\Middleware\AddTrailingSlash` does the same (query kept; files with an extension and `/up` excluded).
- The layout composer cached menus in a static property (would leak between requests in one process); now cached per request.

### Feature tests (`tests/Feature/SiteRoutesTest.php`): 14 tests, 182 assertions, all pass
Run with `php artisan test`. They use the imported `lahoresky` database read-only and point the legacy connection at a non-existent database (`phpunit.xml`), so they also prove the app runs without WordPress data. Covered: home, all 17 converted pages, all 43 properties and 54 post URLs, trailing-slash 301s, `/page/1/` → base 301, blog pagination + 404 past the end, page-wins-over-post (`our-location`), 404s (unknown page/property/category, `/category/apartments/page/2/`, `/property/page/99/`), category archive, property filters (9 cases) and filter-preserving pagination links. (Laravel's test client strips trailing slashes; the test class sends URLs exactly as written.)

### Left for later steps
- The `seo` overrides are stored but not yet read by the layout (all null = identical output); wire them with the meta/redirect work in Step 6, together with `old_slugs` redirects.
- The live-only `/property/` and thank-you differences stay logged (owner purges the live cache).

## Step 5: lead forms + comments ✅ (approved)

### How live worked (backup theme, read-only)
- All four lead forms posted to `admin-ajax.php` (`send_form_email`, `send_property_form_email`). The handler mailed the visitor and two hard-coded admin addresses, then posted JSON to a webhook URL from `wp_options`. **Nothing was stored**: if a mail or the webhook failed, the visitor got an error and the lead was lost. The admin mail used the visitor's address as `From` (header injection risk). reCAPTCHA was only checked in the browser; the server-side check existed but was never called for these forms, and its secret was hard-coded in the theme (must be rotated). The "Schedule a visit" date field had no `name`, so the visit date was never sent.

### Built
- Tables `leads` and `comments` (`database/migrations/2026_12_15_000200_…`), models `Lead`, `Comment`.
- `POST /leads/submit` → `LeadController` (one endpoint, as the converted footer scripts already used). Answers in the `wp_send_json_*` shape the scripts read (`{"success":true,"data":{"redirect":"…/thank-you/"}}`; errors `{"success":false,"data":{"error":"…"}}`, also for 419 and 429). Form type from the scripts: `contact`, `register_interest`, `schedule_visit`, `property_inquiry` (the `send_property_form_email` action always means property inquiry).
- The lead is **saved first**, then two independent queued jobs: `SendLeadNotifications` (admin mail to `LEADS_NOTIFY_TO` with Reply-To = visitor; visitor thank-you mail with live's subject/text; each mail recorded so a retry never sends twice) and `PushLeadToWebhook` (same JSON keys/order as live, contact forms → `LEADS_WEBHOOK_URL`, property inquiry → `LEADS_PROPERTY_WEBHOOK_URL`; 5 tries with backoff; status `sent` / `failed` / `skipped` and the response code stored on the lead).
- Protection: Laravel CSRF via the `XSRF-TOKEN` cookie sent back as a header by the scripts (no token in the page HTML, pages stay cacheable); rate limit 5/minute and 30/day per IP; server-side reCAPTCHA on the register-interest popup when `RECAPTCHA_SECRET_KEY` is set; validation (name, email, phone characters, lengths, `Y-m-d` visit date); only same-host page URLs are stored; UTM/gclid/fbclid kept from the page URL.
- Footer scripts (inside the already-filtered script blocks, no visible markup change): send the form type, page URL, CSRF header and the schedule-visit date.
- Comments: `POST /wp-comments-post.php` (form action unchanged) → `CommentController`, following `wp_handle_comment_submission()`: post must exist and have comments open (else 403 "Sorry, comments are closed for this item."), name + email + text required with WordPress's messages, same length limits, duplicate check (409), 15-second flood check (429), Origin/Referer must be this host (replaces CSRF for this plain HTML form). Every comment is stored **pending**; the visitor sees WordPress's "Your comment is awaiting moderation." after posting. The 12 old WordPress comments are not imported (all spam/unapproved and contain email addresses).

### Checks
- Feature tests: 26 tests / 248 assertions pass (`php artisan test`): 12 new in `LeadFormsTest` (stored + queued, validation shape, property/schedule fields, foreign page URL dropped, reCAPTCHA pass/fail, rate limit, webhook payload keys for both forms, webhook failure kept + retried + `failed`/`skipped`, mails sent once with Reply-To, comment pending + notice, WordPress validation messages, closed comments, duplicate/flood/origin). Tests run in rolled-back transactions with mail/queue/HTTP faked and stray HTTP blocked.
- Browser end-to-end (`tools/snapshot/forms-e2e.mjs`, Playwright): contact form on `/contact-us/` → 200 → lands on `/thank-you/`; a POST without the CSRF header → 419 in the JSON shape. Run against a separate server with `QUEUE_CONNECTION=null` and the webhook URLs pointed at a closed local port, so no test lead could reach the real CRM; the test leads were deleted afterwards (0 leads, 0 jobs left).

### Owner actions before go-live
- Set `LEADS_NOTIFY_TO` (admin addresses), `MAIL_*` (real mailer), and a **new** reCAPTCHA key pair (`RECAPTCHA_SITE_KEY` / `RECAPTCHA_SECRET_KEY`; the old secret is in the theme source).
- Run a queue worker in production (`php artisan queue:work --tries=5`, e.g. supervisor or a cron-started worker); without it, leads are stored but mails/webhooks wait in the `jobs` table.
- Note: `.env` already holds the real webhook URLs, so never run a queue worker locally with that `.env` after test submissions.

### Not in this step
- Comment moderation UI and the display of approved comments (none exist yet): with the admin panel (Filament) later. Until then pending comments are only in the database.
- The "save my name/email" comment cookies (pre-filling the form) are not set.

## Step 6: redirects, sitemap, meta tags, 404 ✅ (approved)

### 6.1 Redirects ✅
`App\Support\Site\LegacyRedirects` (rules) + `App\Http\Middleware\LegacyRedirects` (global, runs before `AddTrailingSlash`, so an old URL typed without its slash still gets one 301). All targets are published content; query strings (utm etc.) are kept.

| Old URL | 301 to | WordPress source |
|---|---|---|
| `/?p=ID`, `/?page_id=ID` (the shortlinks live prints) | permalink of the page/post/property with that `wp_id` | `redirect_canonical()` |
| unknown, draft or slider/testimonial ID | 404 (not the home page) | same |
| `/home-page/` (front page slug) | `/` | `redirect_canonical()` |
| `/{old-slug}/`, `/property-item/{old-slug}/` (all 21 `_wp_old_slug` values) | current permalink | `wp_old_slug_redirect()`, only when the URL would be a 404, so a current slug always wins |
| `/category/{child}/` without the parent path | `/category/{parent}/{child}/` | `redirect_canonical()` |
| `/wp-sitemap.xml`, `/wp-sitemap-*.xml`, `/wp-sitemap-index.xsl` | `/sitemap.xml` | (old core sitemap files) |

- Every URL that stays the same is untouched (trailing slashes as before; tested).
- `lahore-sky-location` is the old slug of post 206, whose current slug `our-location` is taken by the page. It goes to `/our-location/`, which shows the page, as on live.
- Tests: `tests/Feature/RedirectsTest.php` (10 tests). Full suite: 36 tests pass.
- Not reproduced on purpose: WordPress's `redirect_guess_404_permalink()` (a 404 guesses a post whose slug starts with the requested text). It sends visitors to unrelated posts; plain 404 instead.
- Other old WordPress URLs (`?attachment_id=`, `/author/…`, date archives, `wp-admin`/`wp-login.php`/`xmlrpc.php`) answer the themed 404. Owner decisions for the unbuilt live features: see 6.4.

### 6.2 sitemap.xml + robots.txt ✅
- `GET /sitemap.xml` → `SitemapController::sitemap()`: one `urlset` with home first, then the other 17 published pages, 53 posts (newest first), 43 properties and the 44 non-empty categories. 158 URLs, each once, with `lastmod` (date of `post_modified`) on content.
  - Replaces live's core sitemap index (`/wp-sitemap*.xml`, which also listed sliders, testimonials and tags; those have no pages here). Old sitemap URLs 301 to `/sitemap.xml` (6.1).
  - Only URLs that answer 200 are listed: post 206 (`our-location`, shadowed by the page) is skipped, as are the draft page and empty categories. The test requests every sitemap URL.
  - Page slugs now live in one place, `PageController::SLUGS`, used by both the route and the sitemap.
- `GET /robots.txt` → `SitemapController::robots()`: `User-agent: *` / `Allow: /` / `Sitemap: <site>/sitemap.xml`, the same rules as live. Laravel's static `public/robots.txt` (`Disallow:` default) was removed so it can't shadow the route.
- **Live robots.txt warning (for the owner):** live lists, besides `sitemap.xml`, 20 extra `Sitemap:` lines `sitemapNNN.xml` with random numbers. They are not in the backup (only `wp-content` is) and are not WordPress or plugin output. This pattern is typical of SEO-spam injection. Check the live document root for those files and for a modified `robots.txt`. They are not reproduced here.
- **Host header (security, affects all URLs):** canonical, sitemap, robots and redirect URLs were built from the request's Host header. In production they now use `APP_URL` (`URL::forceRootUrl` + `https` in `AppServiceProvider`), so a forged Host header can't reach cached pages. Verified with a production-mode server and a fake Host. Local and test runs are unchanged.
- Tests: `tests/Feature/SitemapTest.php` (3 tests: structure and counts, every URL 200 with slash, robots content).

### 6.3 Meta tags ✅ (parity with live; nothing new invented)
- **Found:** the head had never been compared with live (`htmldiff.py` compares only `<body>`). Two real differences:
  1. Category archives printed a canonical; live prints none there. Removed.
  2. Live prints `<link rel='shortlink' href='…/?p=ID' />` right after the canonical on home (home URL), pages (also when paged), posts and properties; we printed none. Added via `wp_shortlink()` (`app/Support/helpers.php`). These shortlinks resolve through the 6.1 `?p=` redirect.
- The layout prints canonical and shortlink only when the controller sets them (before, it fell back to the current URL on every view).
- Title: unchanged (already identical). No meta description, keywords, OG or Twitter tags, as on live. `robots max-image-preview:large` stays on every page.
- New tool `tools/snapshot/headcheck.py`: compares title, robots, description, keywords, canonical, shortlink, og:* and twitter:* of every saved live page with the local page. Result: **117 of 122 identical**. The 5 others:
  - 2 × 404 pages (`/this-url-does-not-exist-404-check/`, `/category/apartments/page/2/`): live title "Page not found – Lahore Sky"; that is 6.4.
  - 3 live features never built; decided by the owner and handled in 6.4:
    - `/?s=…` search (was: rendered the home page) → 404;
    - `/property-item/` archive → 301 to `/property/`;
    - `/tag/{slug}/` archives → 410 Gone.
- Tests: `tests/Feature/MetaTagsTest.php` (3 tests). Full suite: **42 tests, 1,063 assertions, all pass**.
- The `seo` table overrides (title/description/canonical, all null) are still not read by the layout. Reading them only matters once someone fills them (admin panel), and that goes with the SEO improvements below.

### 6.4 Themed "Page not found" page + owner decisions ✅
- `resources/views/errors/404.blade.php`: GeneratePress `404.php` as live prints it (title "Page not found – Lahore Sky", body class `error404 …`, "Oops! That page can’t be found.", search form, right sidebar with the search block, **Recent Posts** (the 5 newest posts, from the database) and "No comments to show."). The markup was taken from the saved live page; only the home URL and the post list are dynamic. Data: `App\View\Composers\NotFoundComposer` (registered for `errors::404`, the name Laravel's error handler renders).
  - No canonical/shortlink, `robots max-image-preview:large`, the same stylesheet set as a default page (as on live). No menu item is "current", even when a controller had already marked one (e.g. `/blogs/page/99/`).
  - `Route::fallback()` sends every unmatched GET URL through the web middleware, so the 404 page also sets the XSRF cookie the lead popups need.
  - **HTML check vs live 404** (`htmldiff.py`, which now also reads error responses): `/this-url-does-not-exist-404-check/` and `/category/apartments/page/2/` differ only by the known lines (tracking/.env values, emoji/speculation/Hostinger scripts, lead scripts, local libphonenumber, LiteSpeed comment). Content area and sidebar are identical.
  - **Head check:** 119 of 122 identical. The 3 others are the intended changes below.
  - No pixel comparison: there is no live 404 screenshot, and none was captured, to avoid new live requests. The page uses the same stylesheets and shell as `why-choose-us`, which was pixel-checked in Batch 4.
- **Owner decisions for live URLs that were never built:**

| URL | Now | Where |
|---|---|---|
| `/?s=…` (search, also the 404 page's own search forms) | 404 (themed), not the home page | `HomeController` |
| `/property-item/`, `/property-item/page/N/` | 301 → `/property/` (one hop, with or without slash) | `LegacyRedirects::beforeRouting()` |
| `/tag/{slug}/`, `…/page/N/`, `…/feed/` for the 409 old tags | **410 Gone**, same themed page (`errors/410.blade.php`) | `routes/web.php` |
| `/tag/{unknown}/` | 404 | same |
| `/slider/…`, `/testimonials/…` singles | 404 | (no route) |

- **Owner action, tags:** before go-live, check the 409 tag URLs in **Google Search Console** (Pages → indexed `/tag/` URLs, and Performance → clicks/impressions on `/tag/` pages). If any tag page brings real traffic, 301 it to the best matching post or category instead of 410.
- **robots.txt:** the 20 extra `sitemapNNN.xml` lines from live are **not** copied (suspected spam injection, see 6.2).

### 6.5 Tests ✅
- `tests/Feature/NotFoundPagesTest.php` (9 tests):
  - themed 404 for unknown URLs (incl. a missing upload) and for controller 404s;
  - the Recent Posts list equals the 5 newest posts;
  - the XSRF cookie is set on a fallback 404;
  - search → 404 while `/` stays 200;
  - property archive → 301 (3 forms);
  - **all 409 tags → 410** (plus paged/feed), unknown tag → 404;
  - every slider/testimonial single URL → 404.
- With `RedirectsTest` (10), `SitemapTest` (3) and `MetaTagsTest` (3): **51 tests, 1,664 assertions, all pass** (`php artisan test`, PHP 8.4).

### Suggested SEO improvements (not implemented; for a later step, owner to choose)
1. **Meta descriptions** from the preserved AIOSEO data (`seo.aioseo`, 156 objects; AIOSEO is inactive on live, so these are not printed today). Read them through the `seo` overrides.
2. **Open Graph / Twitter tags** (title, description, featured image) from the same data, for link previews on WhatsApp and Facebook.
3. **`noindex` the thank-you page** and drop it from the sitemap (a conversion page; indexed copies can also trigger false Ads conversions).
4. **Self-referencing canonicals on category archives** (and `/page/N/` canonicals pointing to themselves instead of page 1 on `/blogs/` and `/property/`, which Google recommends).
5. **Thin, near-duplicate property pages**: 43 property items with empty content and very similar titles. Consolidate, or add unique text.
6. **Structured data**: replace the six separate `SiteNavigationElement` scripts with one `Organization`/`RealEstateAgent` block plus `BreadcrumbList`; `Article` for blog posts.
7. **Home title** is only "Lahore Sky": add a short descriptor.
8. **Head clean-up** (after parity sign-off): the duplicate `<meta name="viewport">` and duplicate favicon `<link rel="icon">` tags.
9. **Tag links in posts**: every post still links its tags (`/tag/…/`, as on live), and those URLs now answer 410. Remove the links in the final polish step (it changes the post markup).
10. **Staging**: serve `Disallow: /` from robots.txt when `APP_ENV` is not production, so a test copy is never indexed.

## Step 7: Filament admin panel (in progress)

### 7.1 Install ✅
- **Filament v5.12.6** (latest stable on Packagist, released 2026-12-12; requires PHP ^8.2 and `illuminate/* ^11.28|^12|^13`), Livewire 4.4.13. Plus `pragmarx/google2fa-qrcode` 4.0 for the app 2FA QR code. Panel `admin` in `app/Providers/Filament/AdminPanelProvider.php`; assets in `public/{css,js,fonts}/filament/` (git-ignored, rebuilt by `php artisan filament:assets` on `composer install`).

### Security ✅
- **Address:** not `/admin`. `ADMIN_PATH` in `.env` (8–40 chars, `a-z0-9-`, not a site slug or a reserved word). Without it, a path derived from `APP_KEY` (`cms-` + 10 hex chars). `php artisan admin:create` prints it. `/admin/`, `/wp-admin/` answer the themed 404. The site middlewares (`LegacyRedirects`, `AddTrailingSlash`) skip the admin, `/livewire*` and `/filament/*` paths.
- **Role:** `users.role` (default `none`, not mass-assignable); `User::canAccessPanel()` is true only for `admin`. A non-admin with a correct password gets the normal "credentials do not match" error (Filament checks this before 2FA), and a logged-in non-admin gets 403.
- **2FA required:** app authentication (Google Authenticator etc.) with recovery codes; `isRequired: true`, so an admin without 2FA is sent to the set-up page before anything else. Secret and recovery codes are stored encrypted (`APP_KEY`).
- **Rate limiting:** 5 login attempts per minute per IP (Filament), separate limit on the 2FA code.
- **No default credentials:** no seeder user. The factory password is random. The first admin comes from `php artisan admin:create` (interactive only: name, email, password asked twice and hidden; min. 12 chars with upper/lower case, digits and symbols).
- **Owner action:** add `ADMIN_PATH` to `.env` (optional but recommended), then run `php artisan admin:create`, open the printed address, log in, and scan the QR code. Store the recovery codes offline.

### Cache refresh on save ✅
- `App\Support\Site\SiteCache`: cross-request cache (options, categories) under a version key. `App\Observers\ContentObserver` bumps the version on every save/delete of any content model, so the next request rebuilds. Only plain arrays are cached (Laravel 13 refuses to unserialize objects by default; this was a real 500 on `/blogs/` with the database cache store, now fixed and covered by `SiteCacheTest`).
- `App\Support\Site\TermCounts::refresh()` recomputes category/tag counts the WordPress way after a post/property save or delete. The result equals the imported counts (checked, 0 changes).

### Block content editing (shared by posts and properties) ✅
- WordPress post content is block markup. `App\Support\Wp\Blocks` splits it losslessly into top-level blocks (WordPress's own delimiter regex; 54/54 posts re-join byte-identical). `App\Support\Wp\BlockEditor` maps each block to a form item:
  - Paragraph, Heading (H1–H6), List: rich text with bold/italic/strike/link;
  - Image: media picker, size, alt;
  - Block HTML: anything else (galleries, buttons, embeds, tables…), edited as markup.
- **An untouched block is saved as its original bytes.** Only an edited block is re-serialized, in the same markup WordPress's editor writes (`<!-- wp:paragraph -->`, `class="wp-block-heading"`, `wp-image-ID`, size URL…). The comparison accounts for the rich editor's own HTML normalization (Filament casts the state twice before saving).
- **Verified:** an untouched save through the real admin form of **all 54 posts and 44 properties** leaves every stored column and category byte-identical (one-off check; the permanent tests cover one post and one property).
- Edited lists are written in today's WordPress form (`class="wp-block-list"`); the renderer already adds that class, so the page output is the same.
- Admins may enter raw block HTML (like WordPress's `unfiltered_html` for administrators). Only admins with 2FA can reach the form.

### 7.2a Posts resource ✅
- List: title, categories, status, date; search; filters by status and category; newest first.
- Form: title (slug suggested from it on create), slug, block content, excerpt, status (Published/Draft), publish date (seconds kept, so imported dates never shift), comments open/closed, featured image (media picker), categories, tags (existing tags; tag archives are 410).
- Save follows WordPress:
  - an empty publish date is set to now when publishing;
  - `modified_at` changes only when a field really changed (sitemap `lastmod`);
  - a changed slug of a published post is kept in `old_slugs`, so the old URL 301s;
  - a new post gets a new WordPress ID, the highest ID over posts, pages, properties, media, sliders, testimonials and menu items + 1, so `?p=ID` shortlinks and printed IDs never clash;
  - term counts and the cache are refreshed.
- Slug rules: lowercase/digits/hyphens, unique, and not a page slug or a site path (`about-us`, `category`, `blogs`, the admin path…), because posts share the `/{slug}/` space with pages. An imported slug that already collides (post 206 `our-location`) can still be saved unchanged.
- Delete also removes the post's category/tag links and comments (as `wp_delete_post`).
- **HTML sweep: 0 differences** (167 URLs).

### 7.2b Properties resource ✅
- List: title, type, bedroom, floors, price, status, date; filters by status, type, bedroom, project.
- Form: the WordPress "Apartment Details" meta box with the same options and stored values:
  - Type: Commercial/Residential;
  - Bedroom: Studio, 1 bed, 2 bed, 3 bed, Penthouses;
  - Floors: Any = `0`, 1–15;
  - Project: `lahoresky`/`bahriasky`;
  - text fields: price, unit size, address, logo image URL, ads image URL.
  
  Also: title, slug (`/property-item/{slug}/`), status, date, comments, featured image, categories, excerpt, content (collapsed; all 44 properties have empty content).
- Meta saved as WordPress did (`sanitize_text_field`): trimmed strings, `''` when empty. Fields that were never saved (`project` null on imported items) stay null while left empty, so an untouched save changes nothing. The `/property/` filters keep comparing the exact strings.
- **HTML sweep: 0 differences** (167 URLs).

### 7.2c Group A: sliders, testimonials, categories ✅
- **Sliders** (Content → Sliders): title (list only), page (Home / Lahore Sky live), status, publish date (each page shows its 10 newest published slides), desktop image + link, mobile image + link (no mobile image = no mobile slide).
  - The theme saves the desktop link but never prints it (desktop slides are not clickable on live). The field is kept and labelled so.
  - Links must be `https://…`/`http://…` or a site path `/…` (WordPress `esc_url` dropped `javascript:` and similar). Empty links are stored as `''`.
- **Testimonials:** text (plain text, printed exactly as typed, like WordPress `get_the_content()`), client name, designation (shown as " - Designation"), status, publish date (10 newest shown on home and about-us). New ones get the WordPress-style title "Testimonial - {ID}".
- **Categories:** name, slug (unique, lowercase/digits/hyphens), parent (not itself or a descendant), description. The count is not edited (recomputed after every save).
  - Delete works like `wp_delete_term()`: children move up to the deleted category's parent; posts/properties left without a category get the default category (term 1, "Uncategorized"), which can't be deleted.
  - A category linked in a menu can't be deleted (remove the menu item first).
  - A changed category slug is not redirected, as in WordPress (the helper text says so).
- New items get WordPress IDs (`WpIds`: post ID space for sliders/testimonials, term ID space for categories). See the ID-clash risk in "Resume here".
- **Two bugs found and fixed in shared code** (no output change; sweep 0 differences). Both only matter when one PHP process serves several requests (tests, long-running workers such as Octane), not under PHP-FPM:
  1. The menu's "current" URL was kept with `view()->share()`, which survives into the next request. It now lives on the request (`request()->attributes`).
  2. The router keeps each controller instance (with its injected `SiteContent`/`SiteQueries` and their memos) on the route. It is now dropped after every request (`Route::flushController()` on `RequestHandled`).
- **Tests:** `AdminGroupATest` (7):
  - saving every untouched slider (28), testimonial (2) and category (53) leaves all rows, category links and 6 rendered pages byte-identical;
  - a new slide appears first in both carousels;
  - a slide link edit shows, a draft hides the slide, and `javascript:` links are refused;
  - a testimonial edit shows on home and about-us, and a new one is created;
  - a category rename shows, a child category gets the next term ID, count and archive work, and the parent can't become its own child;
  - category slugs are validated;
  - category delete re-parents children and falls back to the default category, which can't be deleted.
- **End of group:** full suite **76 tests, 2,079 assertions, all pass**. Sweep **167 URLs, 0 differences**.
- Local note (2026-12-18): MariaDB was down after a restart. The owner restored the XAMPP data folder from backup. `CHECK TABLE` was OK on all 32 tables, and the row counts equal the import. Nothing was rebuilt.

### 7.2d Group B: menus, media library ✅
- **Menus** (Site → Menus): the 4 theme menus (header left, header right, mobile, footer quick links). They can't be created or deleted, because the layout finds them by slug. The name is editable (admin only).
  - **Items** (on the menu's page):
    - link to a page, blog post, property, category or custom URL (`#`, `/path`, `https://`, `tel:`, `mailto:`; `javascript:` is refused);
    - navigation label (empty = the object's title);
    - parent item (nesting; an item can't go under itself or its children);
    - new tab, and (advanced) title attribute, CSS classes, XFN.
  - Drag to reorder: one menu-wide order, like WordPress's `menu_order`.
  - Stored the WordPress way:
    - `type`/`object`/`object_wp_id` (a custom link points at itself);
    - classes as a list (`[""]` when empty), and the stored list is kept when the text is unchanged;
    - target `''` or `_blank`;
    - new items get a WordPress ID and go to the end.
  - Deleting an item moves its children up to its parent (as WordPress does). The markup still comes from `MenuRenderer` (unchanged ids and classes).
  - Fixed: a category link now uses the full path (`/category/parent/child/`, like `get_term_link()`). No existing item links a category, so the output is unchanged.
- **Media library** (Site → Media): list with thumbnail, search (title, file, alt), filter images/other; edit alt text and title; shows the address, type/size and where the file is used.
  - **Upload** (one image): JPEG, PNG, WebP or GIF up to 5 MB, max. 8000 px per side and 30 MP (`config/site.php` → `uploads`).
    - The type is checked by content (`getimagesize` and `finfo` must agree), not by name or browser. SVG is refused.
    - Every image is **re-encoded with GD**, which removes EXIF/GPS and anything appended to the file (tested with PHP code appended to a PNG).
    - Saved as `/wp-content/uploads/YYYY/MM/{name}-{6 random chars}.{real type}`.
    - The WordPress sizes are generated in WordPress's metadata order and naming (`name-300x180.jpg`): medium, large, thumbnail (150×150 crop), medium_large, 1536, 2048. Only sizes smaller than the original are made.
    - Animated GIFs keep only the first frame.
    - **Server note:** PHP `upload_max_filesize`/`post_max_size` must allow 5 MB (the local CLI default is 2 MB).
  - **Delete only when unused.** `MediaUsage` checks:
    - featured images, sliders, site logo/icon;
    - the file path (any size, plain or JSON-escaped) or `wp-image-ID` / `"id":ID` in post, page and property content, Elementor data, property image URLs, testimonials, menu links, options;
    - the Blade views and theme/Elementor CSS.

    A file in use is refused with a list of where it's used. Deleting removes the file and all its sizes (only inside the uploads folder). Today 749 of 924 files are in use.
- **Bug fixed in shared code** (same family as group A): the "query overridden" flag that decides the footer menu's current item was kept with `view()->share()`. It now lives on the request. No output change.
- **Tests:** `AdminGroupBTest` (8):
  - untouched saves of all 4 menus and 44 items, and of a sample of 30 media files, leave rows and 5 rendered pages byte-identical;
  - adding a page link and a nested custom link gives WordPress markup (`menu-item-has-children`, `target="_blank"`);
  - reordering moves an item to the top;
  - an item can't be nested under its own child, and deleting a parent moves its children up;
  - a category link gets the full path, and `javascript:` URLs are refused;
  - an upload creates the right sizes and file names;
  - SVG, a PHP file named `.jpg` and an oversized file are refused;
  - a PNG with code appended is re-encoded and named by its real type;
  - alt/title edits work;
  - a file in use can't be deleted, and an unused one is removed with its sizes.
- **End of group:** full suite **84 tests, 2,458 assertions, all pass**. Sweep **167 URLs, 0 differences**.

### 7.2e Group C: comments, leads, site settings ✅
- **Comments** (Content → Comments; the menu badge counts pending ones):
  - list with name/email, text, post, status, date; filters by status and type (blog post / property); a View action shows the full comment, website, IP and the comment it answers;
  - actions: Approve, Unapprove (back to pending), Spam, Delete (permanent; its replies move up one level, like `wp_delete_comment`); bulk Approve / Spam / Delete. The visitor's text is never edited.
  - Visitors' comments are always stored as **pending** (unchanged `CommentController`). **Only approved comments are shown**; pending, spam and deleted ones never are.
  - **Display** (`App\Support\Site\CommentList`): GeneratePress `comments.php` + `generate_comment()` + the child theme's `comment_text` wrapper:
    - "N thought(s) on &ldquo;Title&rdquo;";
    - threaded, max depth 5 (deeper replies are listed at level 5, like `Walker_Comment`), oldest first, no paging;
    - classes `comment even|odd alt thread-even|thread-odd depth-N parent`;
    - date and time in site time (`gmt_offset`, "F j, Y at g:i a");
    - avatars (50 and 100 px): a local placeholder image `public/images/comment-avatar.svg` (owner decision: no Gravatar, nothing sent to other sites).
  - Visitor text is fully escaped (WordPress allowed a few inline tags; here they show as text), curly quotes like `wptexturize`, paragraphs on blank lines, `<br />` on single line breaks. Author websites are linked only if `http(s)://` (`rel="ugc external nofollow"`).
  - Reply links work without JavaScript (`?replytocom=ID#respond`): the form then says "Leave a Reply to NAME", shows "Cancel reply" and sends `comment_parent`. Only an approved comment on the same post can be answered. (`comment-reply.js` is not in the backup, so the form is not moved under the comment.)
  - When comments are closed but approved ones exist: the list plus "Comments are closed.", no form.
  - **A post with no approved comment renders exactly as before** (sweep 0 differences).
- **Leads** (Leads → Leads): **read only** (no create, edit or delete). Columns: date, form, name, email, phone, project, webhook status. Filters: form, webhook status, submitted from/until. A View action shows every field (message, UTM, webhook and email times).
  - **Export CSV** (header button) exports the filtered and sorted list. Contact and form fields only: no IP address, browser or reCAPTCHA data. UTF-8 with BOM (Excel). Cells starting with `= + - @` get a leading apostrophe (formula injection).
- **Site settings** (Site → Site settings): whitelist only. Site name, the 5 social links (must be `https://`) and the live video ID (11 characters). Everything else in `options` (date formats, front page, sizes, permalinks) is not editable, and secrets are never in `options` (they stay in `.env`). A value is written only when it changed, so an untouched save changes nothing. Saving refreshes the site cache.
- **Test note:** a test that loads a full admin page leaves Livewire's static "component rendered" flag set, which would inject Livewire scripts into the next test's public pages. `AdminGroupCTest` resets it in `tearDown`. PHP-FPM is not affected (fresh process state per request).
- **Tests:** `AdminGroupCTest` (8):
  - a posted comment is pending and invisible (page byte-identical), spam stays invisible, approve shows it with the theme markup, unapprove and delete bring back the byte-identical page;
  - name, text and a `javascript:` website are escaped or dropped;
  - replies: the no-JS reply form, pending comments can't be answered, threaded markup;
  - replies below depth 5 are listed at level 5;
  - closed comments: the list stays, no form or reply links;
  - leads: read only, filters, CSV download, formula escaping, no IP in the CSV;
  - settings: an untouched save leaves all options and 4 pages byte-identical, non-whitelisted keys are ignored, bad links/IDs are refused, and a changed link shows in the footer;
  - the 3 admin pages load.
- **End of group:** full suite **92 tests, 2,571 assertions, all pass**. Sweep **167 URLs, 0 differences**.

### Tests (Step 7 so far)
- `AdminAccessTest` (8):
  - the panel is not at `/admin` or `/wp-admin`;
  - guests are redirected to the login page;
  - non-admins get 403 and cannot log in;
  - an admin without 2FA is sent to the 2FA set-up;
  - an admin with 2FA gets in, and login asks for the code;
  - the 6th login attempt in a minute is refused.
- `AdminContentTest` (8):
  - an untouched post save and an untouched property save are byte-identical (database and rendered page);
  - an edited paragraph is written as WordPress block markup and shows on the page (cache refreshed);
  - a slug change 301s the old URL;
  - a post slug can't take a page address;
  - a new post gets the next WordPress ID and updates the category count and archive;
  - property meta is saved as WordPress strings and the `/property/` filter finds it;
  - a new property can be created.
- `SiteCacheTest` (2). Full suite: **69 tests, 1,819 assertions, all pass**. No email or password literals: users come from the factory with random passwords.

### Sweep tooling
- `tools/snapshot/sweep.py baseline|compare <base>`: fetches every saved live URL + every sitemap URL + sitemap/robots (167) and compares byte for byte with a baseline from the approved commit, served from a separate `git worktree` with its own `vendor/`. The server address is normalized in every form (plain, JSON-escaped, URL-encoded in share links).
- Found while building the baseline: some source files in the working folder had Windows (CRLF) line endings, which the repository (`.gitattributes eol=lf`) stores as LF. A clean checkout therefore rendered a few whitespace bytes differently. The working files were converted to LF (no content change; live serves LF too).

### 7.3 Pages: what is editable today (analysis, no view changed)
- Every page's **title** is in the `pages` table, but most page *text* is in the Blade views. Only `why-choose-us` (block content) and `our-project` (Elementor data) have their body in the database. The other 16 published pages have empty content (as in WordPress, where the text was in theme templates or Elementor).
- Text hard-coded in views (approximate words / headings / images):

| Page | Words | Headings | Images | Already from the database |
|---|---|---|---|---|
| Home | ~390 | 26 | 35 | sliders, testimonials, latest posts |
| about-us | 341 | 5 | 3 | testimonials |
| contact-us | 62 | 3 | 8 | – |
| blogs | 14 | 4 | 0 | the post lists |
| lahore-sky-project | 1,617 | 23 | 68 | – |
| dfo-mall | 767 | 19 | 16 | – |
| food-court | 686 | 15 | 8 | – |
| it-park | 875 | 19 | 18 | – |
| studio-and-1-bedroom-apartments | 821 | 21 | 18 | – |
| residential-appartments | 578 | 17 | 14 | – |
| hotel-appartments | 888 | 21 | 15 | – |
| thank-you | 59 | 2 | 13 | – |
| lahore-sky-live | 518 | 4 | 0 | construction sliders, live video option |
| privacy-policy | 663 | 1 | 0 | heading |
| our-location | 17 | 2 | 0 | (map iframe) |
| property | ~650 (incl. filter labels) | 7 | 7 | the property list |
| why-choose-us | – | – | – | **all** (block content: editable with the block editor) |
| our-project | – | – | – | **all** (Elementor JSON: read-only in the admin) |

- **Proposal (waiting for owner approval; no view changed yet): editable page sections.**
  - A `page_sections` table: page, key, type (text / inline rich text / image / link / video URL), value.
  - Each hard-coded text, image, link or video in a page view becomes one keyed section. The view prints the stored value in exactly the same place and markup, so only the words, image or link change, never the HTML structure or CSS classes.
  - Seeded from the current views, so the first render is byte-identical (proved with the sweep: 0 differences per page).
  - The admin gets a "Pages" resource with one form per page, grouped by the page's own blocks (hero, each content block…). Repeated blocks (feature cards, floor lists) have a fixed number of items at first.
  - Order of work: the long content pages first, then home/about, then the small pages.
  - Options: leave thank-you, contact-us, our-location and the blogs/property headers hard-coded. our-project stays read-only (Elementor JSON).

### 7.3c Editable page sections, Batch 1 ✅
- **Table `page_sections`**: page slug, key (`b03.text4`: block 3, 4th text), type, block label, field label, sort, value. Unique per page and key.
- **First fill** from the views by `tools/sections/convert.py` (one run per view): it writes `database/data/page-sections/{slug}.json` and replaces each value in the view with `{!! $sec->text|attr|rich|url('key') !!}` in the same place. The migration `seed_page_sections_batch1` inserts missing rows only (never overwrites an edit). `php artisan migrate` on the server fills them.
  - Converted: element texts, short inline-formatted texts (`rich`), image `src`/`<source srcset>`, image `alt`, links, the YouTube embed.
  - Left in the view: SVG/script/style, anything with Blade code (phone/email/config links), `#`/`tel:`/`mailto:` links, CSS background images, icons (`<i class="fas …">` stay fixed next to the edited words).
  - Counts: lahore-sky-project 253, hotel-appartments 118, it-park 104.
- **Output (`App\Support\Site\PageSections`)**: values are stored as they were in the HTML (entities kept), and always escaped for their place: text (`& < >`, existing entities kept), alt text (also `"`), addresses with `e()` (`{site}` = this site's address). Rich text is printed only if it passes the allow-list (strong, b, em, i, u, br, span, a, sup, sub, small; class/style/href/target/rel/title; no events, no `url()`/`javascript:`), otherwise escaped.
- **Admin: Content → Pages** lists pages with sections; "Edit sections" shows one form per page, grouped by the page's blocks (first block open). Field types: text/textarea, rich textarea, image address (with preview), link, YouTube embed. Refused:
  - script/HTML in plain text is escaped; disallowed tags/attributes in rich text;
  - email addresses, phone numbers, tracking IDs, `tel:`/`mailto:`, `javascript:`, `//host` links;
  - images that are not an existing JPEG/PNG/WebP/GIF in the media library (`/wp-content/uploads/…`) or the theme folder (SVG only from the theme). New images are uploaded in Site → Media (checked and re-encoded there).
  - Only changed fields are written; an untouched field keeps its stored value byte for byte.
- `legacy:import` does not touch `page_sections`.
- **Test note:** `phpunit.xml` sets `memory_limit=512M`. The full suite keeps many Livewire test components in one process; one edit request of the largest page peaks at about 77 MB.
- **Tests:** `PageSectionsBatch1Test` (5): every key in the 3 views is seeded with the matching type and the seeds are safe (rich allow-list, no contact data, safe addresses); an untouched save of each page leaves rows and HTML byte-identical; edits show and are escaped (text, alt, video); 16 unsafe values are refused while safe rich text, a local link and a media image are accepted; re-seeding never overwrites, and the admin list/edit pages load. `AdminGroupCTest` also checks the local avatar (no Gravatar).
- **End of batch:** full suite **97 tests, 3,685 assertions, all pass**. Sweep **167 URLs, 0 differences**.

### 7.3d Editable page sections, Batch 2 ✅
- Converted with `tools/sections/convert.py`: dfo-mall 93 sections, food-court 62, studio-and-1-bedroom-apartments 92 (view `sky-terraces`), residential-appartments 82. Migration `seed_page_sections_batch2`.
- **Bug found and fixed:** since Batch 1 every page view creates a `PageSections` object, and the dev server had cached an empty section list for the batch 2 pages. The seed migration inserts rows directly (no model events), so the cache was not refreshed and the pages printed empty sections until the cache expired. Now `PageSectionSeeds::insertMissing()` flushes the site cache when it inserts rows, and `PageSections` reads the database only when a section is printed. Regression test added.
- **Tests:** shared `PageSectionsTestCase` (5 checks per batch: seeds match the view and are safe; an untouched save is byte-identical; a text edit shows escaped while unsafe rich text and outside images are refused; a page rendered before its first fill shows the sections after it; re-seeding keeps edits and the edit pages load). `PageSectionsBatch2Test` uses it.
- **End of batch:** full suite **102 tests, 4,491 assertions, all pass**. Sweep **167 URLs, 0 differences**.

### 7.3e Editable page sections, Batch 3 ✅
- Converted: home (page `home-page`, served at `/` by `HomeController`) 120 sections, about-us 15, privacy-policy 21, lahore-sky-live 41. Migration `seed_page_sections_batch3`.
- Stay outside the sections (already from the database or config): home sliders, testimonials and latest posts; the about-us testimonials; the construction sliders and live video option; the privacy email (`.env`).
- Converter improvement: an icon nested inside bold text (lahore-sky-live, `<strong><i class="fa …"></i> Title:</strong>`) stays fixed markup; only the words are edited. (No effect on batches 1–2: their seeds and views are unchanged.)
- Admin: "View page" on the home page opens `/`.
- **Tests:** `PageSectionsBatch3Test` (the 5 shared checks + no contact data in any section, database/config parts stay in the views, icons stay in the view; the home "View page" link).
- **End of batch:** full suite **109 tests, 4,988 assertions, all pass**. Sweep **167 URLs, 0 differences**.

### 7.4a Polish 1: clear admin labels ✅
- `tools/sections/relabel.py` names every section from where it sits in the converted view: blocks are numbered in page order and named by their heading ("3. Benefits of IT-Park"), or by role ("1. Banner", "Gallery"); fields read "Hero heading", "Subheading 2", "List 2: point 3", "Item 2 title" / "Item 2 text" (repeated cards), "Button 1 text", "Link 1 address", "Image 3 (mobile) – alt text", "YouTube video (embed address)", "Symbol "+" (decoration)".
- Only `label` and `group_label` change (seed files + migration `relabel_page_sections` via `PageSectionSeeds::syncLabels()`). Checked: all 1,001 rows keep key, type, value and order; sweep 0 differences.
- Tests: the shared page section checks now also compare the labels with the seed files and refuse generic names (`PageSectionsBatch1SharedTest` runs them for batch 1).
- **End of group:** full suite **117 tests, 9,050 assertions, all pass**. Sweep **167 URLs, 0 differences**.

### 7.4b Polish 2: go-live data risks ✅
- **(a) ID range:** `WpIds` gives admin-created items IDs from **100000** (post and term spaces). Today's highest WordPress ID is far below; live WordPress cannot reach it before cut-over.
- **(b) `php artisan legacy:import --only-new`:** inserts only rows whose `wp_id` / option key / SEO path is missing; never updates or deletes. Links only for the posts/properties it adds; existing categories keep their parent; a slug already used here is skipped with a warning. Users, page sections, comments and leads are never touched (as before).
- **(c) `tools/data/clean_dump.py`:** streams the full dump, keeps the 7 tables, filters `wp_options` with the allow-list of the 132 kept names, blanks email addresses in kept values, writes the fixed header/footer. **Rebuilds today's `clean.sql` byte for byte** (SHA-256 identical). Found while rebuilding: the other 6 tables were copied unchanged; 2 kept options had an email value blanked.
- Risks 1–3 in "Resume here" are now covered; `docs/DATA_MIGRATION.md` section 6 updated.
- **Tests:** `GoLiveDataTest` (2): IDs start at 100000 in both spaces; `--only-new` against a small fake WordPress (MariaDB TEMPORARY tables on the test connection) adds the new post with its category link and SEO row, skips a slug clash, re-adds a missing whitelisted option, and leaves every existing post, admin edit, link, option, page, media, menu, slider, page section and user exactly as it was.
- **End of group:** full suite **119 tests, 9,078 assertions, all pass**. Sweep **167 URLs, 0 differences**.

### 7.4c Polish 3: live-site bugs fixed (intended HTML changes) ✅
What changed compared with the live site (and the approved baseline):
1. **lahore-sky-project, desktop banner:** the `<img>` pointed at the brochure PDF (`Lahore-Sky-Brochure-26-1.pdf`), a broken image on live. It now shows `2048x-1675.webp`, the same banner as the mobile version (alt "nawaproject" unchanged). Seed file updated; migration `fix_lahore_sky_project_banner_image` changes the stored value only if it is still the PDF (an admin edit wins). The admin image field no longer accepts a PDF anyway.
2. **Neighbourhood map background:** `style.css` asked for `assets/images/mapbg.jpg`, which never existed (404 on live). It now uses the existing `mapbg.webp`. Every other `url()` in the stylesheet points at an existing file (tested).
3. **Tag links:** blog posts linked each tag to `/tag/{slug}/`, which answers 410 since Step 6. Tags are now plain labels `<span class="tagslink">Name</span>` with the same look (`.blogtags .tagslink` added to the `.blogtags a` rule). The tag text is unchanged.
- **Sweep:** 54 URLs changed (lahore-sky-project + 53 posts with tags); every changed line was checked to be one of these fixes. The sweep baseline was then re-saved from this state (`comparison/sweep/`, git-ignored); the previous baseline from commit e895e80 is kept in `comparison/sweep-e895e80/`. After re-saving: 0 differences.
- **Tests:** `LiveSiteFixesTest` (4): no page uses a PDF as an image and the banner shows twice; the fix never overwrites an admin edit; every stylesheet image exists; tags show as text with no link to the 410 pages (which still answer 410).
- **End of group:** full suite **123 tests, 9,113 assertions, all pass**. Sweep **54 intended differences, then 0 against the new baseline**.

### 7.4d Polish 4: `docs/DEPLOY.md` ✅
- Under 120 lines, no secrets (`.env` key names only): server requirements (PHP 8.4 + extensions, php.ini limits, MariaDB), first install, `.env` keys by group, queue worker (supervisor example; the lead mails/webhooks are queued), scheduler (cron; no tasks yet), storage/uploads permissions (no PHP execution in uploads), uploads sync, caching commands, first admin (`admin:create`, 2FA), the data go-live plan, a pre-launch checklist and a rollback plan. README links it.
- **End of group:** full suite **123 tests, 9,113 assertions, all pass**. Sweep **167 URLs, 0 differences** (new baseline from 7.4c).

### 7.5 Pre-launch audit fixes (owner, 2026-12-19; one commit per group)
- **Audit (read-only):** npm 0 vulnerabilities; composer 34 advisories (all patch releases); Apache redirect loop found (Laravel's stock strip-slash rule in `public/.htaccess` vs the app's `AddTrailingSlash`).
- **Group 1 ✅:** strip-slash rule removed from `public/.htaccess` (comment explains why). `composer update`: minor/patch only (Laravel 13.48.0, Symfony 8.2.2, guzzle 8.8.1, nette/php-generator 4.2.5, phpunit 12.5.50); `composer audit` now clean. Test `GoLiveHardeningTest`. Full suite 124 tests, 9,120 assertions, pass; sweep 167 URLs, 0 differences.
- **Group 2 ✅:** `public/wp-content/uploads/.htaccess` (new, committed) and the two Elementor `.htaccess` files rewritten in Apache 2.4 syntax (`Options -Indexes -ExecCGI`, scripts `Require all denied`; the old `index.php` allowance dropped), `.gitignore` exceptions so they deploy; `public/.htaccess` gets `Options -Indexes` outside any IfModule. Nginx snippet `docs/server/nginx-uploads.conf`. `SecurityHeaders` middleware, outermost so redirects get it too (nosniff, SAMEORIGIN, strict-origin-when-cross-origin, HSTS only on HTTPS; no CSP). Session cookie Secure by default when `APP_ENV=production` (`SESSION_SECURE_COOKIE` overrides), HttpOnly, SameSite=Lax. `TRUSTED_PROXIES` (config `site.trusted_proxies`, empty = none) via `App\Support\TrustedProxies`. DEPLOY.md section 5a + rsync excludes. Tests in `GoLiveHardeningTest`. Full suite 128 tests, 9,174 assertions, pass; sweep 167 URLs, 0 differences.
- **Group 3 ✅:** `.env.production.example` (committed via a `.gitignore` exception): every key of `.env.example`, safe production defaults (`APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`), secrets/contact/tracking values empty; DEPLOY.md starts from it. Comment form: `App\Support\Site\CommentGuard`: an off-screen honeypot field (`ls_website`, a `<span>` after `comment_parent`, no visual change; filled = answered like success, nothing stored) and a minimum time of 3 s, measured from the time the page showed the form (kept in the session, so the HTML stays the same on every request); no page shown in the session = 419 "session expired", too fast = 429. Tests in `GoLiveHardeningTest`; the two comment helpers in older tests now mark the form as shown. **Sweep:** 95 single-post pages changed, each only by the one honeypot `<span>` (checked file by file); re-baselined (previous baseline kept in `comparison/sweep-47e5962/`). Full suite 130 tests, 9,228 assertions, pass; sweep 167 URLs, 0 differences against the new baseline.

### 7.6 `php artisan launch:check` ✅
- 18 PASS/FAIL checks, exit code 1 on any FAIL, no values printed (only check names, the queue driver / log level names and missing key names): `.env` parses (an unparseable `.env` is one FAIL line naming only line number and key; `App\Support\Env\LoadEnvironmentVariables` lets only `launch:check` start without it, every other command and request still stops), APP_ENV, APP_DEBUG, https APP_URL, LOG_LEVEL warning or stricter, Secure session cookie, ADMIN_PATH set and valid, APP_KEY, DB connection, legacy DB not the site's connection, queue not null/sync, mail filled, LEADS_NOTIFY_TO, reCAPTCHA keys, storage writable (probe file), no PHP in uploads, `public/.htaccess`, an admin with 2FA. Test `LaunchCheckTest` (fake values must never appear in the output; a real `artisan` process with a broken env file). DEPLOY.md checklist item.

### 7.7 `php artisan admin:password` ✅
- Resets a forgotten admin password: asks the admin email (role admin only, case-insensitive), then the new password twice with hidden input, same rule as `admin:create` (12+ chars, mixed case, number, symbol). Interactive only; nothing on the command line, the password is never printed. Three bad attempts = no change. On success: new remember token and that admin's database sessions deleted; 2FA unchanged. Test `ResetAdminPasswordTest`; DEPLOY.md section 8.
- launch:check: an empty `ADMIN_PATH` is its own FAIL ("not set; the APP_KEY-derived path is not accepted in production"); set-but-invalid/reserved says so. The derived path stays for local use only. Test added to `LaunchCheckTest` (these launch:check/DEPLOY changes landed in 7fddf4c).
- Full suite 139 tests, 9,372 assertions, pass; sweep 167 URLs, 0 differences.

### 7.8 Admin path `lahoresky-admin`, login limit per IP+email ✅
- `admin_path()`: `ADMIN_PATH` when valid (5-40 of `a-z0-9-`, not a site/reserved path; `admin` is now allowed), otherwise `lahoresky-admin` (`config('site.admin.default_path')`); the APP_KEY-derived `cms-…` path is gone. `.env`, `.env.example` and `.env.production.example` set `ADMIN_PATH=lahoresky-admin`. launch:check still FAILs on an empty `ADMIN_PATH` and accepts `admin`.
- Login: `App\Filament\Pages\Auth\Login` adds 5 password attempts per minute per IP+email (case-insensitive email, cleared on success) on top of Filament's 5/min per IP; the 2FA code step is not counted. Tests in `AdminAccessTest`, `LaunchCheckTest`.

### 7.9 Two-factor by emailed code (replaces the authenticator app) ✅
- `App\Auth\EmailCodeAuthentication` extends Filament 5's `EmailAuthentication`: 6 digits, 10 minutes, single use, stored as a hash in the cache (Filament); one email per minute per admin (login email included); 5 wrong codes = 15-minute lockout that also voids the pending codes; the code email (`App\Notifications\AdminLoginCode`) is sent at once, not queued, so the code never sits in the jobs table. A mail failure is logged without code or address and the login page still shows the code step.
- Every admin has it (`User::hasEmailAuthentication()` = admin role + valid email): no setup, no column; the existing admin logs in with password + emailed code. The `app_authentication_*` columns stay (unused, hidden) so nothing is lost; drop them later if wanted. Profile shows a note instead of 2FA actions.
- Recovery when mail fails: `php artisan admin:login-code` (interactive, needs server shell) prints a one-time code for the same field; 10 minutes, single use, hashed, lifts a lockout. Refuses when `CACHE_STORE` is array/null.
- launch:check: "An admin user with two-factor by email exists" (admin with a valid email, and a shared cache store). Tests `EmailTwoFactorTest` (15); app-2FA setup lines removed from older tests.

### 7.10 SMTP (Gmail) ✅
- `.env`: `MAIL_USERNAME` and `MAIL_FROM_ADDRESS` set to the owner's Gmail address (nothing else touched). `.env.production.example`: `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_SCHEME=null`, the same address as username/from, `MAIL_PASSWORD` empty (template test updated). DEPLOY.md: app password note. **Owner action:** add `MAIL_PASSWORD` (Gmail app password).
- Local: with `MAIL_MAILER=log` the 2FA email (subject "Here's your sign-in code") is written to `storage/logs/laravel.log` (checked).

### 7.11 Rich text and output sanitizing ✅
- Editor: Posts and Properties content was already rich (block builder; paragraph/heading/list blocks use Filament's RichEditor). No change. Excerpt stays a plain textarea (short WordPress excerpt). The "Block HTML" block stays a raw textarea (galleries, buttons, embeds) but its output is now filtered.
- `App\Support\Html\SafeHtml::clean()` on output: rendered content (`Content::render`, so posts, properties and default-template pages), listing titles and excerpts (`SiteContent::postCards`, property cards), 404 recent posts. PHP 8.4 HTML5 parser (`Dom\HTMLDocument`); when nothing is dangerous the input is returned byte for byte. Removes script/style/noscript/form/object/embed/base/meta/link/template, iframes except https YouTube/Vimeo/Google Maps, on* attributes, srcdoc/formaction, javascript:/vbscript:/data: URLs (data:image/ allowed on images), dangerous inline CSS; re-parses until stable (mutation XSS), else plain text.
- Chosen as the safest option: filter on output (covers imported and future content, including raw HTML blocks); existing content has no script/style/iframe/form, so all 117 records render identically (test). Not covered (not Posts/Properties): testimonials and page-section texts, which are still printed raw from admin input.
- Tests `SafeHtmlTest` (34 attack payloads, byte-identical safe HTML, every imported record unchanged, end-to-end admin → site). Sweep 167 URLs, 0 differences.

### 7.12 Lead webhook switch ✅
- Cause of missing lead mails locally: `LEADS_NOTIFY_TO` empty and no queue worker (16 lead jobs waiting; none failed). The webhook URLs pointed at the real Make.com scenario, so a local worker would have pushed test leads to the CRM.
- `PushLeadToWebhook` now calls the webhook only when `LEADS_WEBHOOK_ENABLED=true` (`config('site.leads.webhook_enabled')`, parsed as boolean); otherwise the lead is marked "skipped" with no request. `.env.example` false, `.env.production.example` true. launch:check (19 checks): FAIL in production unless enabled and both URLs set (names only). DEPLOY.md section 3 note.
- Local data: the 16 pending jobs (8 notification, 8 webhook) deleted; the 8 local leads kept, webhook status set to "skipped". Tests in `LeadFormsTest`, `LaunchCheckTest`, `GoLiveHardeningTest`.

### 7.13 Lead email test, admin "Forgot password?" (2026-12-21, commit cc40bc0) ✅
- **`.env` (not in git):** `SITE_PRIVACY_EMAIL` added (the privacy page sentence now ends with the address, checked on the running site); `LEADS_NOTIFY_TO` set to a **test** address for now (owner will give two final addresses).
- **Two notify addresses:** already supported, no code change: `config/site.php` splits `LEADS_NOTIFY_TO` on commas and trims; one admin mail goes to all of them (all in To). Format: `LEADS_NOTIFY_TO=first@example.com,second@example.com`. Tests in `LeadFormsTest` read the env value the way the app does, for one and for two addresses.
- **Live lead test (local):** queue worker with PHP 8.4; one contact lead sent through the site's form: `SendLeadNotifications` DONE (admin mail + thank-you sent), `PushLeadToWebhook` DONE as "skipped" (`LEADS_WEBHOOK_ENABLED` not set), 0 failed jobs. Before that, the 2 queued jobs of an older local lead (#589) were deleted on the owner's choice and its webhook status set to "skipped".
- **"Forgot password?" on the admin login:** Filament's own `->passwordReset()`, with two small subclasses:
  - `App\Filament\Pages\Auth\RequestPasswordReset`: an address with no account gets the same "sent" answer as an admin's (stock Filament says "We can't find a user with that email address", checked). Non-admin users get the same answer and no email (Filament).
  - `App\Filament\Pages\Auth\ResetPassword`: same password rule as `admin:create` (12+, mixed case, number, symbol).
  - From Filament/Laravel: signed link, token stored hashed, 60 minutes (`auth.passwords.users.expire`), deleted on use (single use); 2 requests a minute per IP, one email a minute per account; reset page 2 tries a minute per IP and per email; the reset never logs in (back to login, the emailed sign-in code is still asked); remember token changes.
  - `AppServiceProvider`: on `PasswordReset`, that user's database sessions are deleted (like `admin:password`).
  - **The reset email is queued** (`Filament\Auth\Notifications\ResetPassword` is `ShouldQueue`): no worker = no email. DEPLOY.md sections 4 and 8 and a checklist item updated.
- **Admin account:** the existing admin's email was changed to the owner's test address (same account and role; still one user), and one real reset email was sent to it: job DONE, 0 failed.
- **Tests:** `AdminPasswordResetTest` (10). Full suite **177 tests, 10,258 assertions, all pass**.
- **Local PHP note:** `php` on PATH is XAMPP's 8.2; the project needs 8.4 (WinGet `PHP.PHP.8.4`). Local server: `php -S 127.0.0.1:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php` from `public/` (`artisan serve` with `PHP_CLI_SERVER_WORKERS` never listened on Windows).

## Repository (local git, no remote)
- `git init` (branch `main`); first commit "Steps 1-6 complete". No remote is configured.
- `.gitignore` excludes:
  - all `.env*` files except `.env.example`;
  - `reference/` and `comparison/` (live captures contain contact data and tracking IDs);
  - `vendor/`, `node_modules/`, `public/vendor/` (rebuilt by `npm run vendor:copy`);
  - storage logs, `public/wp-content/uploads/` (restore from the backup; only the two Elementor `uploads/elementor/css/post-*.css` files are committed, because one of them is not in the backup);
  - `*.sql`/archives/backups, Python caches;
  - `tools/convert/private_literals.py`.
- Staged files were scanned before the commit (emails, phone patterns, webhook hosts, GTM/GT/G/AW/UA/Pixel/reCAPTCHA/Tawk IDs, app keys, private keys, passwords). Clean after these fixes:
  - **Privacy policy text** had the company contact email hard-coded in `pages/privacy.blade.php`. It now reads `SITE_PRIVACY_EMAIL` (`config('site.contact.privacy_email')`). **Owner action:** add `SITE_PRIVACY_EMAIL` to `.env` with the address the live privacy page shows; until then that sentence ends without an address.
  - **Converter scripts** (`tools/convert/*.py`) contained the two phone numbers and the Meta Pixel ID (as search/replace patterns and forbidden-literal checks). They moved to the git-ignored `tools/convert/private_literals.py` (template: `private_literals.example.py`). The new patterns were checked to match exactly the same text as before. The converters were not re-run (they would overwrite later view edits).
  - The default Laravel `README.md` (with Laravel's own security email) was replaced by a project README. `DatabaseSeeder` no longer creates a "Test User" with the factory's default password.
  - Remaining matches are reserved placeholder domains in tests and `.env.example` (`example.com`/`example.test`) and the Facebook share link, which reads its key from config.

## Key decisions
- Keep the live **`wp_head` / `wp_footer` output order**, including the modals inside `<head>` and `wp_footer()` before `<footer>`, for pixel parity. Cleanup comes after parity is proven.
- **Two GTM IDs** in `.env`: `GTM_ID` (head) and `GTM_NOSCRIPT_ID` (the live noscript iframe uses a different container).
- **jQuery 3.7.1 + Migrate 3.4.1**, the WordPress builds fetched once from the live site. WordPress's build ends with `jQuery.noConflict()`, so a generic copy could change behaviour. The CDN jQuery that the theme loads is kept as on live.
- **libphonenumber-js 1.13.18**, pinned and served from `public/vendor/` (`npm run vendor:copy`); no unpkg.
- **No ipify / ipapi.co calls**: the phone field prefills `FORMS_DEFAULT_DIAL_CODE` (+92).
- Theme quirks reproduced where they affect markup. For example, `frontpage.php` overwrites `$wp_query`, so the footer menu has no "current" item.
- Hostinger Reach CSS/JS, WordPress emoji, speculation rules and the REST/oEmbed links are omitted (no visual effect).
