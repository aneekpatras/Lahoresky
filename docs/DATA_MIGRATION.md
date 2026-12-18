# Data migration: WordPress database → Laravel database

How the live WordPress data (UpdraftPlus backup of 2026-12-14) became the `lahoresky` database, and how to refresh it before go-live.

## 1. Source dump

- `database.sql` (in `lahoresky-rea/src/`, read-only) is **5.4 GB (5,411 MB)**. About **5,393 MB** of it is one table, `wp_options_log`: roughly 8.46 M rows. A hand-added trigger (`log_wp_options_updates`, AFTER UPDATE ON `wp_options`) copied the full old and new value of every option update into it from 2026-07-06 on. The rows include cron, transients and plugin settings, possibly secrets. The real site data is about 20 MB.
- `clean.sql` (6 MB) is the extract that was actually used (Step 1).
  - It keeps 7 tables: `wp_posts`, `wp_postmeta`, `wp_terms`, `wp_term_taxonomy`, `wp_term_relationships`, `wp_termmeta`, `wp_options`.
  - `wp_options` was filtered from about 527 rows to 132. Transients, plugin configuration, credentials, contact data and webhook URLs were removed.
  - Dropped completely: `wp_options_log` and `wp_options_log_records`, the trigger, `wp_users`/`wp_usermeta`, `wp_comments`/`wp_commentmeta`, `wp_links`, and all plugin tables:
    - Wordfence `wp_wf*` and `wp_wfls_*` (contain 2FA secrets);
    - AIOSEO `wp_aioseo_*`;
    - Action Scheduler;
    - LiteSpeed, Hostinger Reach, MonsterInsights and Elementor `wp_e_events`.

  None of them hold content the site shows.
- `clean.sql` was loaded into MariaDB as **`lahoresky_legacy`**. Laravel reads it through the read-only connection `legacy` (`SET SESSION TRANSACTION READ ONLY`).

## 2. Importer

`php artisan legacy:import` (`app/Console/Commands/LegacyImport.php`) runs in one transaction:

- It matches every row on **`wp_id`** (the WordPress post or term ID). Existing rows are updated, new ones inserted, and rows whose `wp_id` no longer exists are deleted.
- It rebuilds the category and tag pivot tables from scratch.
- It is idempotent: two runs give identical counts.
- A guard stops the import if a copied field contains an email address or a webhook URL.
- Postmeta is loaded once. When a key appears more than once, the first row wins, as WordPress's `get_post_meta($id, $key, true)` does.

| Laravel table | Source | Flattening / normalization |
|---|---|---|
| `options` | 32 whitelisted `wp_options`: site name and description, front/blog page, logo and icon, social links, `live_video`, `why_choose_page`, image sizes, date/time and permalink settings | Serialized PHP values are unserialized into JSON. Everything else stays behind (plugin settings, keys, admin email, webhooks). |
| `media` | `wp_posts` type `attachment` | `_wp_attached_file` → `file` (relative to `/wp-content/uploads/`). `_wp_attachment_metadata` → `width`, `height`, `metadata_file`, and `sizes` (an ordered list: srcset order follows it). `_wp_attachment_image_alt` → `alt`. Camera and credit `image_meta` is dropped. |
| `pages` | type `page` | `_wp_page_template` → `template`. `_elementor_edit_mode` and `_elementor_data` are kept as the raw JSON string, because their key order is printed in the HTML. |
| `posts` | type `post` | `_thumbnail_id` → `featured_media_id`. `_wp_old_slug` (all rows) → `old_slugs` (JSON, for 301s). `_oembed_<md5>` → `oembed_cache` (JSON). |
| `properties` | type `property` | The 9 meta keys `type`, `bedrooms`, `floors`, `unit_size`, `price`, `address`, `project`, `logo_image_url` and `ads_image_url` become text columns. They are **null when the meta row is absent**, so the list filters behave exactly like WordPress's `meta_query`. `_thumbnail_id` and `_wp_old_slug` are handled as for posts. |
| `categories`, `tags` | `wp_terms` + `wp_term_taxonomy` (`category`, `post_tag`) | `term_id` → `wp_id`; parent becomes a foreign key. The WordPress `count` is kept; it is recomputed on every admin save. |
| `categorizables`, `taggables` | `wp_term_relationships` for posts and properties | Polymorphic pivots, morph types `post` and `property`. |
| `menus`, `menu_items` | `nav_menu` terms + `nav_menu_item` posts | `_menu_item_*` meta (type, object, object ID, URL, target, classes, xfn, parent) become columns. `menu_order` → `position`. |
| `sliders` | type `slider` | `_page` → `page_key` (`home`/`construction`). `_image_id` and `_image_id2` → media foreign keys. `_image_link` and `_image_link2` → `link` and `link_mobile`. |
| `testimonials` | type `testimonials` | The serialized `_testimonial` meta → `client_name` and `designation`. |
| `seo` | one row per published URL | `_aioseo_*` meta is kept in `seo.aioseo`. Overrides stay null, because live prints no AIOSEO tags. |
| `page_sections` | not WordPress: the texts, images and links of the theme's page templates, taken from the converted views (`database/data/page-sections/*.json`, filled by migrations) | Not touched by `legacy:import`; admin edits survive a re-import. |

Every table keeps the WordPress dates (`post_date` → `published_at`, `post_modified` → `modified_at`), statuses and comment status.

## 3. Row counts (WordPress `clean.sql` vs Laravel)

