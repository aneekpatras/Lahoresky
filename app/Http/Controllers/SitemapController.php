<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Property;
use App\Support\Site\SiteContent;
use App\Support\Site\SiteQueries;
use Illuminate\Http\Response;

/**
 * /sitemap.xml (one urlset: home + pages, posts, properties, non-empty categories) and /robots.txt.
 * Replaces live's WordPress core sitemap index (/wp-sitemap*.xml now 301 here). Lists only URLs that answer 200,
 * each once (a post whose slug is taken by a page is skipped: its URL shows the page).
 */
class SitemapController extends Controller
{
    public function __construct(private SiteContent $site, private SiteQueries $q) {}

    public function sitemap(): Response
    {
        $entries = []; // url => lastmod (Y-m-d) or null

        $front = $this->site->frontPageId();
        $routed = array_merge(PageController::SLUGS, ['property']);
        $pages = Page::published()->orderBy('wp_id')->get()
            ->filter(fn (Page $p) => (int) $p->wp_id === $front || in_array($p->slug, $routed, true))
            ->sortBy(fn (Page $p) => (int) $p->wp_id === $front ? 0 : 1); // home first, then by WordPress ID
        foreach ([$pages, Post::published()->latestFirst()->get(), Property::published()->latestFirst()->get()] as $rows) {
            foreach ($rows as $row) {
                $entries[$this->site->permalink($row->wp())] ??= ($row->modified_at ?? $row->published_at)?->format('Y-m-d');
            }
        }
        foreach ($this->q->allCategories()->filter(fn (Category $c) => $c->count > 0)->sortBy('name') as $term) {
            $entries[$this->q->categoryUrl($term)] ??= null;
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($entries as $url => $lastmod) {
            $xml .= '<url><loc>'.e($url).'</loc>'.($lastmod ? '<lastmod>'.$lastmod.'</lastmod>' : '').'</url>'."\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** Same rules as live (allow everything, point to the sitemap), without live's 20 unexplained sitemapNNN.xml lines. */
    public function robots(): Response
    {
        return response("User-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
