<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Property;
use Tests\TestCase;

/** Step 6: /sitemap.xml and /robots.txt. */
class SitemapTest extends TestCase
{
    /** @return list<string> */
    private function sitemapUrls(): array
    {
        $response = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml, 'sitemap.xml is well-formed XML');
        $this->assertSame('urlset', $xml->getName());

        $urls = [];
        foreach ($xml->url as $u) {
            $urls[] = (string) $u->loc;
        }

        return $urls;
    }

    public function test_sitemap_lists_pages_posts_properties_and_categories_once(): void
    {
        $urls = $this->sitemapUrls();
        $this->assertSame(count($urls), count(array_unique($urls)), 'no URL twice');
        $this->assertSame(url('/').'/', $urls[0], 'home first');

        // 18 published pages (home-page is listed as "/"), 54 posts minus the one shadowed by the our-location page,
        // 43 properties, non-empty categories
        $expected = 18 + (Post::published()->count() - 1) + Property::published()->count() + Category::where('count', '>', 0)->count();
        $this->assertCount($expected, $urls);

        foreach (['/about-us/', '/property/', '/blogs/', '/our-location/', '/buy-a-shop-in-2024/',
            '/property-item/1-bed-apartments-price/', '/category/apartments/',
            '/category/construction-projects/under-construction-projects/'] as $path) {
            $this->assertContains(url(rtrim($path, '/')).'/', $urls, $path);
        }
        foreach (['/home-page/', '/bahria-sky/', '/category/uncategorized-construction-projects/'] as $path) {
            $this->assertNotContains(url(rtrim($path, '/')).'/', $urls, $path);
        }
    }

    public function test_every_sitemap_url_answers_200_with_a_trailing_slash(): void
    {
        foreach ($this->sitemapUrls() as $url) {
            $this->assertStringEndsWith('/', $url);
            $this->get($url)->assertOk();
        }
    }

    public function test_robots_txt_allows_all_and_points_to_the_sitemap(): void
    {
        $response = $this->get('/robots.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));
        $this->assertSame("User-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml')."\n", $response->getContent());
        $this->assertFileDoesNotExist(public_path('robots.txt'), 'a static file would shadow the route');
    }
}
