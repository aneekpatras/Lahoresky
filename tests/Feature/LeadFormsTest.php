<?php

namespace Tests\Feature;

use App\Jobs\PushLeadToWebhook;
use App\Jobs\SendLeadNotifications;
use App\Mail\LeadReceived;
use App\Mail\LeadThankYou;
use App\Models\Comment;
use App\Models\Lead;
use App\Models\Post;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Lead forms and comments. Every test runs in a rolled-back transaction; mail, queue and HTTP are faked and stray
 * HTTP requests are blocked, so nothing ever reaches a real inbox or the real CRM webhook.
 */
class LeadFormsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'site.leads.webhook_url' => 'https://crm.example.test/hook',
            'site.leads.property_webhook_url' => 'https://crm.example.test/property-hook',
            'site.leads.webhook_enabled' => true,
            'site.leads.notify_to' => ['sales@example.test'],
            'site.recaptcha.secret_key' => '',
        ]);
        RateLimiter::clear('comment-flood:127.0.0.1');
    }

    private function lead(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->withHeader('Accept', 'application/json')->post('/leads/submit', $data + [
            'action' => 'send_form_email', 'form' => 'contact', 'name' => 'Test Visitor',
            'email' => 'visitor@example.test', 'phone' => '+1 555 0100', 'message' => 'Hello',
            'page_url' => rtrim(config('app.url'), '/').'/about-us/?utm_source=test',
        ]);
    }

    public function test_a_lead_is_stored_first_and_mail_and_webhook_are_queued(): void
    {
        Queue::fake();
        $this->lead()->assertOk()->assertExactJson(['success' => true, 'data' => ['redirect' => wp_url('/thank-you/')]]);

        $lead = Lead::latest('id')->first();
        $this->assertSame('contact', $lead->form);
        $this->assertSame('visitor@example.test', $lead->email);
        $this->assertSame(['utm_source' => 'test'], $lead->utm);
        $this->assertSame('pending', $lead->webhook_status);
        Queue::assertPushed(SendLeadNotifications::class);
        Queue::assertPushed(PushLeadToWebhook::class);
    }

    public function test_validation_errors_use_the_wordpress_json_shape(): void
    {
        Queue::fake();
        $this->lead(['email' => 'not-an-email'])->assertStatus(422)->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'data' => ['error', 'errors' => ['email']]]);
        $this->lead(['name' => ''])->assertStatus(422);
        $this->lead(['phone' => '<script>'])->assertStatus(422);
        Queue::assertNothingPushed();
    }

    public function test_property_inquiry_and_schedule_visit_fields(): void
    {
        Queue::fake();
        $this->lead(['action' => 'send_property_form_email', 'form' => 'contact', 'bedrooms' => '2 bed',
            'project' => 'Lahore Sky', 'budget' => '10M', 'calltime' => 'Evening'])->assertOk();
        $p = Lead::latest('id')->first();
        $this->assertSame('property_inquiry', $p->form); // the action decides, whatever "form" says
        $this->assertSame('Evening', $p->call_time);

        $this->lead(['form' => 'schedule_visit', 'visit_date' => '2027-01-15'])->assertOk();
        $this->assertSame('2027-01-15', Lead::latest('id')->first()->visit_date->format('Y-m-d'));
        $this->lead(['form' => 'schedule_visit', 'visit_date' => '15/01/2027'])->assertStatus(422);
    }

    public function test_foreign_page_urls_are_not_stored(): void
    {
        Queue::fake();
        $this->lead(['page_url' => 'https://evil.example/phish'])->assertOk();
        $this->assertNull(Lead::latest('id')->first()->page_url);
    }

    public function test_recaptcha_is_checked_on_the_server_when_configured(): void
    {
        Queue::fake();
        config(['site.recaptcha.secret_key' => 'test-secret']);
        Http::fake(['www.google.com/recaptcha/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);
        $this->lead(['form' => 'register_interest', 'g-recaptcha-response' => 'bad'])->assertStatus(422)
            ->assertJsonPath('data.error', 'Captcha Invalid! Please check the captcha!');

        $this->lead(['form' => 'register_interest', 'g-recaptcha-response' => 'good'])->assertOk();
        $this->assertTrue(Lead::latest('id')->first()->recaptcha_passed);
    }

    public function test_lead_submissions_are_rate_limited(): void
    {
        Queue::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->lead()->assertOk();
        }
        $this->lead()->assertStatus(429)->assertJsonPath('success', false);
    }

    public function test_webhook_job_sends_the_live_payload_and_records_the_result(): void
    {
        Http::fake(['crm.example.test/*' => Http::response('ok', 200)]);
        $lead = Lead::create(['form' => 'contact', 'name' => 'A', 'email' => 'a@example.test', 'phone' => '1',
            'message' => 'Hi', 'ip' => '10.0.0.1']);
        (new PushLeadToWebhook($lead))->handle();

        Http::assertSent(fn ($r) => $r->url() === 'https://crm.example.test/hook'
            && array_keys($r->data()) === ['name', 'email', 'phone', 'website', 'message', 'ip_address']);
        $this->assertSame('sent', $lead->fresh()->webhook_status);

        $p = Lead::create(['form' => 'property_inquiry', 'name' => 'B', 'email' => 'b@example.test']);
        (new PushLeadToWebhook($p))->handle();
        Http::assertSent(fn ($r) => $r->url() === 'https://crm.example.test/property-hook'
            && array_keys($r->data()) === ['name', 'email', 'phone', 'bedrooms', 'project', 'budget', 'calltime', 'website', 'ip_address']);
    }

    public function test_webhook_failure_is_retried_and_never_loses_the_lead(): void
    {
        Http::fake(['crm.example.test/*' => Http::response('down', 500)]);
        $lead = Lead::create(['form' => 'contact', 'name' => 'A', 'email' => 'a@example.test']);
        try {
            (new PushLeadToWebhook($lead))->handle();
            $this->fail('a non-200 answer must throw so the queue retries');
        } catch (\RuntimeException) {
        }
        $this->assertSame(500, $lead->fresh()->webhook_response_code);
        (new PushLeadToWebhook($lead))->failed(null);
        $this->assertSame('failed', $lead->fresh()->webhook_status);
        $this->assertDatabaseHas('leads', ['id' => $lead->id]);

        config(['site.leads.webhook_url' => '']);
        $skip = Lead::create(['form' => 'contact', 'name' => 'C', 'email' => 'c@example.test']);
        (new PushLeadToWebhook($skip))->handle();
        $this->assertSame('skipped', $skip->fresh()->webhook_status);
    }

    /** LEADS_WEBHOOK_ENABLED not true (the default): no call at all, the lead is marked "skipped". */
    public function test_webhook_is_skipped_unless_enabled(): void
    {
        Http::fake(); // and preventStrayRequests() from setUp
        foreach ([false, null, 'true', 1] as $value) { // only the boolean true (from LEADS_WEBHOOK_ENABLED=true) enables it
            config(['site.leads.webhook_enabled' => $value]);
            $lead = Lead::create(['form' => 'contact', 'name' => 'A', 'email' => 'a@example.test']);
            $property = Lead::create(['form' => 'property_inquiry', 'name' => 'B', 'email' => 'b@example.test']);
            (new PushLeadToWebhook($lead))->handle();
            (new PushLeadToWebhook($property))->handle();
            $this->assertSame('skipped', $lead->fresh()->webhook_status, var_export($value, true));
            $this->assertSame('skipped', $property->fresh()->webhook_status);
            $this->assertSame(0, (int) $lead->fresh()->webhook_attempts);
        }
        Http::assertNothingSent();

        Http::fake(['crm.example.test/*' => Http::response('ok', 200)]);
        config(['site.leads.webhook_enabled' => true]);
        $lead = Lead::create(['form' => 'contact', 'name' => 'A', 'email' => 'a@example.test']);
        (new PushLeadToWebhook($lead))->handle();
        $this->assertSame('sent', $lead->fresh()->webhook_status);
        Http::assertSentCount(1);
    }

    /** The env value is read as a boolean: "true" enables, anything else (or missing) does not. */
    public function test_webhook_switch_parses_the_env_value(): void
    {
        $parse = fn ($v) => filter_var($v, FILTER_VALIDATE_BOOLEAN);
        foreach (['true' => true, 'TRUE' => true, '1' => true, 'false' => false, '' => false, 'yes please' => false] as $in => $out) {
            $this->assertSame($out, $parse($in), var_export($in, true));
        }
        $this->assertFalse($parse(null));
        $this->assertStringContainsString("filter_var(env('LEADS_WEBHOOK_ENABLED', false), FILTER_VALIDATE_BOOLEAN)",
            file_get_contents(config_path('site.php')));
    }

    public function test_notification_mails_are_sent_once(): void
    {
        Mail::fake();
        $lead = Lead::create(['form' => 'contact', 'name' => 'A', 'email' => 'a@example.test']);
        (new SendLeadNotifications($lead))->handle();
        (new SendLeadNotifications($lead->fresh()))->handle(); // a retry must not send again
        Mail::assertSent(LeadReceived::class, 1);
        Mail::assertSent(LeadThankYou::class, fn ($m) => $m->hasTo('a@example.test'));
        Mail::assertSent(LeadThankYou::class, 1);
        Mail::assertSent(LeadReceived::class, fn ($m) => $m->hasReplyTo('a@example.test'));
    }

    /** Reads config/site.php with LEADS_NOTIFY_TO set to $value, the same way the app loads it. */
    private function notifyToFromEnv(string $value): array
    {
        $old = [$_ENV['LEADS_NOTIFY_TO'] ?? null, $_SERVER['LEADS_NOTIFY_TO'] ?? null];
        $_ENV['LEADS_NOTIFY_TO'] = $_SERVER['LEADS_NOTIFY_TO'] = $value;
        try {
            return (require config_path('site.php'))['leads']['notify_to'];
        } finally {
            foreach ([0 => '_ENV', 1 => '_SERVER'] as $i => $global) {
                if ($old[$i] === null) {
                    unset($GLOBALS[$global]['LEADS_NOTIFY_TO']);
                } else {
                    $GLOBALS[$global]['LEADS_NOTIFY_TO'] = $old[$i];
                }
            }
        }
    }

    private function sendNotificationTo(array $notifyTo): void
    {
        Mail::fake();
        config(['site.leads.notify_to' => $notifyTo]);
        $lead = Lead::create(['form' => 'contact', 'name' => 'A', 'email' => 'a@example.test']);
        (new SendLeadNotifications($lead))->handle();
    }

    public function test_one_notify_address_gets_the_lead(): void
    {
        $to = $this->notifyToFromEnv('sales@example.test');
        $this->assertSame(['sales@example.test'], array_values($to));

        $this->sendNotificationTo($to);
        Mail::assertSent(LeadReceived::class, 1);
        Mail::assertSent(LeadReceived::class, fn ($m) => $m->hasTo('sales@example.test') && count($m->to) === 1);
    }

    public function test_two_comma_separated_notify_addresses_both_get_every_lead(): void
    {
        $to = $this->notifyToFromEnv(' first@example.test , second@example.test ,');
        $this->assertSame(['first@example.test', 'second@example.test'], array_values($to));

        $this->sendNotificationTo($to);
        Mail::assertSent(LeadReceived::class, 1); // one mail, both addresses in To
        Mail::assertSent(LeadReceived::class, fn ($m) => $m->hasTo('first@example.test')
            && $m->hasTo('second@example.test') && count($m->to) === 2);
        Mail::assertNotSent(LeadThankYou::class, fn ($m) => $m->hasTo('first@example.test') || $m->hasTo('second@example.test'));
    }

    // ------------------------------------------------------------------ comments

    private function comment(array $data = [], ?string $origin = null): \Illuminate\Testing\TestResponse
    {
        $post = Post::published()->where('comment_status', 'open')->firstOrFail();

        $shown = [\App\Support\Site\CommentGuard::sessionKey($post->wp_id) => now()->subMinute()->getTimestamp()];

        return $this->withSession($shown)->withHeader('Origin', $origin ?? rtrim(config('app.url'), '/'))->post('/wp-comments-post.php', $data + [
            'comment_post_ID' => $post->wp_id, 'comment_parent' => 0, 'author' => 'Reader',
            'email' => 'reader@example.test', 'url' => '', 'comment' => 'Nice article '.uniqid(),
        ]);
    }

    public function test_a_comment_is_stored_pending_and_the_visitor_sees_the_moderation_notice(): void
    {
        $r = $this->comment()->assertStatus(302);
        $c = Comment::latest('id')->first();
        $this->assertSame('pending', $c->status);
        $this->assertSame('post', $c->commentable_type);
        $this->assertStringEndsWith('#respond', $r->headers->get('Location'));
        $this->get(strtok($r->headers->get('Location'), '#'))->assertSee('Your comment is awaiting moderation.');
    }

    public function test_comment_validation_like_wordpress(): void
    {
        $this->comment(['author' => ''])->assertStatus(422)->assertSee('Please fill the required fields.', false);
        $this->comment(['email' => 'nope'])->assertStatus(422)->assertSee('Please enter a valid email address.', false);
        $this->comment(['comment' => ' '])->assertStatus(422)->assertSee('Please type your comment text.', false);
        $this->comment(['comment_post_ID' => 999999])->assertNotFound();
        $closed = Post::published()->where('comment_status', '!=', 'open')->first();
        if ($closed) {
            $this->comment(['comment_post_ID' => $closed->wp_id])->assertForbidden();
        }
    }

    public function test_comment_duplicate_flood_and_origin_checks(): void
    {
        $this->comment(['comment' => 'Same text'])->assertStatus(302);
        RateLimiter::clear('comment-flood:127.0.0.1');
        $this->comment(['comment' => 'Same text'])->assertStatus(409);
        $this->comment()->assertStatus(302);
        $this->comment()->assertStatus(429); // within 15 seconds
        $this->comment([], 'https://evil.example')->assertForbidden();
    }
}
