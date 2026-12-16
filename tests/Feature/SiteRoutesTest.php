<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Post;
use App\Models\Property;
use Tests\TestCase;

/**
 * Key URLs of the migrated site: status codes, WordPress trailing-slash URLs, 404s and the property filters.
 * Runs read-only against the imported Laravel tables (phpunit.xml), with the legacy WordPress connection pointed at a
 * database that does not exist: any request that still needed it would fail here.
 */
class SiteRoutesTest extends TestCase
{
    private const PAGES = ['about-us', 'contact-us', 'blogs', 'lahore-sky-project', 'dfo-mall', 'food-court', 'it-park',
        'studio-and-1-bedroom-apartments', 'residential-appartments', 'hotel-appartments', 'our-project', 'why-choose-us',
        'thank-you', 'lahore-sky-live', 'privacy-policy', 'our-location', 'property'];

    public function test_legacy_connection_is_disabled_for_the_tests(): void
    {
        $this->assertSame('legacy_disabled_no_such_db', config('database.connections.legacy.database'));
    }

    public function test_home_page(): void
    {
        $this->get('/')->assertOk()->assertSee('<title>Lahore Sky</title>', false)
            ->assertSee('class="home wp-singular', false);
    }

    public function test_every_converted_page_answers_on_its_slash_url(): void
    {
        foreach (self::PAGES as $slug) {
            $this->get("/$slug/")->assertOk();
        }
    }

    public function test_urls_without_trailing_slash_redirect_permanently(): void
    {
        $this->get('/about-us')->assertStatus(301)->assertRedirect(url('/about-us').'/');
        $this->get('/property?floors=10')->assertStatus(301)->assertRedirect(url('/property').'/?floors=10');
        $this->get('/property-item/1-bed-apartments-at-lahore-sky')->assertStatus(301);
        $this->get('/category/apartments')->assertStatus(301);
    }

    public function test_page_one_redirects_to_the_base_url(): void
    {
        $this->get('/blogs/page/1/')->assertStatus(301)->assertRedirect(url('/blogs').'/');
        $this->get('/property/page/1/')->assertStatus(301)->assertRedirect(url('/property').'/');
    }

    public function test_blog_pagination_and_404_past_the_last_page(): void
    {
        $last = (int) ceil(Post::published()->count() / 10);
        $this->get('/blogs/page/2/')->assertOk()->assertSee('<title>Blogs &#8211; Page 2 &#8211; Lahore Sky</title>', false);
        $this->get("/blogs/page/$last/")->assertOk();
        $this->get('/blogs/page/'.($last + 1).'/')->assertNotFound();
    }

    public function test_every_published_post_and_property_has_a_page(): void
    {
        $this->assertSame(43, Property::published()->count());
        foreach (Property::published()->pluck('slug') as $slug) {
            $this->get("/property-item/$slug/")->assertOk();
        }
        foreach (Post::published()->pluck('slug') as $slug) {
            // a page wins over a post with the same slug (our-location), as on live
            $this->get("/$slug/")->assertOk();
        }
    }

    public function test_the_page_wins_over_a_post_with_the_same_slug(): void
    {
        $page = Page::published()->where('slug', 'our-location')->firstOrFail();
        $this->get('/our-location/')->assertOk()->assertSee('page-id-'.$page->wp_id, false)->assertDontSee('single-post', false);
    }

    public function test_unknown_urls_are_404(): void
    {
        foreach (['/no-such-page/', '/property-item/no-such-property/', '/category/no-such-category/',
            '/category/apartments/page/2/', '/property/page/99/'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_category_archive(): void
    {
        $this->get('/category/apartments/')->assertOk()->assertSee('<title>Apartments &#8211; Lahore Sky</title>', false)
            ->assertSee('class="archive category category-apartments', false);
    }

    /** property.php filter semantics (WordPress meta_query quirks), counted on the first page and in the pagination. */
    public function test_property_filters(): void
    {
        $cases = [
            '' => [10, true],                       // 43 properties, 5 pages
            'type=Commercial' => [0, false],
            'bedrooms=2+bed' => [10, false],
            'bedrooms=Studio&floors=11' => [0, false],
            'floors=10' => [2, false],
            'floors=' => [0, false],                // empty floors means floor 0: no results, as the template does
            'min_price=3' => [10, true],            // prices compare CAST(value AS SIGNED): "1,397,220" counts as 1
            'max_price=1' => [7, false],
            'max_price=0' => [0, false],
        ];
        foreach ($cases as $query => [$articles, $paged]) {
            $html = $this->get('/property/'.($query === '' ? '' : '?'.$query))->assertOk()->getContent();
            $this->assertSame($articles, substr_count($html, '<article'), "articles for ?$query");
            $this->assertSame($paged, str_contains($html, 'class="next page-numbers"'), "pagination for ?$query");
        }
    }

    public function test_property_pagination_keeps_the_filters(): void
    {
        $this->get('/property/?floors=0&bedrooms=1+bed')->assertOk()
            ->assertSee('/property/page/2/?floors=0&#038;bedrooms=1+bed', false);
        $this->get('/property/?type=&bedrooms=&floors=0&min_price=&max_price=')->assertOk()
            ->assertSee('/property/page/2/?type&#038;bedrooms&#038;floors=0&#038;min_price&#038;max_price', false);
        $this->get('/property/page/2/?floors=10')->assertNotFound();
    }
}
