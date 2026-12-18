"""
Builds clean.sql (the WordPress extract that lahoresky_legacy is loaded from) out of a full WordPress dump.

  python -I tools/data/clean_dump.py <database.sql> <clean.sql>

Rules (the same as the hand-made Step 1 extract; reproduces it byte for byte from the 2026-12-14 dump):
  - keep only the sections of wp_options, wp_postmeta, wp_posts, wp_term_relationships, wp_term_taxonomy,
    wp_termmeta and wp_terms (WP Migrate DB format: "# Table: `name`" ... "# End of data contents ...");
    everything else (users, comments, logs, plugin tables, triggers, wp_options_log) is left out;
  - wp_options: keep only the rows named in KEEP_OPTIONS (core settings, theme settings, the site's own options),
    in their original order and INSERT statements; a statement left without rows is dropped;
  - in the kept option values, every email address is blanked ('') — no contact data leaves the dump;
  - a fixed header and footer (below).
The full dump is streamed line by line (it is several GB). Nothing is written if a table is missing.
"""
import re
import sys

TABLES = ['wp_options', 'wp_postmeta', 'wp_posts', 'wp_term_relationships', 'wp_term_taxonomy', 'wp_termmeta', 'wp_terms']

KEEP_OPTIONS = [
    'siteurl', 'home', 'blogname', 'blogdescription', 'users_can_register', 'start_of_week', 'use_balanceTags',
    'use_smilies', 'require_name_email', 'comments_notify', 'posts_per_rss', 'rss_use_excerpt', 'default_category',
    'default_comment_status', 'default_ping_status', 'default_pingback_flag', 'posts_per_page', 'date_format',
    'time_format', 'links_updated_date_format', 'comment_moderation', 'moderation_notify', 'permalink_structure',
    'blog_charset', 'moderation_keys', 'category_base', 'ping_sites', 'comment_max_links', 'gmt_offset',
    'default_email_category', 'template', 'stylesheet', 'comment_registration', 'html_type', 'use_trackback',
    'default_role', 'db_version', 'uploads_use_yearmonth_folders', 'upload_path', 'blog_public', 'default_link_category',
    'show_on_front', 'tag_base', 'show_avatars', 'avatar_rating', 'upload_url_path', 'thumbnail_size_w',
    'thumbnail_size_h', 'thumbnail_crop', 'medium_size_w', 'medium_size_h', 'avatar_default', 'large_size_w',
    'large_size_h', 'image_default_link_type', 'image_default_size', 'image_default_align', 'close_comments_for_old_posts',
    'close_comments_days_old', 'thread_comments', 'thread_comments_depth', 'page_comments', 'comments_per_page',
    'default_comments_page', 'comment_order', 'sticky_posts', 'widget_categories', 'widget_text', 'widget_rss',
    'timezone_string', 'page_for_posts', 'page_on_front', 'default_post_format', 'link_manager_enabled', 'site_icon',
    'medium_large_size_w', 'medium_large_size_h', 'wp_page_for_privacy_policy', 'show_comments_cookies_opt_in',
    'disallowed_keys', 'comment_previously_approved', 'wp_force_deactivated_plugins', 'wp_attachment_pages_enabled',
    'initial_db_version', 'widget_block', 'sidebars_widgets', 'widget_pages', 'widget_calendar', 'widget_archives',
    'widget_media_audio', 'widget_media_image', 'widget_media_gallery', 'widget_media_video', 'widget_meta',
    'widget_search', 'widget_recent-posts', 'widget_recent-comments', 'widget_tag_cloud', 'widget_nav_menu',
    'widget_custom_html', 'theme_mods_twentytwentyfour', 'current_theme', 'theme_mods_generatepress_child',
    'generate_db_version', 'nav_menu_options', 'site_logo', 'wp_calendar_block_has_published_posts', 'facebook_link',
    'pinterest_link', 'linkedin_link', 'youtube_link', 'instagram_link', 'why_choose_page', 'live_video', 'WPLANG',
    'schema-ActionScheduler_StoreSchema', 'schema-ActionScheduler_LoggerSchema', 'aioseo_options_internal',
    'aioseo_options_internal_lite', 'aioseo_options_dynamic_localized', 'aioseo_dynamic_settings_backup',
    'aioseo_options', 'aioseo_options_lite', 'aioseo_options_dynamic', 'aioseo_options_localized', 'generate_settings',
    'category_children', 'wp_notes_notify', 'widget_aioseo-breadcrumb-widget', 'widget_aioseo-html-sitemap-widget',
    'generate_dynamic_css_output', 'generate_dynamic_css_cached_version',
]

