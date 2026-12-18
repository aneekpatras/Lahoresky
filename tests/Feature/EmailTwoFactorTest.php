<?php

namespace Tests\Feature;

use App\Auth\EmailCodeAuthentication;
use App\Filament\Pages\Auth\Login;
use App\Models\User;
use App\Notifications\AdminLoginCode;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Two-factor by a code emailed to the admin's own address (App\Auth\EmailCodeAuthentication). */
class EmailTwoFactorTest extends TestCase
{
    use DatabaseTransactions;

    private const FIELD = 'data.multiFactor.email_code.code';

    private string $password;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        Notification::fake();
        $this->password = Str::random(32);
    }

    private function admin(array $attributes = []): User
    {
        $user = User::factory()->create(['password' => $this->password, ...$attributes]);
        $user->role = User::ROLE_ADMIN;
        $user->save();

        return $user;
    }

    private function provider(): EmailCodeAuthentication
    {
        return app(EmailCodeAuthentication::class);
    }

    /** @return list<string> every code emailed to the user so far */
    private function codes(User $user): array
    {
        return Notification::sent($user, AdminLoginCode::class)->map(fn (AdminLoginCode $n) => $n->code)->values()->all();
    }

    private function lastCode(User $user): string
    {
        $codes = $this->codes($user);
        $this->assertNotEmpty($codes, 'a code was emailed');

        return end($codes);
    }

    private function startLogin(User $user): Testable
    {
        return Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => $this->password])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertNotSet('userUndertakingMultiFactorAuthentication', null);
    }

    private function submitCode(Testable $login, string $code): Testable
    {
        return $login->set(self::FIELD, $code)->call('authenticate');
    }

    private function wrong(string $code): string
    {
        return str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public function test_login_emails_a_6_digit_code_to_the_admins_own_address_and_the_code_logs_in(): void
    {
        $admin = $this->admin();
        $login = $this->startLogin($admin);

        Notification::assertSentTo($admin, AdminLoginCode::class, function (AdminLoginCode $n, array $channels, object $notifiable) use ($admin) {
            $mail = $n->toMail($notifiable);

            return $channels === ['mail'] && $notifiable->is($admin) && preg_match('/^\d{6}$/', $n->code)
                && $n->codeExpiryMinutes === 10 && str_contains(implode(' ', $mail->introLines), $n->code);
        });
        Notification::assertSentTimes(AdminLoginCode::class, 1);
        $this->assertGuest();

        $this->submitCode($login, $this->lastCode($admin))->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_the_code_email_is_sent_right_away_not_queued(): void
    {
        $this->assertNotInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, new AdminLoginCode('123456', 10));
    }

    public function test_the_code_is_stored_only_as_a_hash(): void
    {
        $admin = $this->admin();
        $this->assertTrue($this->provider()->sendCode($admin));
        $code = $this->lastCode($admin);

        $key = (new \ReflectionMethod(EmailCodeAuthentication::class, 'getCodeCacheKey'))->invoke($this->provider(), $admin);
        $stored = Cache::get($key);
        $this->assertIsArray($stored);
        $this->assertStringNotContainsString($code, serialize($stored));
        $this->assertTrue(Hash::check($code, $stored['hash']));
    }

    public function test_a_code_works_once(): void
    {
        $admin = $this->admin();
        $this->assertTrue($this->provider()->sendCode($admin));
        $code = $this->lastCode($admin);

        $this->assertTrue($this->provider()->verifyCode($code, $admin));
        $this->assertFalse($this->provider()->verifyCode($code, $admin));
    }

    public function test_a_code_expires_after_10_minutes(): void
    {
        $admin = $this->admin();
        $login = $this->startLogin($admin);
        $code = $this->lastCode($admin);

        $this->travel(10)->minutes();
        $this->travel(2)->seconds();
        $this->submitCode($login, $code)->assertHasErrors([self::FIELD]);
        $this->assertGuest();
    }

    public function test_resend_is_limited_to_one_email_per_minute(): void
    {
        $admin = $this->admin();
        $login = $this->startLogin($admin); // the login's email counts

        $login->callAction([['name' => 'resend', 'context' => ['schemaComponent' => 'multiFactorChallengeForm.email_code.code']]])
            ->assertNotified(__('filament-panels::auth/multi-factor/email/provider.login_form.code.actions.resend.notifications.throttled.title'));
        $this->assertCount(1, $this->codes($admin));

        $this->travel(EmailCodeAuthentication::SEND_DECAY_SECONDS + 1)->seconds();
        $this->assertTrue($this->provider()->sendCode($admin));
        $this->assertFalse($this->provider()->sendCode($admin));
        $this->assertCount(2, $this->codes($admin));
    }

    public function test_five_wrong_codes_lock_out_and_void_the_code(): void
    {
        $admin = $this->admin();
        $login = $this->startLogin($admin);
        $code = $this->lastCode($admin);

        for ($i = 0; $i < EmailCodeAuthentication::MAX_FAILURES; $i++) {
            $this->submitCode($login, $this->wrong($code))->assertHasErrors([self::FIELD]);
        }
        $this->assertTrue($this->provider()->isLockedOut($admin));

        // Filament's own 1-minute limits are over; the 15-minute lockout is not: the right code is refused.
        $this->travel(61)->seconds();
        $this->submitCode($login, $code)->assertHasErrors([self::FIELD]);
        $this->assertStringContainsString('Too many wrong codes', $login->errors()->first(self::FIELD));
        $this->assertGuest();
        $this->assertFalse($this->provider()->sendCode($admin), 'no new code while locked out');

        // After the lockout the old code stays void; a new one works.
        $this->travel(EmailCodeAuthentication::LOCKOUT_SECONDS)->seconds();
        $this->assertFalse($this->provider()->isLockedOut($admin));
        $this->assertFalse($this->provider()->verifyCode($code, $admin));
        $this->assertTrue($this->provider()->sendCode($admin));
        $this->assertTrue($this->provider()->verifyCode($this->lastCode($admin), $admin));
    }

    public function test_a_right_code_resets_the_wrong_code_count(): void
    {
        $admin = $this->admin();
        $provider = $this->provider();
        for ($i = 0; $i < EmailCodeAuthentication::MAX_FAILURES - 1; $i++) {
            $this->assertFalse($provider->verifyCode('000000x', $admin));
        }
        $this->assertTrue($provider->sendCode($admin));
        $this->assertTrue($provider->verifyCode($this->lastCode($admin), $admin));
        $this->assertSame(0, RateLimiter::attempts(EmailCodeAuthentication::failureKey($admin)));
    }

    public function test_an_existing_admin_from_the_authenticator_app_era_logs_in_without_registering(): void
    {
        $admin = $this->admin();
        DB::table('users')->where('id', $admin->id)->update(['app_authentication_secret' => encrypt('OLDSECRET234567'), 'app_authentication_recovery_codes' => null]);
        $admin->refresh();

        $this->assertTrue($admin->hasEmailAuthentication());
        $login = $this->startLogin($admin);
        $this->submitCode($login, $this->lastCode($admin))->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($admin);
        $this->get('/'.admin_path())->assertOk();
    }

    public function test_only_admins_have_email_two_factor(): void
    {
        $user = User::factory()->create();
        $this->assertFalse($user->hasEmailAuthentication());
        $user->role = User::ROLE_ADMIN;
        $this->assertTrue($user->hasEmailAuthentication());
    }

    public function test_a_mail_failure_does_not_break_the_login_and_logs_no_code(): void
    {
        $admin = $this->admin();
        Notification::swap(new \Illuminate\Notifications\ChannelManager(app()));
        config(['mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 2]]);
        $log = storage_path('logs/'.Str::random(8).'.log');
        config(['logging.channels.single.path' => $log, 'logging.default' => 'single']);

        $this->assertFalse($this->provider()->sendCode($admin));
        $this->assertStringContainsString('could not be sent', (string) @file_get_contents($log));
        $this->assertStringNotContainsString($admin->email, (string) @file_get_contents($log));
        @unlink($log);
    }

    public function test_recovery_command_prints_a_one_time_code_that_works_once_in_the_same_field(): void
    {
        config(['cache.default' => 'database']);
        $admin = $this->admin();
        $provider = $this->provider();

        // Lifts a lockout, and is single use.
        for ($i = 0; $i < EmailCodeAuthentication::MAX_FAILURES; $i++) {
            $provider->verifyCode('999999', $admin);
        }
        $this->assertTrue($provider->isLockedOut($admin));
        $code = $provider->issueRecoveryCode($admin);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertNotSame($code, Cache::get(EmailCodeAuthentication::recoveryKey($admin)), 'stored as a hash');
        $this->assertTrue($provider->verifyCode($code, $admin));
        $this->assertFalse($provider->verifyCode($code, $admin));

        // Through the login form.
        $login = $this->startLogin($admin);
        $this->submitCode($login, $provider->issueRecoveryCode($admin))->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($admin);

        // Expires after 10 minutes.
        $late = $provider->issueRecoveryCode($admin);
        $this->travel(EmailCodeAuthentication::EXPIRY_MINUTES * 60 + 2)->seconds();
        $this->assertFalse($provider->verifyCode($late, $admin));
    }

    public function test_recovery_command_asks_the_email_and_prints_the_code(): void
    {
        config(['cache.default' => 'database']);
        $admin = $this->admin(['email' => 'boss@twofactor-test.example']);
        $this->partialMock(EmailCodeAuthentication::class, fn ($m) => $m->shouldReceive('issueRecoveryCode')->once()->andReturn('424242'));

        $this->artisan('admin:login-code')
            ->expectsQuestion('Admin email', 'Boss@TwoFactor-Test.example')
            ->expectsOutputToContain('424242')
            ->assertSuccessful();

        $this->artisan('admin:login-code')->expectsQuestion('Admin email', 'nobody@twofactor-test.example')
            ->expectsOutput('No admin user has that email.')->assertFailed();
        $this->assertSame(1, Artisan::call('admin:login-code', ['--no-interaction' => true]));

        config(['cache.default' => 'array']);
        $this->artisan('admin:login-code')->expectsQuestion('Admin email', $admin->email)
            ->expectsOutputToContain('cache store is not shared')->assertFailed();
    }

    public function test_launch_check_needs_an_admin_and_a_shared_cache_for_codes(): void
    {
        $this->admin();
        config(['cache.default' => 'array']);
        Artisan::call('launch:check');
        $this->assertMatchesRegularExpression('/^FAIL  An admin user with two-factor by email exists  \(CACHE_STORE must be shared/m', Artisan::output());

        config(['cache.default' => 'database']);
        Artisan::call('launch:check');
        $this->assertMatchesRegularExpression('/^PASS  An admin user with two-factor by email exists\r?$/m', Artisan::output());
    }

    public function test_the_profile_page_explains_email_codes_and_offers_no_switch_off(): void
    {
        $this->actingAs($this->admin());
        $this->get('/'.admin_path().'/profile')->assertOk()
            ->assertSee('a 6-digit code is emailed to your account address')
            ->assertDontSee(__('filament-panels::auth/multi-factor/email/actions/disable.label'))
            ->assertDontSee(__('filament-panels::auth/multi-factor/email/actions/set-up.label'));
    }
}
