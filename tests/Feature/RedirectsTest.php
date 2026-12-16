<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Post;
use App\Models\Property;
use Tests\TestCase;

/** Step 6: 301s from old WordPress URLs (wp_id shortlinks, _wp_old_slug, front page slug, core sitemaps). */
class RedirectsTest extends TestCase
{
    public function test_front_page_slug_redirects_home_in_one_hop(): void
    {
        $this->get('/home-page/')->assertStatus(301)->assertRedirect(url('/').'/');
        $this->get('/home-page')->assertStatus(301)->assertRedirect(url('/').'/');
        $this->get('/home-page/?utm_source=x')->assertStatus(301)->assertRedirect(url('/').'/?utm_source=x');
    }

    public function test_shortlinks_by_wordpress_id(): void
    {
        $this->get('/?p=6')->assertStatus(301)->assertRedirect(url('/').'/');
        $this->get('/?p=18')->assertStatus(301)->assertRedirect(url('/about-us').'/');
        $this->get('/?page_id=12')->assertStatus(301)->assertRedirect(url('/blogs').'/');
        $this->get('/?p=1035')->assertStatus(301)->assertRedirect(url('/property-item/1-bed-apartments-price').'/');
        $this->get('/?p=18&utm_source=x')->assertStatus(301)->assertRedirect(url('/about-us').'/?utm_source=x');
    }

    public function test_every_published_item_is_reachable_by_its_shortlink(): void
    {
        foreach ([Page::class, Post::class, Property::class] as $model) {
            foreach ($model::published()->get() as $row) {
                $response = $this->get('/?p='.$row->wp_id)->assertStatus(301);
                $target = $response->headers->get('Location');
                // a post whose slug is taken by a page (our-location) still points at that slug, as on live
                $this->assertStringEndsWith('/'.($row->wp_id == 6 ? '' : ($model === Property::class ? 'property-item/' : '').$row->slug.'/'), $target);
            }
        }
    }

    public function test_unknown_or_draft_ids_are_404_not_the_home_page(): void
    {
        $this->get('/?p=999999')->assertNotFound();
        $draft = Page::where('status', '!=', 'publish')->value('wp_id');
        $this->assertNotNull($draft);
        $this->get('/?page_id='.$draft)->assertNotFound();
    }

    public function test_every_old_slug_redirects_to_the_current_permalink(): void
    {
        $count = 0;
        foreach ([Post::class => '/', Property::class => '/property-item/'] as $model => $prefix) {
            foreach ($model::published()->whereNotNull('old_slugs')->get() as $row) {
                foreach ((array) $row->old_slugs as $old) {
                    $new = url($prefix.$row->slug).'/';
                    $this->get($prefix.$old.'/')->assertStatus(301)->assertRedirect($new);
                    $this->get($prefix.$old)->assertStatus(301)->assertRedirect($new); // one hop without the slash too
                    $this->get($new)->assertOk();
                    $count++;
                }
            }
        }
        $this->assertSame(21, $count);
    }

    public function test_old_slug_of_a_post_shadowed_by_a_page_lands_on_the_page(): void
    {
        $this->get('/lahore-sky-location/')->assertStatus(301)->assertRedirect(url('/our-location').'/');
    }

    public function test_current_urls_are_not_redirected(): void
    {
        foreach (['/', '/about-us/', '/buy-a-shop-in-2024/', '/property-item/1-bed-apartments-price/', '/category/apartments/',
            '/category/construction-projects/under-construction-projects/'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_child_category_without_parent_path_redirects(): void
    {
        $this->get('/category/under-construction-projects/')->assertStatus(301)
            ->assertRedirect(url('/category/construction-projects/under-construction-projects').'/');
    }

    public function test_wordpress_core_sitemaps_redirect_to_sitemap_xml(): void
    {
        foreach (['/wp-sitemap.xml', '/wp-sitemap-posts-post-1.xml', '/wp-sitemap-taxonomies-category-1.xml', '/wp-sitemap-index.xsl'] as $url) {
            $this->get($url)->assertStatus(301)->assertRedirect(url('/sitemap.xml'));
        }
    }

    public function test_unknown_urls_stay_404_and_posts_are_not_redirected(): void
    {
        $this->get('/no-such-page-anywhere/')->assertNotFound();
        $this->get('/property-item/no-such-property/')->assertNotFound();
        $this->post('/how-to-buy-a-shop-in-2024/')->assertStatus(405);
    }
}