HEADER = (
    b"-- Clean extract of the lahoresky.com.pk WordPress database for the Laravel migration.\n"
    b"-- Tables: " + ', '.join(TABLES).encode() + b"\n"
    b"-- Excluded: wp_options_log, all other tables, triggers; wp_options filtered (transients, plugin config, credentials, contact data, webhooks).\n"
    b"/*!40101 SET NAMES utf8mb4 */;\n"
    b"/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;\n"
    b"/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;\n"
    b"\n"
)
FOOTER = b"\n/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;\n/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;\n"

TABLE_LINE = re.compile(rb'^# Table: `([^`]+)`\n$')
SECTION_END = (b'# Table: `', b'/*!40103 SET @OLD_TIME_ZONE', b'-- ')
EMAIL = re.compile(rb"[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}")
INSERT = b'INSERT INTO `wp_options` VALUES '


def read_sections(path):
    sections, current = {}, None
    with open(path, 'rb') as f:
        for line in f:
            if line.startswith(SECTION_END):
                m = TABLE_LINE.match(line)
                current = m.group(1).decode() if m and m.group(1).decode() in TABLES else None
                if current is not None:
                    sections[current] = [line]
                continue
            if current is not None:
                sections[current].append(line)
    return {t: b''.join(lines) for t, lines in sections.items()}


def tuples(sql, start):
    """Rows of one INSERT statement starting at `start` (just after VALUES). Returns ([row bytes], end offset)."""
    rows, p = [], start
    while True:
        if sql[p:p + 1] != b'(':
            raise ValueError('unexpected text in wp_options INSERT at %d' % p)
        q, quoted = p + 1, False
        while True:
            c = sql[q:q + 1]
            if not c:
                raise ValueError('unterminated wp_options row')
            if quoted:
                if c == b'\\':
                    q += 2
                    continue
                if c == b"'":
                    quoted = False
            elif c == b"'":
                quoted = True
            elif c == b')':
                break
            q += 1
        rows.append(sql[p:q + 1])
        q += 1
        if sql[q:q + 1] == b';':
            return rows, q + 1
        if sql[q:q + 3] != b',\n ':
            raise ValueError('unexpected row separator in wp_options at %d' % q)
        p = q + 3


def filter_options(section):
    keep = set(KEEP_OPTIONS)
    out, pos = [], 0
    while True:
        i = section.find(INSERT, pos)
        if i < 0:
            out.append(section[pos:])
            break
        rows, end = tuples(section, i + len(INSERT))
        kept = []
        for r in rows:
            name = re.match(rb"\(\d+, '((?:[^'\\]|\\.)*)'", r).group(1).decode()
            if name in keep:
                kept.append(EMAIL.sub(b'', r))
        # a statement without kept rows loses only its "INSERT ... ;" text; the line breaks around it stay
        out.append(section[pos:i] + (INSERT + b',\n '.join(kept) + b';' if kept else b''))
        pos = end
    return b''.join(out)


def main():
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    sections = read_sections(sys.argv[1])
    missing = [t for t in TABLES if t not in sections]
    if missing:
        sys.exit('missing tables in the dump: ' + ', '.join(missing))
    sections['wp_options'] = filter_options(sections['wp_options'])
    with open(sys.argv[2], 'wb') as f:
        f.write(HEADER + b''.join(sections[t] for t in TABLES) + FOOTER)
    print('written', sys.argv[2])


if __name__ == '__main__':
    main()
