<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\Pages\EditPage;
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

/**
 * Shared checks for a batch of pages with editable sections (Step 7.3). PAGES: page slug => [URL path, view file].
 * Rolled back after each test.
 */
abstract class PageSectionsTestCase extends TestCase
{
    use DatabaseTransactions;

    /** @var array<string, array{0: string, 1: string}> */
    protected const PAGES = [];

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

    protected function html(string $slug): string
    {
        $this->app->forgetScopedInstances();
        $path = static::PAGES[$slug][0];
        $response = $this->get($path);
        $this->assertSame(200, $response->getStatusCode(), "GET $path");

        return $response->getContent();
    }

    protected function rows(): array
    {
        return PageSection::orderBy('id')->get()->map(fn ($s) => $s->getAttributes())->all();
    }

    protected function edit(string $slug): \Livewire\Features\SupportTesting\Testable
    {
        return Livewire::test(EditPage::class, ['record' => Page::where('slug', $slug)->value('id')]);
    }

    public function test_every_section_in_the_views_is_seeded_with_the_matching_type_and_is_safe(): void
    {
        foreach (static::PAGES as $slug => [, $viewFile]) {
            $view = file_get_contents(resource_path('views/pages/'.$viewFile.'.blade.php'));
            preg_match_all("~\\\$sec->(text|attr|rich|url)\('([^']+)'\)~", $view, $m, PREG_SET_ORDER);
            $used = collect($m)->mapWithKeys(fn ($x) => [$x[2] => $x[1]]);
            $seeds = collect(PageSectionSeeds::rows($slug))->keyBy('key');
            $this->assertNotEmpty($seeds, $slug);
            $this->assertCount(count($m), $used, "$slug: a key is used twice");
            $this->assertEqualsCanonicalizing($used->keys()->all(), $seeds->keys()->all(), "$slug: view and seed keys differ");
            $this->assertEqualsCanonicalizing($seeds->keys()->all(), PageSection::where('page_slug', $slug)->pluck('key')->all(), "$slug: rows differ from the seed");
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

    public function test_admin_labels_are_the_clear_names_from_the_seed_files(): void
    {
        foreach (array_keys(static::PAGES) as $slug) {
            $seeds = collect(PageSectionSeeds::rows($slug))->keyBy('key');
            foreach (PageSection::where('page_slug', $slug)->get() as $s) {
                $this->assertSame([$seeds[$s->key]['group_label'], $seeds[$s->key]['label']], [$s->group_label, $s->label], "$slug {$s->key}");
                $this->assertMatchesRegularExpression('~^\d+\. \S~', $s->group_label, "$slug {$s->key}");
                $this->assertDoesNotMatchRegularExpression('~^(Block \d|Text$|Image$|Image alt text$)~', $s->label, "$slug {$s->key}: generic label");
            }
        }
    }

    public function test_saving_each_page_unchanged_keeps_rows_and_html_byte_identical(): void
    {
        $slugs = array_keys(static::PAGES);
        $before = array_map(fn ($s) => $this->html($s), $slugs);
        $rows = $this->rows();
        foreach ($slugs as $slug) {
            $this->edit($slug)->call('save')->assertHasNoFormErrors();
        }
        $this->assertSame($rows, $this->rows());
        $this->assertSame($before, array_map(fn ($s) => $this->html($s), $slugs));
    }

    public function test_a_text_edit_shows_escaped_and_unsafe_rich_text_is_refused(): void
    {
        foreach (array_keys(static::PAGES) as $slug) {
            $text = PageSection::where('page_slug', $slug)->where('type', 'text')->orderBy('sort')->firstOrFail();
            $this->edit($slug)->fillForm(['s'.$text->id => 'Edited <script>x</script> & "more"'])->call('save')->assertHasNoFormErrors();
            $this->assertStringContainsString('Edited &lt;script&gt;x&lt;/script&gt; &amp; "more"', $this->html($slug), $slug);
            if ($rich = PageSection::where('page_slug', $slug)->where('type', 'rich')->first()) {
                $this->edit($slug)->fillForm(['s'.$rich->id => '<span onclick="x()">y</span>'])->call('save')->assertHasFormErrors(['s'.$rich->id]);
            }
            if ($image = PageSection::where('page_slug', $slug)->where('type', 'image')->first()) {
                $this->edit($slug)->fillForm(['s'.$image->id => 'https://evil.example.test/x.webp'])->call('save')->assertHasFormErrors(['s'.$image->id]);
            }
        }
    }

    public function test_a_page_rendered_before_its_first_fill_shows_the_sections_after_it(): void
    {
        $slug = array_key_first(static::PAGES);
        $before = $this->html($slug);
        PageSection::where('page_slug', $slug)->get()->each->delete(); // through the model, as an admin would
        $this->assertNotSame($before, $this->html($slug)); // now cached without sections
        \DB::table('page_sections')->where('page_slug', $slug)->delete();
        $this->assertGreaterThan(0, PageSectionSeeds::insertMissing([$slug])); // plain inserts, as in the migration
        $this->assertSame($before, $this->html($slug));
    }

    public function test_reseeding_keeps_edits_and_the_edit_pages_load(): void
    {
        $slugs = array_keys(static::PAGES);
        $s = PageSection::whereIn('page_slug', $slugs)->orderBy('id')->firstOrFail();
        $s->update(['value' => 'Edited']);
        $this->assertSame(0, PageSectionSeeds::insertMissing($slugs));
        $this->assertSame('Edited', $s->fresh()->value);
        foreach ($slugs as $slug) {
            $this->get(url(admin_path().'/pages/'.Page::where('slug', $slug)->value('id').'/edit'))->assertOk();
        }
    }
}
