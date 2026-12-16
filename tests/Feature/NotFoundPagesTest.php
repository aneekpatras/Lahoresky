<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Slider;
use App\Models\Tag;
use App\Models\Testimonial;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Step 6: the themed "Page not found" page (GeneratePress 404.php as on live), 410 for the removed tag archives,
 * and the owner's decisions for the live URLs that were never built (search, property archive, slider/testimonial singles).
 */
class NotFoundPagesTest extends TestCase
{
    private function assertThemedNotFound(TestResponse $response, int $status = 404): void
    {
        $response->assertStatus($status);
        $html = $response->getContent();
        $this->assertStringContainsString('<title>Page not found &#8211; Lahore Sky</title>', $html);
        $this->assertStringContainsString('<body class="error404 wp-custom-logo wp-embed-responsive', $html);
        $this->assertStringContainsString('<h1 class="entry-title" itemprop="headline">Oops! That page can&rsquo;t be found.</h1>', $html);
        $this->assertStringContainsString('<div class="widget-area sidebar is-right-sidebar" id="right-sidebar">', $html);
        $this->assertStringContainsString("<meta name='robots' content='max-image-preview:large' />", $html);
        $this->assertStringNotContainsString('rel="canonical"', $html);
        $this->assertStringNotContainsString('shortlink', $html);
        $this->assertStringNotContainsString('current-menu-item', $html, 'nothing is "current" in the menus on a 404');
        $this->assertStringContainsString('<header class="header">', $html, 'the normal header is printed');
    }

    public function test_unknown_urls_show_the_themed_not_found_page(): void
    {
        foreach (['/this-url-does-not-exist-404-check/', '/a/b/c/', '/wp-content/uploads/missing.jpg', '/property-item/no-such-property/',
            '/no-such-post/', '/category/no-such-category/'] as $url) {
            $this->assertThemedNotFound($this->get($url));
        }
    }

    public function test_404s_raised_by_controllers_are_themed_too(): void
    {
        // /blogs/page/N/ past the end: PageController had already marked "Blogs" as the current menu item
        $this->assertThemedNotFound($this->get('/blogs/page/99/'));
        $this->assertThemedNotFound($this->get('/category/apartments/page/2/'));
        $this->assertThemedNotFound($this->get('/property/page/99/'));
    }

    public function test_recent_posts_widget_lists_the_five_newest_posts(): void
    {
        $html = $this->get('/no-such-page/')->assertNotFound()->getContent();
        preg_match_all('~<li><a class="wp-block-latest-posts__post-title" href="([^"]+)">~', $html, $m);
        $expected = Post::published()->latestFirst()->limit(5)->pluck('slug')->map(fn ($s) => url($s).'/')->all();
        $this->assertSame($expected, $m[1]);
        $this->assertStringContainsString('<div class="no-comments wp-block-latest-comments">No comments to show.</div>', $html);
        $this->assertStringContainsString('action="'.url('/').'/"', $html, 'search forms point at the home URL');
    }

    public function test_unmatched_urls_still_get_the_form_cookie(): void
    {
        // the lead popups on the 404 page post with the XSRF-TOKEN cookie; the fallback route runs the web middleware
        $this->get('/nothing-here/')->assertNotFound()->assertCookie('XSRF-TOKEN');
    }

    public function test_search_is_404_not_the_home_page(): void
    {
        $this->assertThemedNotFound($this->get('/?s=apartments'));
        $this->assertThemedNotFound($this->get('/?s='));
        $this->get('/')->assertOk(); // the home page itself is unchanged
    }

    public function test_property_archive_redirects_to_the_property_list(): void
    {
        foreach (['/property-item/', '/property-item', '/property-item/page/2/'] as $url) {
            $this->get($url)->assertStatus(301)->assertRedirect(url('/property').'/');
        }
        $this->get('/property-item/1-bed-apartments-price/')->assertOk(); // single properties stay
    }

    public function test_every_old_tag_archive_is_410_gone(): void
    {
        $slugs = Tag::pluck('slug');
        $this->assertCount(409, $slugs);
        foreach ($slugs as $slug) {
            $this->get("/tag/$slug/")->assertStatus(410);
        }
        $first = $slugs->first();
        $this->assertThemedNotFound($this->get("/tag/$first/"), 410);
        $this->get("/tag/$first/page/2/")->assertStatus(410);
        $this->get("/tag/$first/feed/")->assertStatus(410);
        $this->get("/tag/$first")->assertStatus(301); // the slash redirect comes first, as for every URL
    }

    public function test_tags_that_never_existed_are_404(): void
    {
        $this->assertThemedNotFound($this->get('/tag/no-such-tag-xyz/'));
    }

    public function test_slider_and_testimonial_singles_are_404(): void
    {
        $urls = ['/slider/anything/', '/testimonials/anything/'];
        foreach ([Slider::class => 'slider', Testimonial::class => 'testimonials'] as $model => $base) {
            foreach ($model::all() as $row) {
                $urls[] = "/$base/".Str::slug($row->title).'/';
            }
        }
        foreach (array_unique($urls) as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->assertThemedNotFound($this->get('/slider/anything/'));
    }
}
