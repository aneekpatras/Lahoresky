<?php

namespace App\Support\Site;

use App\Models\Page;
use App\Models\Post;
use App\Models\Property;

/**
 * Old WordPress URLs that changed, answered with a 301 the way WordPress did it:
 * - redirect_canonical(): "?p=ID" / "?page_id=ID" (the shortlinks live prints) go to the permalink; the front page's
 *   own slug (/home-page/) goes to "/"; a child category without its parent path goes to the full path.
 * - wp_old_slug_redirect(): a post/property slug that was renamed (_wp_old_slug) goes to the current permalink.
 *   WordPress only tries this on a 404, so a current slug always wins over an old one.
 * - The property archive /property-item/ (never built here) goes to /property/ (owner decision).
 * - The core sitemap files (/wp-sitemap.xml, /wp-sitemap-*.xml) go to /sitemap.xml.
 * All targets are published content; anything else is left alone (normal routing, usually 404).
 */
class LegacyRedirects
{
    public function __construct(private SiteContent $site, private SiteQueries $q) {}

    /** Redirects that do not depend on routing (checked before the request is routed). */
    public function beforeRouting(string $path, array $query): ?string
    {
        if ($path === '/' && (isset($query['p']) || isset($query['page_id']))) {
            $id = (int) max((int) ($query['p'] ?? 0), (int) ($query['page_id'] ?? 0));
            $target = $id > 0 ? $this->permalinkByWpId($id) : null;
            // unknown, draft or non-page/post/property ID: WordPress answers 404, not the home page
            abort_if($target === null, 404);
            unset($query['p'], $query['page_id']);

            // the other query arguments (e.g. utm_*) stay on the redirect
            return $target.($query ? '?'.http_build_query($query) : '');
        }
        // the property post type archive (and its pages) was never built: owner decision, 301 to the property list
        if (preg_match('~^/property-item(?:/page/[0-9]+)?/?$~', $path)) {
            return wp_url('/property/');
        }
        if ($path === '/wp-sitemap.xml' || preg_match('~^/wp-sitemap-[a-z0-9_-]+\.(xml|xsl)$~', $path)) {
            return wp_url('/sitemap.xml');
        }
        if (preg_match('~^/[a-z0-9-]+/?$~', $path)) {
            $front = $this->site->pageByWpId($this->site->frontPageId());
            if ($front && rtrim($path, '/') === '/'.$front->slug) {
                return url('/').'/'.($query ? '?'.http_build_query($query) : '');
            }
        }

        return null;
    }

    /** Redirects WordPress only tried once nothing else matched (the request would be a 404). */
    public function afterNotFound(string $path): ?string
    {
        $path = rtrim($path, '/');
        if (preg_match('~^/([a-z0-9-]+)$~', $path, $m)) {
            return $this->oldSlug(Post::class, $m[1]);
        }
        if (preg_match('~^/property-item/([a-z0-9-]+)$~', $path, $m)) {
            return $this->oldSlug(Property::class, $m[1]);
        }
        if (preg_match('~^/category/([a-z0-9-]+(?:/[a-z0-9-]+)*?)(/page/[0-9]+)?$~', $path, $m)) {
            $slugs = explode('/', $m[1]);
            $term = $this->q->allCategories()->firstWhere('slug', end($slugs));
            $url = $term ? $this->q->categoryUrl($term).(isset($m[2]) ? ltrim($m[2], '/').'/' : '') : null;

            return $url !== null && $url !== wp_url($path.'/') ? $url : null;
        }

        return null;
    }

    private function oldSlug(string $model, string $slug): ?string
    {
        // a live slug always wins (WordPress only looks at old slugs on a 404); pages share the /{slug}/ space with posts
        if ($model::published()->where('slug', $slug)->exists()
            || ($model === Post::class && Page::published()->where('slug', $slug)->exists())) {
            return null;
        }
        // _wp_old_slug: newest post first if two ever shared an old slug
        foreach ($model::published()->whereNotNull('old_slugs')->latestFirst()->get() as $row) {
            if (in_array($slug, (array) $row->old_slugs, true)) {
                return $this->site->permalink($row->wp());
            }
        }

        return null;
    }

    private function permalinkByWpId(int $id): ?string
    {
        foreach ([Page::class, Post::class, Property::class] as $model) {
            if ($row = $model::published()->where('wp_id', $id)->first()) {
                return $this->site->permalink($row->wp());
            }
        }

        return null;
    }
}
