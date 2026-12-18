<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Properties\Pages\CreateProperty;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Property;
use App\Models\User;
use App\Support\Html\SafeHtml;
use App\Support\Wp\Content;
use App\Support\Wp\Excerpt;
use App\Support\Wp\Texturize;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** Admin-edited HTML is filtered on output (App\Support\Html\SafeHtml); clean HTML is left byte for byte. */
class SafeHtmlTest extends TestCase
{
    use DatabaseTransactions;

    /** Payload => what must not survive. */
    private const ATTACKS = [
        '<script>alert(1)</script>' => '<script',
        '<SCRIPT SRC=//evil.test/x.js></SCRIPT>' => 'evil.test',
        '<img src=x onerror=alert(1)>' => 'onerror',
        '<img src=x ONERROR="alert(1)">' => 'alert',
        '<svg><script>alert(1)</script></svg>' => 'alert',
        '<svg onload=alert(1)>' => 'onload',
        '<a href="javascript:alert(1)">x</a>' => 'javascript:',
        '<a href=" JaVaScRiPt:alert(1)">x</a>' => 'alert',
        "<a href=\"java\tscript:alert(1)\">x</a>" => 'alert',
        '<a href="&#106;avascript:alert(1)">x</a>' => 'avascript',
        '<a href="vbscript:msgbox(1)">x</a>' => 'vbscript',
        '<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">x</a>' => 'data:',
        '<iframe src="https://evil.test/"></iframe>' => 'evil.test',
        '<iframe src="javascript:alert(1)"></iframe>' => 'alert',
        '<iframe srcdoc="&lt;script&gt;alert(1)&lt;/script&gt;" src="https://www.youtube.com/embed/x"></iframe>' => 'srcdoc',
        '<object data="https://evil.test/x.swf"></object>' => 'evil.test',
        '<embed src="https://evil.test/x.swf">' => 'evil.test',
        '<base href="https://evil.test/">' => 'evil.test',
        '<meta http-equiv="refresh" content="0;url=https://evil.test/">' => 'evil.test',
        '<link rel="stylesheet" href="https://evil.test/x.css">' => 'evil.test',
        '<style>body{background:url(https://evil.test/)}</style>' => 'evil.test',
        '<form action="https://evil.test/"><input name=p></form>' => 'evil.test',
        '<button formaction="javascript:alert(1)">x</button>' => 'formaction',
        '<div style="background:url(javascript:alert(1))">x</div>' => 'javascript',
        '<div style="width:expression(alert(1))">x</div>' => 'expression',
        '<template><script>alert(1)</script></template>' => 'alert',
        '<details open ontoggle=alert(1)>' => 'ontoggle',
        '<math><a xlink:href="javascript:alert(1)">x</a></math>' => 'javascript',
        '<svg><a href="javascript:alert(1)"><text>x</text></a></svg>' => 'javascript',
        '<svg><animate attributeName="href" to="javascript:alert(1)"/></svg>' => 'javascript',
        '<img srcset="x.jpg 1x, javascript:alert(1) 2x">' => 'javascript',
        '<p>text</p><scr<script>ipt>alert(1)</script>' => '<scr<script',
        '<noscript><p title="</noscript><img src=x onerror=alert(1)>">' => 'onerror',
        '"><img src=x onerror=alert(1)>' => 'onerror',
    ];

    public function test_attacks_are_removed(): void
    {
        foreach (self::ATTACKS as $payload => $forbidden) {
            $clean = SafeHtml::clean('<p>before</p>'.$payload.'<p>after</p>');
            $this->assertStringNotContainsStringIgnoringCase($forbidden, $clean, $payload);
            $this->assertStringContainsString('<p>before</p>', $clean, $payload);
        }
    }

