<?php

namespace Tests\Feature;

use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\RelationManagers\ItemsRelationManager;
use App\Models\Category;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use App\Support\Site\MediaUploader;
use App\Support\Site\WpIds;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Step 7 group B: menus and the media library. Database rolled back; uploads go to a temporary folder. */
class AdminGroupBTest extends TestCase
{
    use DatabaseTransactions;

    private const PAGES = ['/', '/about-us/', '/blogs/', '/lahore-sky-project/', '/apartment-and-its-amenities/'];

    private string $uploads;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create(['password' => Str::random(32)]);
        $admin->role = User::ROLE_ADMIN;
        $admin->app_authentication_secret = (new Google2FA)->generateSecretKey();
        $admin->save();
        $this->actingAs($admin);
        $this->uploads = storage_path('framework/testing/uploads-'.Str::random(8));
        config(['site.uploads.path' => $this->uploads]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->uploads);
        parent::tearDown();
    }

    private function page(string $url): string
    {
        $this->app->forgetScopedInstances();
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), "GET $url");

        return $response->getContent();
    }

    private function site(string $path): string
    {
        return rtrim(config('app.url'), '/').$path;
    }

    private function pages(): array
    {
        return array_map(fn ($u) => $this->page($u), array_combine(self::PAGES, self::PAGES));
    }

    private function items(Menu $menu)
    {
        return Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $menu, 'pageClass' => EditMenu::class]);
    }

    private function rows(string $model, ?callable $scope = null): array
    {
        return $model::query()->when($scope, $scope)->orderBy('id')->get()
            ->map(fn ($m) => array_diff_key($m->getAttributes(), ['updated_at' => 1]))->all();
    }

    // ---------------------------------------------------------------- menus

    public function test_saving_every_untouched_menu_and_menu_item_changes_nothing(): void
    {
        $html = $this->pages();
        $menus = $this->rows(Menu::class);
        $items = $this->rows(MenuItem::class);
        foreach (Menu::all() as $menu) {
            Livewire::test(EditMenu::class, ['record' => $menu->getRouteKey()])->call('save')->assertHasNoFormErrors();
            $component = $this->items($menu);
            foreach ($menu->items as $item) {
                $component->callAction(TestAction::make(EditAction::class)->table($item))->assertHasNoFormErrors();
            }
        }
        $this->assertSame($menus, $this->rows(Menu::class));
        $this->assertSame($items, $this->rows(MenuItem::class));
        $this->assertSame($html, $this->pages());
    }

    public function test_adding_nesting_and_reordering_menu_items(): void
    {
        $menu = Menu::where('slug', 'quicklinks')->firstOrFail();
        $page = Page::where('slug', 'why-choose-us')->firstOrFail();
        $nextId = WpIds::nextPostId();

        // add: a page link (label from the page title) and a custom link
        $this->items($menu)->callAction(TestAction::make(CreateAction::class)->table(), ['kind' => 'page', 'object_wp_id' => $page->wp_id, 'title' => '', 'parent_wp_id' => 0])
            ->assertHasNoFormErrors();
        $this->items($menu)->callAction(TestAction::make(CreateAction::class)->table(), ['kind' => 'custom', 'url' => 'https://example.test/', 'title' => 'Partner', 'new_tab' => true, 'parent_wp_id' => $nextId])
            ->assertHasNoFormErrors();
        $pageItem = MenuItem::where('wp_id', $nextId)->firstOrFail();
        $custom = MenuItem::where('menu_id', $menu->id)->orderByDesc('position')->firstOrFail();
        $this->assertSame(['post_type', 'page', (int) $page->wp_id, '', [''], 'publish'], [$pageItem->type, $pageItem->object, (int) $pageItem->object_wp_id, $pageItem->url, $pageItem->classes, $pageItem->status]);
        $this->assertSame(['custom', 'custom', (int) $custom->wp_id, '_blank', $nextId], [$custom->type, $custom->object, (int) $custom->object_wp_id, $custom->target, (int) $custom->parent_wp_id]);

        $html = $this->page('/');
        $this->assertStringContainsString('<li id="menu-item-'.$nextId.'" class="menu-item menu-item-type-post_type menu-item-object-page menu-item-has-children menu-item-'.$nextId.'"><a href="'.$this->site('/why-choose-us/').'">'.$page->title.'</a>', $html);
        $this->assertStringContainsString('<li id="menu-item-'.$custom->wp_id.'" class="menu-item menu-item-type-custom menu-item-object-custom menu-item-'.$custom->wp_id.'"><a target="_blank" href="https://example.test/">Partner</a></li>', $html);

        // reorder: the new page item moves to the top of the menu
        $order = MenuItem::where('menu_id', $menu->id)->orderBy('position')->pluck('id')->all();
        $order = array_merge([$pageItem->id], array_values(array_diff($order, [$pageItem->id])));
        $this->items($menu)->call('reorderTable', array_map('strval', $order))->assertHasNoErrors();
        $this->assertSame(1, (int) $pageItem->refresh()->position);
        $quick = $this->page('/');
        $start = strpos($quick, 'id="menu-quicklinks"');
        $this->assertNotFalse($start);
        $this->assertMatchesRegularExpression('/^[^<]*<li id="menu-item-'.$nextId.'"/', substr($quick, strpos($quick, '>', $start) + 1, 200));

        // an item can't become its own child; deleting a parent moves its children up
        $this->items($menu)->callAction(TestAction::make(EditAction::class)->table($pageItem), ['parent_wp_id' => $custom->wp_id]);
        $this->assertSame(0, (int) $pageItem->refresh()->parent_wp_id);
        $this->items($menu)->callAction(TestAction::make(DeleteAction::class)->table($pageItem));
        $this->assertNull(MenuItem::find($pageItem->id));
        $this->assertSame(0, (int) $custom->refresh()->parent_wp_id);
    }

    public function test_menu_links_to_categories_use_the_full_path_and_bad_urls_are_refused(): void
    {
        $menu = Menu::where('slug', 'quicklinks')->firstOrFail();
        $child = Category::where('slug', 'under-construction-projects')->firstOrFail();
        $this->items($menu)->callAction(TestAction::make(CreateAction::class)->table(), ['kind' => 'category', 'object_wp_id' => $child->wp_id, 'title' => '', 'parent_wp_id' => 0])
            ->assertHasNoFormErrors();
        $this->assertStringContainsString('menu-item-type-taxonomy menu-item-object-category', $this->page('/'));
        $this->assertStringContainsString('<a href="'.$this->site('/category/construction-projects/under-construction-projects/').'">'.$child->name.'</a>', $this->page('/'));

        $this->items($menu)->callAction(TestAction::make(CreateAction::class)->table(), ['kind' => 'custom', 'url' => 'javascript:alert(1)', 'title' => 'X', 'parent_wp_id' => 0])
            ->assertHasFormErrors(['url']);
    }

    // ---------------------------------------------------------------- media

    private function upload(UploadedFile $file, array $extra = [])
    {
        return Livewire::test(CreateMedia::class)->fillForm(['upload' => $file] + $extra)->call('create');
    }

    public function test_uploading_an_image_creates_the_wordpress_sizes(): void
    {
        $nextId = WpIds::nextPostId();
        $this->upload(UploadedFile::fake()->image('Tower View.JPG', 2000, 1200), ['alt' => 'The tower'])->assertHasNoFormErrors();

        $m = Media::where('wp_id', $nextId)->firstOrFail();
        $this->assertMatchesRegularExpression('~^'.now()->format('Y/m').'/tower-view-[a-z0-9]{6}\.jpg$~', $m->file);
        $this->assertSame(['image/jpeg', 2000, 1200, $m->file, 'The tower', 'Tower View'], [$m->mime_type, (int) $m->width, (int) $m->height, $m->metadata_file, $m->alt, $m->title]);
        $this->assertSame(['medium', 'large', 'thumbnail', 'medium_large', '1536x1536'], array_column($m->sizes, 'name'));
        $this->assertSame([[300, 180], [1024, 614], [150, 150], [768, 461], [1536, 922]], array_map(fn ($s) => [$s['width'], $s['height']], $m->sizes));
        $stem = pathinfo($m->file, PATHINFO_FILENAME);
        $this->assertSame($stem.'-150x150.jpg', $m->sizes[2]['file']);
        foreach (array_merge([basename($m->file)], array_column($m->sizes, 'file')) as $file) {
            $path = $this->uploads.'/'.dirname($m->file).'/'.$file;
            $this->assertFileExists($path);
            $this->assertSame(IMAGETYPE_JPEG, getimagesize($path)[2]);
        }
        $this->assertSame(url('/wp-content/uploads/'.$m->file), $m->url());
    }

    public function test_only_real_images_within_the_limits_are_accepted(): void
    {
        $count = Media::count();
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->upload($svg)->assertHasFormErrors(['upload']);
        $php = UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "x"; ?>');
        $this->upload($php)->assertHasFormErrors(['upload']);
        $this->upload(UploadedFile::fake()->image('huge.png', 100, 100)->size(config('site.uploads.max_kb') + 1))->assertHasFormErrors(['upload']);
        $this->assertSame($count, Media::count());
        $this->assertDirectoryDoesNotExist($this->uploads.'/'.now()->format('Y/m'));
    }

    public function test_an_image_with_code_appended_is_re_encoded_and_named_by_its_real_type(): void
    {
        $png = UploadedFile::fake()->image('x.png', 400, 300);
        $tmp = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($tmp, file_get_contents($png->getRealPath()).'<?php system($_GET["c"]); ?>');
        $m = MediaUploader::store($tmp, 'evil.php.png');
        @unlink($tmp);
        $this->assertMatchesRegularExpression('~/evil-php-[a-z0-9]{6}\.png$~', $m->file);
        $this->assertStringNotContainsString('<?php', (string) file_get_contents($this->uploads.'/'.$m->file));
        $this->assertSame(['medium', 'thumbnail'], array_column($m->sizes, 'name'));
    }

    public function test_media_alt_and_title_edits_and_untouched_saves(): void
    {
        $html = $this->pages();
        $sample = Media::orderBy('id')->get()->filter(fn ($m, $i) => $i % 31 === 0)->values();
        $before = $this->rows(Media::class);
        foreach ($sample as $m) {
            Livewire::test(EditMedia::class, ['record' => $m->getRouteKey()])->call('save')->assertHasNoFormErrors();
        }
        $this->assertSame($before, $this->rows(Media::class), 'untouched media saves changed rows');
        $this->assertSame($html, $this->pages());

        $m = $sample->first();
        Livewire::test(EditMedia::class, ['record' => $m->getRouteKey()])->fillForm(['alt' => 'New alt', 'title' => ''])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['New alt', ''], [$m->refresh()->alt, $m->title]);
    }

    public function test_a_file_in_use_cannot_be_deleted_and_an_unused_one_is_removed_with_its_sizes(): void
    {
        $used = Media::where('wp_id', 1987)->firstOrFail(); // a slider image
        Livewire::test(ListMedia::class)->callAction(TestAction::make(DeleteAction::class)->table($used))->assertNotified('This file is in use and was not deleted');
        $this->assertNotNull(Media::find($used->id));

        $this->upload(UploadedFile::fake()->image('spare.webp', 800, 600))->assertHasNoFormErrors();
        $spare = Media::orderByDesc('id')->firstOrFail();
        $files = array_map(fn ($f) => $this->uploads.'/'.dirname($spare->file).'/'.$f, array_merge([basename($spare->file)], array_column($spare->sizes, 'file')));
        foreach ($files as $f) {
            $this->assertFileExists($f);
        }
        Livewire::test(ListMedia::class)->callAction(TestAction::make(DeleteAction::class)->table($spare))->assertHasNoErrors();
        $this->assertNull(Media::find($spare->id));
        foreach ($files as $f) {
            $this->assertFileDoesNotExist($f);
        }
    }
}
