<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\User;
use App\Support\Site\PageSectionSeeds;
use App\Support\Site\PageSections;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Step 7.3 batch 1: editable sections of lahore-sky-project, it-park and hotel-appartments. Rolled back after each test. */
class PageSectionsBatch1Test extends TestCase
{
    use DatabaseTransactions;

    private const PAGES = ['lahore-sky-project' => 'lahore-sky-project', 'it-park' => 'it-park', 'hotel-appartments' => 'hotel-appartments'];

    private const CALLS = ['text' => 'text', 'attr' => 'attr', 'rich' => 'rich', 'url' => 'url', 'image' => 'url', 'video' => 'url'];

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

    protected function tearDown(): void
    {
        Livewire::flushState(); // full admin page GETs set Livewire's static "component rendered" flag
        parent::tearDown();
    }

    private function page(string $slug): string
    {
        $this->app->forgetScopedInstances();
        $response = $this->get('/'.$slug.'/');
        $this->assertSame(200, $response->getStatusCode(), "GET /$slug/");

        return $response->getContent();
    }

    private function rows(): array
    {
        return PageSection::orderBy('id')->get()->map(fn ($s) => $s->getAttributes())->all();
    }

    private function edit(string $slug): \Livewire\Features\SupportTesting\Testable
    {
        return Livewire::test(EditPage::class, ['record' => Page::where('slug', $slug)->value('id')]);
    }

    private function section(string $slug, string $key): PageSection
    {
        return PageSection::where('page_slug', $slug)->where('key', $key)->firstOrFail();
    }

    public function test_every_section_in_the_views_is_seeded_with_the_matching_type_and_is_safe(): void
    {
        foreach (self::PAGES as $slug) {
            $view = file_get_contents(resource_path('views/pages/'.$slug.'.blade.php'));
            preg_match_all("~\\\$sec->(text|attr|rich|url)\('([^']+)'\)~", $view, $m, PREG_SET_ORDER);
            $used = collect($m)->mapWithKeys(fn ($x) => [$x[2] => $x[1]]);
            $seeds = collect(PageSectionSeeds::rows($slug))->keyBy('key');
            $stored = PageSection::where('page_slug', $slug)->pluck('type', 'key');
            $this->assertCount(count($m), $used, "$slug: a key is used twice");
            $this->assertEqualsCanonicalizing($used->keys()->all(), $seeds->keys()->all(), "$slug: view and seed keys differ");
            $this->assertEqualsCanonicalizing($seeds->keys()->all(), $stored->keys()->all(), "$slug: database rows differ from the seed");
            foreach ($seeds as $key => $row) {
                $this->assertSame(self::CALLS[$row['type']], $used[$key], "$slug $key: printed with the wrong method");
                if ($row['type'] === 'rich') {
                    $this->assertNull(PageSections::richProblem($row['value']), "$slug $key");
                }
                if (in_array($row['type'], ['text', 'attr', 'rich'], true)) {
                    $this->assertNull(PageSections::contactProblem($row['value']), "$slug $key: contact data in a section");
                }
                if (in_array($row['type'], ['url', 'image', 'video'], true)) {
                    $this->assertNull(PageSections::urlProblem(PageSections::resolve($row['value'])), "$slug $key");
                }
            }
        }
    }

    public function test_saving_each_page_unchanged_keeps_rows_and_html_byte_identical(): void
    {
        $html = array_map(fn ($s) => $this->page($s), self::PAGES);
        $rows = $this->rows();
        foreach (self::PAGES as $slug) {
            $this->edit($slug)->call('save')->assertHasNoFormErrors();
        }
        $this->assertSame($rows, $this->rows());
        $this->assertSame($html, array_map(fn ($s) => $this->page($s), self::PAGES));
    }