    public function test_safe_html_is_returned_byte_for_byte(): void
    {
        foreach ([
            '', 'plain text', 'Fish &amp; chips', "<p>Hello <strong>world</strong> &#8211; it&#8217;s fine</p>\n",
            '<p class="has-text-align-center"><a href="https://lahoresky.test/x/" target="_blank" rel="noopener">link</a><br></p>',
            '<figure class="wp-block-image size-large"><img decoding="async" width="1024" height="683" src="/wp-content/uploads/2024/01/a.jpg" alt="" class="wp-image-5" srcset="/a-300x200.jpg 300w, /a.jpg 1024w" sizes="(max-width: 1024px) 100vw, 1024px" /></figure>',
            '<ul><li>One<li>Two</ul>', // unclosed tags stay exactly as typed
            '<a href="mailto:x@example.test">mail</a> <a href="tel:+100">call</a> <a href="#top">top</a>',
            '<img src="data:image/png;base64,iVBORw0KGgo=" alt="dot">',
            '<p style="text-align:center;color:#c00">styled</p>',
            '<iframe loading="lazy" src="https://www.youtube.com/embed/abc?feature=oembed" allowfullscreen></iframe>',
            '<iframe src="https://www.google.com/maps/embed?pb=x" width="600"></iframe>',
            '<!-- wp:paragraph --><p>block</p><!-- /wp:paragraph -->',
            '<svg viewBox="0 0 10 10"><path d="M0 0h10"></path></svg>',
            '<p>a < b and online text with onclick= written as text</p>',
        ] as $html) {
            $this->assertSame($html, SafeHtml::clean($html));
        }
    }

    public function test_only_https_maps_and_video_iframes_stay(): void
    {
        foreach (['http://www.youtube.com/embed/x', 'https://www.google.com/search?q=x', 'https://youtube.com.evil.test/embed/x',
            '//www.youtube.com/embed/x', 'https://evil.test/?https://www.youtube.com/'] as $src) {
            $this->assertStringNotContainsString('<iframe', SafeHtml::clean('<iframe src="'.$src.'"></iframe>'), $src);
        }
    }

    /** Every imported post, property and page renders exactly as before (content, title, excerpt). */
    public function test_existing_content_is_unchanged(): void
    {
        $content = app(Content::class);
        $count = 0;
        foreach ([Post::class, Property::class, Page::class] as $class) {
            foreach ($class::query()->get() as $model) {
                $wp = $model->wp();
                foreach ([$content->render((string) $wp->post_content), Texturize::apply((string) $wp->post_title), Excerpt::render($wp, '/x/')] as $html) {
                    $this->assertSame($html, SafeHtml::clean($html), class_basename($class).' '.$model->id);
                    $count++;
                }
            }
        }
        $this->assertGreaterThan(100, $count);
    }

    /** End to end: script typed into the admin (raw "Block HTML" and a rich paragraph) never reaches the page. */
    public function test_script_entered_in_the_admin_does_not_reach_the_site(): void
    {
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create(['password' => Str::random(32)]);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();
        $this->actingAs($admin);
        $category = Category::where('slug', 'apartments')->firstOrFail();

        Livewire::test(CreatePost::class)->fillForm([
            'title' => 'Safe <img src=x onerror=alert(11)> title',
            'slug' => 'safe-html-test-post',
            'status' => 'publish',
            'comment_status' => 'open',
            'categories' => [$category->id],
            'excerpt' => 'Excerpt <script>alert(12)</script> text',
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => '<p>Visible paragraph <a href="javascript:alert(13)">link</a></p>']],
                ['type' => 'html', 'data' => ['html' => '<div class="kept">Kept box</div><script>alert(14)</script><img src="x" onerror="alert(15)">']],
            ],
        ])->call('create')->assertHasNoFormErrors();

        Livewire::test(CreateProperty::class)->fillForm([
            'title' => 'Safe property',
            'slug' => 'safe-html-test-property',
            'status' => 'publish',
            'comment_status' => 'closed',
            'blocks' => [['type' => 'html', 'data' => ['html' => '<p>Property text</p><iframe src="https://evil.test/"></iframe><svg onload="alert(16)"></svg>']]],
        ])->call('create')->assertHasNoFormErrors();

        foreach (['/safe-html-test-post/' => ['Visible paragraph', 'Kept box', '<div class="kept">'],
            '/category/apartments/' => ['Safe '], '/blogs/' => ['Safe '],
            '/property-item/safe-html-test-property/' => ['Property text']] as $url => $expected) {
            $this->app->forgetScopedInstances();
            $html = $this->get($url)->assertOk()->getContent();
            foreach ($expected as $text) {
                $this->assertStringContainsString($text, $html, $url);
            }
            // Escaped text (&lt;img …&gt;) is harmless; markup carrying a payload is not.
            $this->assertDoesNotMatchRegularExpression('/<[^<>]*(alert\(1[1-6]\)|evil\.test|javascript:)/i', $html, $url);
            $this->assertDoesNotMatchRegularExpression('/<script[^>]*>[^<]*alert\(1[1-6]\)/i', $html, $url);
        }
    }
}