| Item | WordPress | Laravel | Difference explained |
|---|---|---|---|
| Posts | 54 publish + 1 auto-draft | 54 | Auto-draft is an unsaved editor stub. (Post 206's URL is taken by the page `our-location`, as on live.) |
| Pages | 18 publish + 1 draft | 19 | – |
| Properties | 43 publish + 1 draft | 44 | – |
| Media | 924 attachments | 924 | – |
| Categories | 53 | 53 | 3 `monsterinsights_note_category` terms are plugin data, not imported. |
| Tags | 409 | 409 | (Tag archives now answer 410; see PROGRESS Step 6.) |
| Category / tag links | – | 88 / 404 | Only links of posts and properties. |
| Menus / items | 4 / 44 | 4 / 44 | – |
| Sliders | 28 | 28 | – |
| Testimonials | 2 | 2 | – |
| Comments | 12 (full dump only) | 0 | All 12 were unapproved or spam and contain visitors' emails. Not imported. |
| Options | 132 (`clean.sql`), about 527 in the full dump | 32 | Whitelist of what the site reads (see section 2). |
| Revisions | 237 | – | History only. |
| Other post types | `ad` ×2, `custom_css`, `elementor_library` (kit), `wp_navigation`, `oembed_cache` | – | Not read by any template. The Additional CSS and Elementor kit CSS output is already part of the converted views and static CSS. |

## 4. Not imported, and where that data lives now

- **WordPress users and password hashes:** not imported. The `users` table holds only admins created with `php artisan admin:create` (2FA required). WordPress logins stop working at cut-over.
- **Comments:** see the table above. New comments are stored as pending in `comments` (Step 5).
- **Leads:** WordPress never stored leads. They went only by email and webhook (to the CRM), so the history lives in the mailboxes and the CRM. New leads are stored in `leads` before any mail or webhook is sent.
- **Plugin data** (Wordfence logs, AIOSEO caches, LiteSpeed, analytics caches): not needed. It stays in the original backup only.
- **Uploads:** not in the database. The files come from the backup's uploads zip and are copied to `public/wp-content/uploads/` with the same paths (git-ignored).

## 5. What `lahoresky_legacy` is still used for

- Only by `php artisan legacy:import`. No page, controller or test reads it; the tests point the connection at a database that doesn't exist.
- It is needed until the **final import before cut-over**. After that:
  - drop the database and remove the `legacy` connection and `LEGACY_DB_*` from `.env`;
  - archive `clean.sql` offline.

  On the production server, deploy it only if the final import runs there, and with a `SELECT`-only user.

## 6. Go-live data plan

The backup is from **2026-12-14**. Live may get new posts, properties, media, comments and leads until cut-over.

**What a plain `legacy:import` re-run overwrites:**
- every imported row (matched on `wp_id`) with WordPress's version;
- all category and tag links;
- the 32 options;
- menus, sliders and testimonials.

It also **deletes** rows whose `wp_id` is not in WordPress, which includes anything created in the new admin.

**It never touches** `users`, `leads`, `comments`, `sessions`, `jobs` or cache. Admin accounts are safe.

**Therefore: once real editing starts in the new admin, a plain re-run must not be used.**

**Recommended: content freeze.**
1. Pick the cut-over date. From the freeze until DNS switches, nobody edits on live WordPress, and nobody edits in the new admin except for testing on a throw-away copy.
2. **Export** a fresh live database (UpdraftPlus or `mysqldump`) and the `wp-content/uploads` folder.
3. **Clean** the export with the same rules as `clean.sql`:
   - keep the 7 tables;
   - filter `wp_options`;
   - drop the trigger and the log tables.

   Script: `python -I tools/data/clean_dump.py database.sql clean.sql` (rules in its header; option names are an allow-list, email addresses in kept values are blanked). Proven: it rebuilds today's `clean.sql` from today's dump **byte for byte** (SHA-256 `e998266d…a29`).
4. Drop and recreate `lahoresky_legacy`, then load the new `clean.sql`.
5. Run `php artisan legacy:import`. Then run the tests and the HTML sweep against a fresh live capture.
6. **Uploads:** copy new files only (`rsync -a --ignore-existing` or equivalent) from live `wp-content/uploads/` to `public/wp-content/uploads/`. Check that every `media.file` and its sizes exist on disk.
7. **Comments:** check live for approved or pending comments made after 2026-12-14. If any are real, import them once, as pending, into `comments` (a small one-off command). Otherwise skip.
8. **Leads:** nothing to import; live leads keep going to email and the CRM until DNS switches.
9. Switch DNS, then start editing in the new admin. Drop `lahoresky_legacy` (section 5).

**If admin edits must happen before cut-over:** use `php artisan legacy:import --only-new` (built, tested):
- it inserts only WordPress rows whose `wp_id` (option key, SEO path) is not yet in Laravel;
- it never updates or deletes an existing row, so admin edits, admin-created items, users and page sections stay;
- category/tag links are added only for the posts and properties it adds; existing categories keep their parent;
- a new WordPress row whose slug is already used here is skipped and reported (decide by hand).
- Not covered: posts changed on live after the backup (they keep the Laravel version). Re-type those changes in the admin, or run a plain import before editing starts.

**ID range:** items created in the new admin get WordPress-style IDs from **100000** (`WpIds::ADMIN_START`), far above the IDs live WordPress hands out (a few thousand), so a later `--only-new` cannot collide.
