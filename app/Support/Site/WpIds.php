<?php

namespace App\Support\Site;

use Illuminate\Support\Facades\DB;

/**
 * New content gets a WordPress-style ID: it is printed in the HTML (post-123, wp-image-67, menu-item-45) and in
 * shortlinks (?p=123). In WordPress posts, pages, properties, attachments, sliders, testimonials and menu items
 * share one ID space (wp_posts.ID), so a new ID is the highest of them all + 1. (Categories, tags and menus use
 * the separate term ID space.)
 *
 * Admin-created items start at ADMIN_START (100000): live WordPress keeps handing out IDs from its own counter until
 * the cut-over (a few thousand today), so a final `legacy:import --only-new` can add them without a clash.
 */
class WpIds
{
    public const ADMIN_START = 100000;

    public const POST_SPACE = ['posts', 'pages', 'properties', 'media', 'sliders', 'testimonials', 'menu_items'];

    public const TERM_SPACE = ['categories', 'tags', 'menus'];

    public static function nextPostId(): int
    {
        return self::next(self::POST_SPACE);
    }

    public static function nextTermId(): int
    {
        return self::next(self::TERM_SPACE);
    }

    private static function next(array $tables): int
    {
        return max(self::ADMIN_START, 1 + max(array_map(fn (string $t): int => (int) DB::table($t)->max('wp_id'), $tables)));
    }
}
