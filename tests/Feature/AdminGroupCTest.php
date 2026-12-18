<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Comments\Pages\ListComments;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Models\Comment;
use App\Models\Lead;
use App\Models\Option;
use App\Models\Post;
use App\Models\User;
use App\Support\Site\LeadCsv;
use App\Support\Site\SiteContent;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Step 7 group C: comment moderation and display, leads (read only, CSV), site settings. Rolled back after each test. */
class AdminGroupCTest extends TestCase
{
    use DatabaseTransactions;

    private const PAGES = ['/', '/about-us/', '/blogs/', '/contact-us/'];

    private Post $post;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create(['password' => Str::random(32)]);
        $admin->role = User::ROLE_ADMIN;
        $admin->app_authentication_secret = (new Google2FA)->generateSecretKey();
        $admin->save();
        $this->actingAs($admin);
        $this->post = Post::published()->where('comment_status', 'open')->orderBy('id')->firstOrFail();
        $this->url = app(SiteContent::class)->permalink($this->post->wp());
    }

    protected function tearDown(): void
    {
        // full admin page GETs leave Livewire's static "a component rendered" flag set for the next test's requests
        Livewire::flushState();
        parent::tearDown();
    }

    private function page(string $url): string
    {
        $this->app->forgetScopedInstances();
        $this->flushSession(); // the "awaiting moderation" notice is shown once, right after posting
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), "GET $url");

        return $response->getContent();
    }

    private function comment(array $attributes = []): Comment
    {
        return Comment::create($attributes + ['commentable_type' => 'post', 'commentable_id' => $this->post->id,
            'author_name' => 'Visitor', 'author_email' => 'visitor@example.test', 'author_url' => '',
            'content' => 'Nice update', 'status' => 'approved', 'ip' => '127.0.0.1', 'user_agent' => 'test']);
    }

    private function postComment(array $fields): \Illuminate\Testing\TestResponse
    {
        RateLimiter::clear('comment-flood:127.0.0.1');

        $shown = [\App\Support\Site\CommentGuard::sessionKey($this->post->wp_id) => now()->subMinute()->getTimestamp()];

        return $this->withSession($shown)->withHeader('Origin', url('/'))->post('/wp-comments-post.php', $fields + [
            'comment_post_ID' => $this->post->wp_id, 'author' => 'Visitor', 'email' => 'visitor@example.test', 'url' => '']);
    }

    public function test_a_comment_stays_hidden_until_approved_and_the_page_is_unchanged_after_delete(): void
    {
        $before = $this->page($this->url);
        $this->assertStringNotContainsString('comment-list', $before);

        $this->postComment(['comment' => 'First "question" here'])->assertRedirect($this->url.'#respond');
        $comment = Comment::latest('id')->firstOrFail();
        $this->assertSame('pending', $comment->status);
        $this->assertSame($before, $this->page($this->url), 'a pending comment must not show');

        Livewire::test(ListComments::class)->callAction(TestAction::make('spam')->table($comment));
        $this->assertSame('spam', $comment->fresh()->status);
        $this->assertSame($before, $this->page($this->url), 'a spam comment must not show');

        Livewire::test(ListComments::class)->callAction(TestAction::make('approve')->table($comment));
        $this->assertSame('approved', $comment->fresh()->status);
        $html = $this->page($this->url);
        $this->assertStringContainsString('<h2 class="comments-title">1 thought on &ldquo;', $html);
        $this->assertStringContainsString('<li id="comment-'.$comment->id.'" class="comment even thread-even depth-1">', $html);
        $this->assertStringContainsString('<div class="comments-comment">First &#8220;question&#8221; here</div>', $html);
        $this->assertStringContainsString('<span class="comments-author-name">Visitor</span>', $html);
        $this->assertStringContainsString("<img alt='' src='".url('/images/comment-avatar.svg')."' class='avatar avatar-50 photo'", $html);
        $this->assertStringNotContainsString('gravatar', $html);
        $this->assertStringContainsString('<div id="respond" class="comment-respond">', $html);

        Livewire::test(ListComments::class)->callAction(TestAction::make('unapprove')->table($comment));
        $this->assertSame($before, $this->page($this->url));

        Livewire::test(ListComments::class)->callAction(TestAction::make(DeleteAction::class)->table($comment));
        $this->assertNull(Comment::find($comment->id));
        $this->assertSame($before, $this->page($this->url));
    }

    public function test_visitor_text_name_and_website_are_escaped(): void
    {
        $this->comment(['author_name' => '<b>Bob</b>', 'author_url' => 'javascript:alert(1)',
            'content' => "<script>alert(1)</script>\n\nSecond <img src=x onerror=alert(1)> line\nnext"]);
        $html = $this->page($this->url);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('javascript:alert', $html);
        $this->assertStringContainsString('<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>', $html);
        $this->assertStringContainsString("line<br />\nnext</p>", $html);
        $this->assertStringContainsString('<cite itemprop="name" class="fn">&lt;b&gt;Bob&lt;/b&gt;</cite>', $html);
    }

    public function test_replies_are_threaded_and_the_no_javascript_reply_form_works(): void
    {
        $parent = $this->comment(['author_url' => 'https://example.test/']);
        $form = $this->page($this->url.'?replytocom='.$parent->id);
        $this->assertStringContainsString("id='comment_parent' value='".$parent->id."'", $form);
        $this->assertStringContainsString('Leave a Reply to <a href="#comment-'.$parent->id.'">Visitor</a>', $form);
        $this->assertStringContainsString('<a href="https://example.test/" class="url" rel="ugc external nofollow">Visitor</a>', $form);
        $this->assertStringContainsString('?replytocom='.$parent->id.'#respond"', $form);

        // a pending or foreign comment cannot be answered
        $pending = $this->comment(['status' => 'pending', 'content' => 'Wait']);
        $this->assertStringContainsString("id='comment_parent' value='0'", $this->page($this->url.'?replytocom='.$pending->id));

        $this->postComment(['comment' => 'A reply', 'comment_parent' => $parent->id]);
        $reply = Comment::latest('id')->firstOrFail();
        $this->assertSame($parent->id, $reply->parent_id);
        $reply->update(['status' => 'approved']);

        $html = $this->page($this->url);
        $this->assertStringContainsString('<h2 class="comments-title">2 thoughts on', $html);
        $this->assertStringContainsString('<li id="comment-'.$parent->id.'" class="comment even thread-even depth-1 parent">', $html);
        $this->assertStringContainsString('<ul class="children">', $html);
        $this->assertStringContainsString('<li id="comment-'.$reply->id.'" class="comment odd alt depth-2">', $html);
        $this->assertStringNotContainsString('>Wait<', $html);
    }

    public function test_replies_below_the_max_depth_are_listed_at_the_last_level(): void
    {
        $ids = [];
        $parent = null;
        foreach (range(1, 6) as $i) {
            $parent = $this->comment(['parent_id' => $parent?->id, 'content' => 'Level '.$i]);
            $ids[] = $parent->id;
        }
        $html = $this->page($this->url);
        $this->assertStringContainsString('<h2 class="comments-title">6 thoughts on', $html);
        $this->assertMatchesRegularExpression('~<li id="comment-'.$ids[4].'" class="comment [a-z ]+ depth-5">~', $html);
        $this->assertMatchesRegularExpression('~<li id="comment-'.$ids[5].'" class="comment [a-z ]+ depth-5">~', $html);
        $this->assertStringContainsString('Level 6', $html);
        $this->assertStringNotContainsString('replytocom='.$ids[4].'#', $html);
    }

    public function test_closed_comments_keep_approved_ones_visible_without_a_form(): void
    {
        $this->comment();
        $this->post->update(['comment_status' => 'closed']);
        $html = $this->page($this->url);
        $this->assertStringContainsString('<p class="no-comments">Comments are closed.</p>', $html);
        $this->assertStringNotContainsString('id="respond"', $html);
        $this->assertStringNotContainsString('comment-reply-link', $html);
    }

    public function test_leads_are_read_only_with_filters_and_a_safe_csv_export(): void
    {
        $base = ['email' => 'lead@example.test', 'webhook_status' => 'sent', 'webhook_attempts' => 1];
        $a = Lead::create($base + ['form' => 'contact', 'name' => '=HYPERLINK("x")', 'message' => "Two\nlines"]);
        $b = Lead::create($base + ['form' => 'schedule_visit', 'name' => 'Visit Person', 'webhook_status' => 'failed']);

        $this->assertFalse(LeadResource::canCreate());
        $this->assertFalse(LeadResource::canEdit($a));
        $this->assertFalse(LeadResource::canDelete($a));
        $this->assertSame(['index'], array_keys(LeadResource::getPages()));

        Livewire::test(ListLeads::class)->assertCanSeeTableRecords([$a, $b])
            ->filterTable('form', 'schedule_visit')->assertCanSeeTableRecords([$b])->assertCanNotSeeTableRecords([$a])
            ->filterTable('form', null)->filterTable('webhook_status', 'failed')->assertCanNotSeeTableRecords([$a])
            ->callAction('export')->assertFileDownloaded();

        $out = fopen('php://memory', 'w+');
        LeadCsv::write(Lead::whereKey([$a->id, $b->id])->orderBy('id'), $out);
        rewind($out);
        $csv = stream_get_contents($out);
        $this->assertStringStartsWith("\xEF\xBB\xBFID,", $csv);
        $this->assertStringContainsString("\"'=HYPERLINK(\"\"x\"\")\"", $csv);
        $this->assertStringContainsString("\"Two\nlines\"", $csv);
        $this->assertStringNotContainsString('127.0.0.1', $csv);
    }

    public function test_settings_save_unchanged_is_byte_identical_and_only_whitelisted_keys_change(): void
    {
        $rows = fn () => Option::orderBy('id')->get()->map(fn ($o) => $o->getAttributes())->all();
        $pages = fn () => array_map(fn ($u) => $this->page($u), self::PAGES);
        $beforeRows = $rows();
        $beforeHtml = $pages();

        Livewire::test(SiteSettings::class)->call('save')->assertHasNoFormErrors();
        $this->assertSame($beforeRows, $rows());
        $this->assertSame($beforeHtml, $pages());

        // keys outside the whitelist are ignored
        $this->assertSame(0, SiteSettings::store(['date_format' => 'Y', 'page_on_front' => '1', 'admin_email' => 'x']));
        $this->assertSame($beforeRows, $rows());

        Livewire::test(SiteSettings::class)->fillForm(['facebook_link' => 'javascript:alert(1)'])->call('save')
            ->assertHasFormErrors(['facebook_link']);
        Livewire::test(SiteSettings::class)->fillForm(['live_video' => 'bad id'])->call('save')->assertHasFormErrors(['live_video']);

        Livewire::test(SiteSettings::class)->fillForm(['facebook_link' => 'https://www.facebook.com/example-test'])->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('https://www.facebook.com/example-test', Option::where('key', 'facebook_link')->value('value'));
        $this->assertStringContainsString('href="https://www.facebook.com/example-test"', $this->page('/'));
    }

    public function test_admin_pages_load(): void
    {
        $this->comment();
        foreach (['comments', 'leads', 'site-settings'] as $path) {
            $this->get(url(admin_path().'/'.$path))->assertOk();
        }
    }
}
