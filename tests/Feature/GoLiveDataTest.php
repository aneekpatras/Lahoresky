<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Option;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use App\Models\Seo;
use App\Models\Slider;
use App\Models\User;
use App\Support\Site\WpIds;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Go-live data risks: admin IDs start at 100000, and `legacy:import --only-new` adds new WordPress rows without
 * touching anything that exists. The "WordPress" here is a few MariaDB TEMPORARY tables on the test's own
 * connection (no extra database; they vanish with the connection). Rolled back after each test.
 */
class GoLiveDataTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_created_items_get_ids_from_100000_in_both_id_spaces(): void
    {
        $this->assertLessThan(WpIds::ADMIN_START, max(Post::max('wp_id'), Media::max('wp_id'), MenuItem::max('wp_id'), Category::max('wp_id')));
        $this->assertSame(100000, WpIds::nextPostId());
        $this->assertSame(100000, WpIds::nextTermId());
        Slider::create(['wp_id' => WpIds::nextPostId(), 'title' => 'Admin slide', 'page_key' => 'home', 'link' => '', 'link_mobile' => '',
            'status' => 'draft', 'published_at' => now()]);
        $this->assertSame(100001, WpIds::nextPostId());
        $this->assertSame(100000, WpIds::nextTermId()); // separate space
    }

    private function fakeWordPress(): void
    {
        $default = config('database.connections.'.config('database.default'));
        config(['database.connections.legacy' => array_merge($default, ['prefix' => 'tmpwp_'])]);
        DB::purge('legacy');
        DB::connection('legacy')->setPdo(DB::connection()->getPdo()); // same session: TEMPORARY tables are visible
        $schema = Schema::connection('legacy');
        $schema->create('posts', function (Blueprint $t) {
            $t->temporary();
            $t->unsignedBigInteger('ID');
            foreach (['post_type', 'post_status', 'post_name', 'comment_status', 'post_mime_type'] as $c) {
                $t->string($c)->default('');
            }
            foreach (['post_title', 'post_content', 'post_excerpt'] as $c) {
                $t->text($c);
            }
            $t->dateTime('post_date')->nullable();
            $t->dateTime('post_modified')->nullable();
            $t->integer('menu_order')->default(0);
            $t->unsignedBigInteger('post_parent')->default(0);
        });
        $schema->create('postmeta', function (Blueprint $t) {
            $t->temporary();
            $t->increments('meta_id');
            $t->unsignedBigInteger('post_id');
            $t->string('meta_key');
            $t->longText('meta_value')->nullable();
        });
        $schema->create('terms', function (Blueprint $t) {
            $t->temporary();
            $t->unsignedBigInteger('term_id');
            $t->string('name');
            $t->string('slug');
        });
        $schema->create('term_taxonomy', function (Blueprint $t) {
            $t->temporary();
            $t->unsignedBigInteger('term_taxonomy_id');
            $t->unsignedBigInteger('term_id');
            $t->string('taxonomy');
            $t->text('description');
            $t->unsignedBigInteger('parent')->default(0);
            $t->integer('count')->default(0);
        });
        $schema->create('term_relationships', function (Blueprint $t) {
            $t->temporary();
            $t->unsignedBigInteger('object_id');
            $t->unsignedBigInteger('term_taxonomy_id');
        });
        $schema->create('options', function (Blueprint $t) {
            $t->temporary();
            $t->string('option_name');
            $t->longText('option_value');
        });
    }

    private function wpPost(int $id, string $slug, string $title): array
    {
        return ['ID' => $id, 'post_type' => 'post', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title,
            'post_content' => '<p>From WordPress</p>', 'post_excerpt' => '', 'comment_status' => 'open', 'post_mime_type' => '',
            'post_date' => '2026-12-20 10:00:00', 'post_modified' => '2026-12-20 10:00:00'];
    }

    private function snapshot(): array
    {
        $rows = fn (string $model) => $model::orderBy('id')->get()->map(fn ($m) => $m->getAttributes())->all();

        return [
            'posts' => $rows(Post::class), 'pages' => $rows(Page::class), 'media' => $rows(Media::class), 'menus' => $rows(Menu::class),
            'menu_items' => $rows(MenuItem::class), 'categories' => $rows(Category::class), 'options' => $rows(Option::class),
            'sliders' => $rows(Slider::class), 'sections' => $rows(PageSection::class), 'users' => $rows(User::class), 'seo' => $rows(Seo::class),
            'categorizables' => DB::table('categorizables')->orderBy('category_id')->orderBy('categorizable_type')->orderBy('categorizable_id')->get()->all(),
        ];
    }

    public function test_only_new_import_adds_new_rows_and_never_changes_existing_ones(): void
    {
        $this->fakeWordPress();
        $admin = User::factory()->create(['password' => Str::random(32), 'role' => User::ROLE_ADMIN]);
        $existing = Post::orderBy('id')->firstOrFail();
        $existing->update(['title' => 'Edited in the new admin']);
        $adminSlide = Slider::create(['wp_id' => WpIds::nextPostId(), 'title' => 'Admin slide', 'page_key' => 'home', 'link' => '', 'link_mobile' => '',
            'status' => 'draft', 'published_at' => now()]);
        $section = PageSection::where('page_slug', 'it-park')->orderBy('id')->firstOrFail();
        $section->update(['value' => 'Edited section']);
        Option::where('key', 'tag_base')->delete(); // a whitelisted option missing here: WordPress may add it
        $category = Category::where('wp_id', '>', 1)->orderBy('id')->firstOrFail();
        $before = $this->snapshot();

        $wp = DB::connection('legacy');
        $wp->table('posts')->insert([
            $this->wpPost((int) $existing->wp_id, $existing->slug, 'Changed in WordPress'), // exists: must stay as edited
            $this->wpPost(99001, 'only-new-test-post', 'A post written after the backup'), // new
            $this->wpPost(99002, Post::orderBy('id', 'desc')->value('slug'), 'Slug clash'), // new ID, slug taken: skipped
        ]);
        $wp->table('terms')->insert(['term_id' => $category->wp_id, 'name' => 'Renamed in WordPress', 'slug' => $category->slug]);
        $wp->table('term_taxonomy')->insert(['term_taxonomy_id' => 501, 'term_id' => $category->wp_id, 'taxonomy' => 'category', 'description' => '', 'parent' => 0, 'count' => 1]);
        $wp->table('term_relationships')->insert([['object_id' => 99001, 'term_taxonomy_id' => 501], ['object_id' => $existing->wp_id, 'term_taxonomy_id' => 501]]);
        $wp->table('options')->insert([['option_name' => 'blogname', 'option_value' => 'Changed in WordPress'], ['option_name' => 'tag_base', 'option_value' => '']]);

        $this->artisan('legacy:import', ['--only-new' => true])->assertSuccessful();

        $after = $this->snapshot();
        $new = Post::where('wp_id', 99001)->firstOrFail();
        $this->assertSame('A post written after the backup', $new->title);
        $this->assertFalse(Post::where('wp_id', 99002)->exists());
        $this->assertSame([$category->id], DB::table('categorizables')->where('categorizable_type', 'post')->where('categorizable_id', $new->id)->pluck('category_id')->all());
        $this->assertTrue(Seo::where('path', '/only-new-test-post/')->exists());
        $this->assertSame('', Option::where('key', 'tag_base')->value('value'));

        // everything that existed is untouched: posts (incl. the admin edit), links, options, admin rows, users, sections
        $this->assertSame($before['posts'], array_slice($after['posts'], 0, count($before['posts'])));
        $this->assertCount(count($before['posts']) + 1, $after['posts']);
        $this->assertSame('Edited in the new admin', $existing->fresh()->title);
        $this->assertEquals($before['categorizables'], array_values(array_filter($after['categorizables'], fn ($r) => ! ($r->categorizable_type === 'post' && $r->categorizable_id === $new->id))));
        $this->assertSame(array_column($before['options'], 'value', 'key'), array_diff_key(array_column($after['options'], 'value', 'key'), ['tag_base' => 1]));
        foreach (['pages', 'media', 'menus', 'menu_items', 'categories', 'sliders', 'sections', 'users'] as $table) {
            $this->assertSame($before[$table], $after[$table], "$table changed");
        }
        $this->assertSame(array_slice($before['seo'], 0), array_slice($after['seo'], 0, count($before['seo'])));
        $this->assertTrue($adminSlide->fresh()->exists);
        $this->assertSame('Edited section', $section->fresh()->value);
        $this->assertTrue($admin->fresh()->isAdmin());
    }
}
