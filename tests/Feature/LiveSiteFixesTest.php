<?php

namespace Tests\Feature;

use App\Models\PageSection;
use App\Models\Post;
use App\Support\Site\SiteContent;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Polish 3: live-site bugs fixed on purpose (the only intended HTML changes since the approved baseline). */
class LiveSiteFixesTest extends TestCase
{
    use DatabaseTransactions;

    private function html(string $path): string
    {
        $this->app->forgetScopedInstances();

        return $this->get($path)->assertOk()->getContent();
    }

    public function test_no_page_uses_a_pdf_as_an_image(): void
    {
        foreach (['/', '/lahore-sky-project/', '/it-park/', '/hotel-appartments/', '/dfo-mall/', '/food-court/'] as $path) {
            $this->assertDoesNotMatchRegularExpression('~<img[^>]+src="[^"]+\.pdf"~i', $this->html($path), $path);
        }
        $this->assertSame(2, substr_count($this->html('/lahore-sky-project/'), '/wp-content/uploads/2024/05/2048x-1675.webp'));
        $this->assertFalse(PageSection::where('type', 'image')->where('value', 'like', '%.pdf')->exists());
    }

    public function test_the_banner_fix_never_overwrites_an_admin_edit(): void
    {
        $migration = require database_path('migrations/2026_12_19_000900_fix_lahore_sky_project_banner_image.php');
        $s = PageSection::where('page_slug', 'lahore-sky-project')->where('key', 'b01.img4')->firstOrFail();
        $s->update(['value' => '{site}/wp-content/uploads/2026/04/Lahore-Sky-Brochure-26-1.pdf']);
        $migration->up();
        $this->assertSame('{site}/wp-content/uploads/2024/05/2048x-1675.webp', $s->fresh()->value);
        $s->update(['value' => '{site}/wp-content/uploads/2024/06/1.webp']);
        $migration->up();
        $this->assertSame('{site}/wp-content/uploads/2024/06/1.webp', $s->fresh()->value);
    }

    public function test_every_image_in_the_theme_stylesheet_exists(): void
    {
        $dir = public_path('wp-content/themes/generatepress_child/assets/css/');
        preg_match_all('~url\(\s*[\'"]?([^\'")]+)[\'"]?\s*\)~', file_get_contents($dir.'style.css'), $m);
        $local = array_filter(array_unique($m[1]), fn ($u) => ! preg_match('~^(data:|https?:|//|#)~', $u));
        $this->assertContains('../images/mapbg.webp', $local);
        foreach ($local as $u) {
            $this->assertFileExists($dir.strtok($u, '?#'), "style.css: $u");
        }
    }

    public function test_tags_show_as_text_without_links_to_the_410_tag_pages(): void
    {
        $post = Post::published()->has('tags')->orderBy('id')->firstOrFail();
        $html = $this->html(app(SiteContent::class)->permalink($post->wp()));
        foreach ($post->tags as $tag) {
            $this->assertStringContainsString('<span class="tagslink">'.$tag->name.'</span>', $html);
        }
        $this->assertStringNotContainsString('/tag/', $html);
        $this->get('/tag/'.$post->tags->first()->slug.'/')->assertStatus(410);
    }
}
