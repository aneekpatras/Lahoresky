<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Sliders\Pages\CreateSlider;
use App\Filament\Resources\Sliders\Pages\EditSlider;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Slider;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\Site\WpIds;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Step 7 group A: sliders, testimonials, categories. Imported database, rolled back after each test. */
class AdminGroupATest extends TestCase
{
    use DatabaseTransactions;

    private const PAGES = ['/', '/about-us/', '/lahore-sky-live/', '/blogs/', '/category/apartments/', '/category/construction-projects/under-construction-projects/'];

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
        $this->app->forgetScopedInstances();
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), "GET $url");

        return $response->getContent();
    }

    private function pages(): array
    {
        return array_map(fn ($u) => $this->page($u), array_combine(self::PAGES, self::PAGES));
    }

    private function rows(string $model): array
    {
        return $model::orderBy('id')->get()->map(fn ($m) => array_diff_key($m->getAttributes(), ['updated_at' => 1]))->all();
    }

    public function test_saving_every_untouched_slider_testimonial_and_category_changes_nothing(): void
    {
        $html = $this->pages();
        $before = [Slider::class => $this->rows(Slider::class), Testimonial::class => $this->rows(Testimonial::class),
            Category::class => $this->rows(Category::class)];
        $pivots = \DB::table('categorizables')->orderBy('category_id')->orderBy('categorizable_type')->orderBy('categorizable_id')->get()->all();

        foreach ([[Slider::class, EditSlider::class], [Testimonial::class, EditTestimonial::class], [Category::class, EditCategory::class]] as [$model, $page]) {
            foreach ($model::all() as $record) {
                Livewire::test($page, ['record' => $record->getRouteKey()])->call('save')->assertHasNoFormErrors();
            }
            $this->assertSame($before[$model], $this->rows($model), class_basename($model).' rows changed');
        }
        $this->assertEquals($pivots, \DB::table('categorizables')->orderBy('category_id')->orderBy('categorizable_type')->orderBy('categorizable_id')->get()->all());
        $this->assertSame($html, $this->pages());
    }

    public function test_a_new_slider_is_shown_first_on_its_page(): void
    {
        $media = Media::where('mime_type', 'like', 'image/%')->orderByDesc('wp_id')->firstOrFail();
        $nextId = WpIds::nextPostId();
        Livewire::test(CreateSlider::class)
            ->fillForm(['title' => 'New home slide', 'page_key' => 'home', 'status' => 'publish',
                'image_media_id' => $media->id, 'image_mobile_media_id' => $media->id, 'link_mobile' => '/blogs/'])
            ->call('create')->assertHasNoFormErrors();

        $slide = Slider::where('title', 'New home slide')->firstOrFail();
        $this->assertSame($nextId, (int) $slide->wp_id);
        $this->assertSame('', $slide->link, 'an empty link is stored as an empty string');
        $html = $this->page('/');
        // newest first in both carousels (desktop: image only, as the theme prints it; mobile: with its link)
        $desktop = strpos($html, '<div class="swiper mySwiper desktop-slider">');
        $mobile = strpos($html, '<div class="swiper mySwiper mobile-slider">');
        $this->assertStringContainsString('<div class="swiper-slide mobile-image-slider"><img src="'.$media->url().'" /></div>', substr($html, $desktop, 300));
        $this->assertStringContainsString('<div class="swiper-slide mobile-image-slider"><a href="/blogs/"><img class="" src="'.$media->url().'" /></a></div>', substr($html, $mobile, 400));
    }

    public function test_editing_a_slider_link_and_drafting_it(): void
    {
        $slide = Slider::where('page_key', 'construction')->where('status', 'publish')->orderByDesc('published_at')->firstOrFail();
        Livewire::test(EditSlider::class, ['record' => $slide->getRouteKey()])
            ->fillForm(['link_mobile' => 'https://example.test/tour'])->call('save')->assertHasNoFormErrors();
        $this->assertStringContainsString('<a href="https://example.test/tour">', $this->page('/lahore-sky-live/'));

        Livewire::test(EditSlider::class, ['record' => $slide->getRouteKey()])
            ->fillForm(['status' => 'draft'])->call('save')->assertHasNoFormErrors();
        $this->assertStringNotContainsString('https://example.test/tour', $this->page('/lahore-sky-live/'));

        Livewire::test(EditSlider::class, ['record' => $slide->getRouteKey()])
            ->fillForm(['link_mobile' => 'javascript:alert(1)'])->call('save')->assertHasFormErrors(['link_mobile']);
    }

    public function test_testimonials_can_be_edited_and_created(): void
    {
        $t = Testimonial::orderByDesc('published_at')->firstOrFail();
        Livewire::test(EditTestimonial::class, ['record' => $t->getRouteKey()])
            ->fillForm(['client_name' => 'Edited Client', 'designation' => ''])->call('save')->assertHasNoFormErrors();
        $this->assertSame('', $t->refresh()->designation);
        foreach (['/', '/about-us/'] as $url) {
            $this->assertStringContainsString('<h5>Edited Client</h5><p></p>', $this->page($url));
        }

        $nextId = WpIds::nextPostId();
        Livewire::test(CreateTestimonial::class)
            ->fillForm(['content' => 'A brand new testimonial.', 'client_name' => 'New Client', 'designation' => 'Investor', 'status' => 'publish'])
            ->call('create')->assertHasNoFormErrors();
        $new = Testimonial::where('client_name', 'New Client')->firstOrFail();
        $this->assertSame('Testimonial - '.$nextId, $new->title);
        $this->assertStringContainsString('A brand new testimonial.</p><div class="author-name"><h5>New Client</h5><p> - Investor</p>', $this->page('/'));
    }

    public function test_renaming_a_category_and_creating_a_child(): void
    {
        $cat = Category::where('slug', 'apartments')->firstOrFail();
        Livewire::test(EditCategory::class, ['record' => $cat->getRouteKey()])
            ->fillForm(['name' => 'Apartments Renamed'])->call('save')->assertHasNoFormErrors();
        $this->assertStringContainsString('Apartments Renamed', $this->page('/category/apartments/'));
        $this->assertSame('', $cat->refresh()->description);

        $nextId = WpIds::nextTermId();
        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Sub Apartments', 'slug' => 'sub-apartments', 'parent_id' => $cat->id])
            ->call('create')->assertHasNoFormErrors();
        $child = Category::where('slug', 'sub-apartments')->firstOrFail();
        $this->assertSame($nextId, (int) $child->wp_id);
        $this->assertSame(0, (int) $child->count);

        // an empty category's archive exists (no posts listed) and its child path is exact
        $this->assertStringNotContainsString('/apartment-and-its-amenities/', $this->page('/category/apartments/sub-apartments/'));
        $this->app->forgetScopedInstances();
        $this->get('/category/sub-apartments/')->assertStatus(301);
        $post = Post::where('slug', 'apartment-and-its-amenities')->firstOrFail();
        $post->categories()->attach($child->id);
        \App\Support\Site\ContentSaver::saved();
        $this->assertSame(1, (int) $child->refresh()->count);
        $this->assertStringContainsString('/apartment-and-its-amenities/', $this->page('/category/apartments/sub-apartments/'));

        // the parent may not become its own child
        Livewire::test(EditCategory::class, ['record' => $cat->getRouteKey()])
            ->fillForm(['parent_id' => $child->id])->call('save');
        $this->assertNull($cat->refresh()->parent_id);
    }

    public function test_a_category_slug_must_be_unique_and_valid(): void
    {
        $cat = Category::where('slug', 'apartments')->firstOrFail();
        Livewire::test(EditCategory::class, ['record' => $cat->getRouteKey()])
            ->fillForm(['slug' => 'flats'])->call('save')->assertHasFormErrors(['slug']);
        Livewire::test(EditCategory::class, ['record' => $cat->getRouteKey()])
            ->fillForm(['slug' => 'Bad Slug'])->call('save')->assertHasFormErrors(['slug']);
    }

    public function test_deleting_a_category_works_like_wordpress(): void
    {
        $default = Category::where('wp_id', 1)->firstOrFail();
        // an item whose only category is deleted gets the default category; children move up to the parent
        $cat = Category::where('slug', 'apartments')->firstOrFail();
        $child = Category::create(['wp_id' => WpIds::nextTermId(), 'parent_id' => $cat->id, 'name' => 'Child', 'slug' => 'child-x', 'description' => '', 'count' => 0]);
        $only = Post::whereHas('categories', fn ($q) => $q->where('categories.id', $cat->id))->get()
            ->first(fn (Post $p) => $p->categories()->count() === 1);
        $this->assertNotNull($only, 'fixture: a post whose only category is "apartments"');

        Livewire::test(ListCategories::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($cat))
            ->assertHasNoErrors();

        $this->assertNull(Category::find($cat->id));
        $this->assertSame($cat->parent_id, $child->refresh()->parent_id);
        $this->assertSame([$default->id], $only->categories()->pluck('categories.id')->all());
        $this->assertGreaterThan(0, (int) $default->refresh()->count);
        $this->app->forgetScopedInstances();
        $this->get('/category/apartments/')->assertNotFound();

        // the default category can't be deleted
        Livewire::test(ListCategories::class)->assertActionHidden(TestAction::make(DeleteAction::class)->table($default));
    }
}
