<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\RequestPasswordReset;
use App\Filament\Pages\Auth\ResetPassword;
use App\Models\User;
use App\Notifications\AdminLoginCode;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Facades\Filament;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** "Forgot password?" on the admin login: Filament's emailed reset link (App\Filament\Pages\Auth\*PasswordReset*). */
class AdminPasswordResetTest extends TestCase
{
    use DatabaseTransactions;

    private const NEW_PASSWORD = 'New-Pass-2026!xyz';

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        Notification::fake();
    }

    private function admin(string $password = 'Old-Pass-2026!abc'): User
    {
        $user = User::factory()->create(['email' => 'admin-'.Str::random(8).'@example.test', 'password' => $password]);
        $user->role = User::ROLE_ADMIN;
        $user->save();

        return $user;
    }

    private function requestLink(string $email): \Livewire\Features\SupportTesting\Testable
    {
        return Livewire::test(RequestPasswordReset::class)->fillForm(['email' => $email])->call('request');
    }

    private function emailedToken(User $user): string
    {
        $sent = Notification::sent($user, ResetPasswordNotification::class);
        $this->assertCount(1, $sent, 'one reset email');

        return $sent->first()->token;
    }

    private function reset(User $user, string $token, string $password = self::NEW_PASSWORD): \Livewire\Features\SupportTesting\Testable
    {
        return Livewire::test(ResetPassword::class, ['email' => $user->email, 'token' => $token])
            ->fillForm(['password' => $password, 'passwordConfirmation' => $password])
            ->call('resetPassword');
    }

    public function test_the_login_page_links_to_forgot_password(): void
    {
        $url = Filament::getRequestPasswordResetUrl();
        $this->assertStringEndsWith('/'.admin_path().'/password-reset/request', $url);
        $this->get(Filament::getLoginUrl())->assertOk()->assertSee($url, false);
        $this->get($url)->assertOk()->assertSee('Forgot password?');
    }

    public function test_an_admin_gets_a_queued_email_with_a_signed_link(): void
    {
        $admin = $this->admin();
        $this->requestLink($admin->email)->assertNotified(__('passwords.sent'));

        Notification::assertSentTo($admin, ResetPasswordNotification::class, function ($n, array $channels) use ($admin) {
            return $channels === ['mail']
                && str_starts_with($n->url, Filament::getPanel('admin')->route('auth.password-reset.reset'))
                && str_contains($n->url, 'signature=') && str_contains($n->url, 'token='.$n->token)
                && str_contains($n->url, 'email='.urlencode($admin->email));
        });
        $this->assertInstanceOf(ShouldQueue::class, new ResetPasswordNotification('x'), 'the reset email is queued');
        $this->assertSame(60, config('auth.passwords.users.expire'));
        // only a hash of the token is stored
        $stored = DB::table('password_reset_tokens')->where('email', $admin->email)->value('token');
        $this->assertNotSame($this->emailedToken($admin), $stored);
        $this->assertTrue(Hash::check($this->emailedToken($admin), $stored));
    }

    public function test_the_answer_never_tells_whether_an_address_is_an_admin(): void
    {
        $admin = $this->admin();
        $editor = User::factory()->create(['email' => 'editor-'.Str::random(8).'@example.test']); // no admin role

        foreach ([$admin->email, $editor->email, 'nobody-'.Str::random(8).'@example.test'] as $email) {
            // each address as if from a fresh client (the per-IP limit of 2 a minute is tested separately)
            RateLimiter::clear('livewire-rate-limiter:'.sha1(RequestPasswordReset::class.'|request|127.0.0.1'));
            $this->requestLink($email)
                ->assertHasNoFormErrors()
                ->assertNotified(__('passwords.sent'))
                ->assertSet('data.email', null);
        }
        Notification::assertSentTimes(ResetPasswordNotification::class, 1); // only the admin got an email
        Notification::assertNotSentTo($editor, ResetPasswordNotification::class);
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', $editor->email)->count());
    }

    public function test_requests_are_rate_limited(): void
    {
        $admin = $this->admin();
        $this->requestLink($admin->email)->assertNotified(__('passwords.sent'));
        // a second link for the same account within 60 s: same answer, no second email (broker throttle)
        $this->requestLink($admin->email)->assertNotified(__('passwords.sent'));
        Notification::assertSentTimes(ResetPasswordNotification::class, 1);
        // third request in a minute from this IP: refused
        $this->requestLink('someone@example.test')->assertNotified(
            __('filament-panels::auth/pages/password-reset/request-password-reset.notifications.throttled.title', ['seconds' => 60, 'minutes' => 1]));
    }

    public function test_the_link_resets_the_password_once_and_does_not_log_in(): void
    {
        $admin = $this->admin();
        $rememberToken = $admin->remember_token;
        $this->requestLink($admin->email);
        $token = $this->emailedToken($admin);

        $this->reset($admin, $token)->assertHasNoFormErrors()->assertNotified(__('passwords.reset'))
            ->assertRedirect(Filament::getLoginUrl());
        $this->assertGuest();
        $admin->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $admin->password));
        $this->assertNotSame($rememberToken, $admin->remember_token);
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', $admin->email)->count());

        // the same link again: refused, password unchanged
        $this->reset($admin, $token, 'Other-Pass-2026!q')->assertNotified(__('passwords.token'));
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $admin->fresh()->password));
    }

    public function test_the_link_expires_after_60_minutes(): void
    {
        $admin = $this->admin('Old-Pass-2026!abc');
        $this->requestLink($admin->email);
        $token = $this->emailedToken($admin);

        $this->travel(61)->minutes();
        $this->reset($admin, $token)->assertNotified(__('passwords.token'));
        $this->assertTrue(Hash::check('Old-Pass-2026!abc', $admin->fresh()->password));
    }

    public function test_a_wrong_token_or_an_unsigned_link_is_refused(): void
    {
        $admin = $this->admin('Old-Pass-2026!abc');
        $this->requestLink($admin->email);
        $token = $this->emailedToken($admin);

        $this->reset($admin, Str::random(64))->assertNotified(__('passwords.token'));
        $this->assertTrue(Hash::check('Old-Pass-2026!abc', $admin->fresh()->password));

        $unsigned = Filament::getPanel('admin')->route('auth.password-reset.reset', ['email' => $admin->email, 'token' => $token]);
        $this->get($unsigned)->assertForbidden();
        $this->get(Notification::sent($admin, ResetPasswordNotification::class)->first()->url)->assertOk();
    }

    public function test_the_new_password_follows_the_admin_password_rule(): void
    {
        $admin = $this->admin('Old-Pass-2026!abc');
        $this->requestLink($admin->email);

        $this->reset($admin, $this->emailedToken($admin), 'password1234')->assertHasFormErrors(['password']);
        $this->assertTrue(Hash::check('Old-Pass-2026!abc', $admin->fresh()->password));
    }

    public function test_after_a_reset_the_emailed_sign_in_code_is_still_required(): void
    {
        $admin = $this->admin();
        $this->requestLink($admin->email);
        $this->reset($admin, $this->emailedToken($admin))->assertHasNoFormErrors();

        Livewire::test(Login::class)
            ->fillForm(['email' => $admin->email, 'password' => self::NEW_PASSWORD])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertNotSet('userUndertakingMultiFactorAuthentication', null);
        $this->assertGuest();
        Notification::assertSentTo($admin, AdminLoginCode::class);
    }

    public function test_a_reset_ends_the_admins_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $admin = $this->admin();
        $other = $this->admin();
        foreach ([$admin, $other] as $user) {
            DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
                'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);
        }
        $this->requestLink($admin->email);
        $this->reset($admin, $this->emailedToken($admin))->assertHasNoFormErrors();

        $this->assertSame(0, DB::table('sessions')->where('user_id', $admin->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());
    }
}
