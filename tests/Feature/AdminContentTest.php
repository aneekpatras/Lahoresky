<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Properties\Pages\CreateProperty;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Models\Category;
use App\Models\Post;
use App\Models\Property;
use App\Models\User;
use App\Support\Site\SiteCache;
use App\Support\Site\WpIds;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Step 7: saving posts and properties in the admin. An untouched save must change nothing (stored content and
 * rendered page byte-identical); an edit must produce the same block markup WordPress would.
 * Runs on the imported database inside a transaction that is rolled back.
 */
class AdminContentTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create(['password' => Str::random(32)]);
        $admin->role = User::ROLE_ADMIN;
        $admin->app_authentication_secret = (new Google2FA)->generateSecretKey();
        $admin->save();
        $this->actingAs($admin);
    }

    private function page(string $url): string
    {
        $this->app->forgetScopedInstances(); // a fresh request: no per-request objects kept from before the save

        return $this->get($url)->assertOk()->getContent();
    }

    public function test_saving_an_untouched_post_changes_nothing(): void
    {
        $post = Post::where('slug', 'apartment-and-its-amenities')->firstOrFail();
        $before = $post->getAttributes();
        $html = $this->page('/apartment-and-its-amenities/');
        $categories = $post->categories()->pluck('categories.id')->all();

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $post->refresh();
        $this->assertSame($before['content'], $post->getAttributes()['content'], 'content must be byte-identical');
        foreach (['title', 'slug', 'status', 'published_at', 'modified_at', 'old_slugs', 'featured_media_id', 'excerpt', 'comment_status'] as $field) {
            $this->assertEquals($before[$field], $post->getAttributes()[$field], "$field changed");
        }
        $this->assertEqualsCanonicalizing($categories, $post->categories()->pluck('categories.id')->all());
        $this->assertSame($html, $this->page('/apartment-and-its-amenities/'));
    }

    public function test_editing_a_post_paragraph_writes_wordpress_block_markup(): void
    {
        $post = Post::where('slug', 'apartment-and-its-amenities')->firstOrFail();
        $component = Livewire::test(EditPost::class, ['record' => $post->getRouteKey()]);
        $blocks = $component->get('data.blocks');
        $key = array_key_first($blocks);
        $this->assertSame('paragraph', $blocks[$key]['type']);

        $version = SiteCache::version();
        $component->set("data.blocks.$key.data.text", '<p>An edited first paragraph with <strong>bold</strong> text.</p>')
            ->call('save')
            ->assertHasNoFormErrors();

        $post->refresh();
        $this->assertStringStartsWith(
            "<!-- wp:paragraph -->\n<p>An edited first paragraph with <strong>bold</strong> text.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->",
            $post->content);
        $this->assertNotNull($post->modified_at);
        $this->assertGreaterThan($version, SiteCache::version(), 'saving must refresh the site cache');

        $html = $this->page('/apartment-and-its-amenities/');
        $this->assertStringContainsString('<p class="wp-block-paragraph">An edited first paragraph with <strong>bold</strong> text.</p>', $html);
    }

    public function test_changing_a_post_slug_redirects_the_old_address(): void
    {
        $post = Post::where('slug', 'apartment-and-its-amenities')->firstOrFail();
        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['slug' => 'apartment-amenities-renamed'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertContains('apartment-and-its-amenities', $post->refresh()->old_slugs);
        $this->app->forgetScopedInstances();
        $this->get('/apartment-and-its-amenities/')->assertStatus(301)
            ->assertHeader('Location', rtrim(config('app.url'), '/').'/apartment-amenities-renamed/');
        $this->page('/apartment-amenities-renamed/');
    }

    public function test_a_post_slug_cannot_take_a_page_address(): void
    {
        $post = Post::where('slug', 'apartment-and-its-amenities')->firstOrFail();
        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['slug' => 'about-us'])
            ->call('save')
            ->assertHasFormErrors(['slug']);
        $this->assertSame('apartment-and-its-amenities', $post->refresh()->slug);
    }

    public function test_creating_a_post_publishes_it_with_a_new_wordpress_id(): void
    {
        $category = Category::where('slug', 'apartments')->firstOrFail();
        $count = $category->count;
        $nextId = WpIds::nextPostId();

        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'A new test post',
                'slug' => 'a-new-test-post',
                'status' => 'publish',
                'comment_status' => 'open',
                'categories' => [$category->id],
                'blocks' => [
                    ['type' => 'paragraph', 'data' => ['text' => '<p>First paragraph.</p>']],
                    ['type' => 'heading', 'data' => ['level' => 2, 'text' => '<p>A heading</p>']],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::where('slug', 'a-new-test-post')->firstOrFail();
        $this->assertSame($nextId, (int) $post->wp_id);
        $this->assertSame("<!-- wp:paragraph -->\n<p>First paragraph.</p>\n<!-- /wp:paragraph -->\n\n"
            ."<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">A heading</h2>\n<!-- /wp:heading -->", $post->content);
        $this->assertNotNull($post->published_at);
        $this->assertSame($count + 1, $category->refresh()->count, 'term counts are refreshed');

        $html = $this->page('/a-new-test-post/');
        $this->assertStringContainsString('?p='.$nextId."'", $html); // shortlink with the new WordPress ID
        $this->assertStringContainsString('<h2 class="wp-block-heading">A heading</h2>', $html);
        $this->assertStringContainsString('/a-new-test-post/', $this->page('/category/apartments/'));
    }

    public function test_saving_an_untouched_property_changes_nothing(): void
    {
        $property = Property::where('slug', '2-bed-apartments-at-lahore-sky')->firstOrFail();
        $before = $property->getAttributes();
        $html = $this->page('/property/');

        Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $after = $property->refresh()->getAttributes();
        unset($before['updated_at'], $after['updated_at']);
        $this->assertSame($before, $after);
        $this->assertSame($html, $this->page('/property/'));
    }

    public function test_property_meta_fields_are_saved_as_wordpress_strings(): void
    {
        $property = Property::where('slug', '2-bed-apartments-at-lahore-sky')->firstOrFail();
        Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
            ->fillForm([
                'bedrooms' => '3 bed',
                'floors' => '7',
                'price' => '  9,999,999 ',
                'logo_image_url' => null,
                'project' => 'lahoresky',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $property->refresh();
        $this->assertSame('3 bed', $property->bedrooms);
        $this->assertSame('7', $property->floors);
        $this->assertSame('9,999,999', $property->price);
        $this->assertSame('', $property->logo_image_url, 'an emptied field is stored as an empty string');
        $this->assertSame('lahoresky', $property->project);
        $this->assertSame('Residential', $property->type);

        // the /property/ filters compare these values exactly as WordPress's meta_query did
        $this->app->forgetScopedInstances();
        $this->get('/property/?bedrooms=3+bed')->assertOk()->assertSee('/property-item/2-bed-apartments-at-lahore-sky/', false);
    }

    public function test_creating_a_property(): void
    {
        $nextId = WpIds::nextPostId();
        Livewire::test(CreateProperty::class)
            ->fillForm([
                'title' => 'Test penthouse',
                'slug' => 'test-penthouse',
                'status' => 'publish',
                'type' => 'Residential',
                'bedrooms' => 'Penthouses',
                'floors' => '15',
                'price' => '1',
                'unit_size' => '3,000 Sq Ft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $property = Property::where('slug', 'test-penthouse')->firstOrFail();
        $this->assertSame($nextId, (int) $property->wp_id);
        $this->assertSame('', $property->address);
        $this->assertSame('', $property->project);
        $this->assertSame('', $property->content);
        $this->page('/property-item/test-penthouse/');
    }
}