    public function test_edits_show_on_the_page_and_text_is_escaped(): void
    {
        $heading = $this->section('it-park', 'b02.text1');
        $alt = $this->section('it-park', 'b01.img2-alt');
        $video = $this->section('lahore-sky-project', 'b02.video1');
        $this->edit('it-park')->fillForm(['s'.$heading->id => 'Tom & Jerry <script>alert(1)</script> "IT" Park',
            's'.$alt->id => 'Banner "quoted" <b>'])->call('save')->assertHasNoFormErrors();
        $html = $this->page('it-park');
        $this->assertStringContainsString('<h2>Tom &amp; Jerry &lt;script&gt;alert(1)&lt;/script&gt; "IT" Park</h2>', $html);
        $this->assertStringContainsString('alt="Banner &quot;quoted&quot; &lt;b&gt;"', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);

        $this->edit('lahore-sky-project')->fillForm(['s'.$video->id => 'https://www.youtube.com/embed/abcdefghijk'])->call('save')
            ->assertHasNoFormErrors();
        $this->assertStringContainsString('src="https://www.youtube.com/embed/abcdefghijk"', $this->page('lahore-sky-project'));
    }

    public function test_unsafe_values_are_refused(): void
    {
        $rich = PageSection::where('page_slug', 'hotel-appartments')->where('type', 'rich')->orderBy('id')->firstOrFail();
        $text = $this->section('it-park', 'b02.text2');
        $link = PageSection::where('page_slug', 'it-park')->where('type', 'url')->firstOrFail();
        $image = $this->section('it-park', 'b01.img2');
        $video = $this->section('lahore-sky-project', 'b02.video1');
        $before = $this->rows();

        $cases = [
            [$rich, 'Hello <script>alert(1)</script>'],
            [$rich, '<a href="javascript:alert(1)">x</a>'],
            [$rich, '<span onclick="alert(1)">x</span>'],
            [$rich, '<span style="background:url(x)">x</span>'],
            [$rich, '<img src=x>'],
            [$text, 'Write to someone@example.test today'],
            [$text, 'Call +00 000 0000000 now'],
            [$link, 'javascript:alert(1)'],
            [$link, 'tel:+000000000000'],
            [$link, '//evil.example.test/x'],
            [$image, 'https://evil.example.test/x.webp'],
            [$image, '/wp-content/uploads/../../.env'],
            [$image, '/wp-content/uploads/2099/01/missing.webp'],
            [$image, '/index.php'],
            [$video, 'https://evil.example.test/embed/abcdefghijk'],
            [$text, ''],
        ];
        foreach ($cases as [$s, $value]) {
            $slug = $s->page_slug;
            $this->edit($slug)->fillForm(['s'.$s->id => $value])->call('save')->assertHasFormErrors(['s'.$s->id]);
        }
        $this->assertSame($before, $this->rows());

        // allowed: safe inline HTML, a local link, an image from the media library
        $media = Media::where('file', 'like', '%.webp')->orderBy('id')->get()->first(fn ($m) => is_file(public_path('wp-content/uploads/'.$m->file)));
        $this->edit('hotel-appartments')->fillForm(['s'.$rich->id => 'New <strong>bold</strong> <a href="/it-park/">link</a>'])->call('save')
            ->assertHasNoFormErrors();
        $this->edit('it-park')->fillForm(['s'.$link->id => '/our-project/', 's'.$image->id => '/wp-content/uploads/'.$media->file])
            ->call('save')->assertHasNoFormErrors();
        $this->assertStringContainsString('New <strong>bold</strong> <a href="/it-park/">link</a>', $this->page('hotel-appartments'));
        $html = $this->page('it-park');
        $this->assertStringContainsString('href="'.wp_url('/our-project/').'"', $html);
        $this->assertStringContainsString('<img src="'.url('/wp-content/uploads/'.$media->file).'"', $html);
        $this->assertSame('{site}/our-project/', $link->fresh()->value);
    }

    public function test_seeding_again_never_overwrites_an_edit_and_the_admin_pages_load(): void
    {
        $s = $this->section('it-park', 'b02.text1');
        $s->update(['value' => 'Edited']);
        $this->assertSame(0, PageSectionSeeds::insertMissing(array_values(self::PAGES)));
        $this->assertSame('Edited', $s->fresh()->value);

        $listed = PageResource::getEloquentQuery()->pluck('slug')->all();
        $this->assertEmpty(array_diff(array_values(self::PAGES), $listed));
        $this->assertNotContains('thank-you', $listed);
        $this->assertNotContains('contact-us', $listed);
        $this->get(url(admin_path().'/pages'))->assertOk()->assertSee('Lahore Sky');
        $this->get(url(admin_path().'/pages/'.Page::where('slug', 'it-park')->value('id').'/edit'))->assertOk()
            ->assertSee('What Does the IT Park in Lahore Offers You?');
    }
}
