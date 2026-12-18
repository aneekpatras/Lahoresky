<?php

namespace Tests\Feature;

use App\Models\User;
use App\Filament\Pages\Auth\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** Step 7: who can reach the admin panel. No fixed credentials: every user here has a random password. */
class AdminAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $this->clearIpLimiter();
    }

    /** Filament's own per-IP login limiter (component + method + IP). */
    private function clearIpLimiter(): void
    {
        RateLimiter::clear('livewire-rate-limiter:'.sha1(Login::class.'|authenticate|127.0.0.1'));
    }

    private function user(string $role = 'none', ?string $password = null): User
    {
        $user = User::factory()->create(['password' => $password ?? Str::random(32)]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function admin(string $path = ''): string
    {
        return '/'.admin_path().$path;
    }

    public function test_the_panel_path_comes_from_admin_path_with_lahoresky_admin_as_default(): void
    {
        foreach (['' => 'lahoresky-admin', 'lahoresky-admin' => 'lahoresky-admin', 'admin' => 'admin',
            'my-panel-9' => 'my-panel-9', '/Back-Office/' => 'back-office', 'wp-admin' => 'lahoresky-admin',
            'login' => 'lahoresky-admin', 'abc' => 'lahoresky-admin', 'bad path!' => 'lahoresky-admin'] as $set => $expected) {
            config(['site.admin.path' => $set]);
            $this->assertSame($expected, admin_path(), "ADMIN_PATH='$set'");
        }
        $this->assertTrue(Route::has('filament.admin.auth.login'));
    }

    public function test_the_panel_is_not_at_wordpress_addresses(): void
    {
        $this->assertNotSame('admin', admin_path(), 'this installation uses its own path');
        $this->get('/admin/')->assertNotFound();
        $this->followingRedirects()->get('/admin')->assertNotFound();
        $this->get('/wp-admin/')->assertNotFound();
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get($this->admin())->assertRedirect($this->admin('/login'));
        $this->get($this->admin('/posts'))->assertRedirect($this->admin('/login'));
        $this->get($this->admin('/properties'))->assertRedirect($this->admin('/login'));
        $this->get($this->admin('/login'))->assertOk();
    }

    public function test_users_without_the_admin_role_are_blocked(): void
    {
        $this->actingAs($this->user('none'));
        $this->get($this->admin())->assertForbidden();
        $this->get($this->admin('/posts'))->assertForbidden();
        $this->get($this->admin('/properties'))->assertForbidden();
    }

    public function test_users_without_the_admin_role_cannot_log_in(): void
    {
        $password = Str::random(32);
        $user = $this->user('none', password: $password);

        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => $password])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);
        $this->assertGuest();
    }

    /** Email two-factor follows the admin role: no setup page, no registration (the code is asked at login). */
    public function test_a_logged_in_admin_gets_in_without_any_two_factor_setup(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN));
        $this->get($this->admin())->assertOk();
        $this->get($this->admin('/posts'))->assertOk()->assertSee('Posts');
        $this->get($this->admin('/properties'))->assertOk()->assertSee('Properties');
    }

    public function test_an_admin_gets_an_email_code_challenge_at_login(): void
    {
        $password = Str::random(32);
        $user = $this->user(User::ROLE_ADMIN, password: $password);

        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => $password])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertNotSet('userUndertakingMultiFactorAuthentication', null);
        $this->assertGuest(); // not logged in before the code is entered
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $user = $this->user(User::ROLE_ADMIN);
        $login = Livewire::test(Login::class);
        for ($i = 0; $i < 5; $i++) {
            $login->fillForm(['email' => $user->email, 'password' => Str::random(20)])
                ->call('authenticate')
                ->assertHasFormErrors(['email']);
        }
        $login->fillForm(['email' => $user->email, 'password' => Str::random(20)])
            ->call('authenticate')
            ->assertNotified('Too many login attempts'); // refused before the password is checked
        $this->assertGuest();
    }

    /** Per IP + email: 5 password attempts a minute, counted even when Filament's per-IP limiter is reset. */
    public function test_login_attempts_are_limited_per_ip_and_email(): void
    {
        $password = Str::random(32);
        $target = $this->user(User::ROLE_ADMIN, password: $password);
        $other = $this->user(User::ROLE_ADMIN, password: $password);

        for ($i = 0; $i < Login::MAX_ATTEMPTS; $i++) {
            $this->clearIpLimiter();
            Livewire::test(Login::class)->fillForm(['email' => $target->email, 'password' => Str::random(20)])
                ->call('authenticate')->assertHasFormErrors(['email']);
        }
        $this->assertTrue(RateLimiter::tooManyAttempts(Login::throttleKey($target->email, '127.0.0.1'), Login::MAX_ATTEMPTS));

        // Even the right password is refused now, without being checked; the email's case does not matter.
        $this->clearIpLimiter();
        Livewire::test(Login::class)->fillForm(['email' => strtoupper($target->email), 'password' => $password])
            ->call('authenticate')
            ->assertNotified('Too many login attempts')
            ->assertSet('userUndertakingMultiFactorAuthentication', null);
        $this->assertGuest();

        // Another email from the same IP is not blocked by this limit.
        $this->clearIpLimiter();
        Livewire::test(Login::class)->fillForm(['email' => $other->email, 'password' => $password])
            ->call('authenticate')->assertHasNoFormErrors()
            ->assertNotSet('userUndertakingMultiFactorAuthentication', null);

        // A different IP has its own counter.
        $this->assertNotSame(Login::throttleKey($target->email, '127.0.0.1'), Login::throttleKey($target->email, '10.0.0.2'));
        $this->assertFalse(RateLimiter::tooManyAttempts(Login::throttleKey($target->email, '10.0.0.2'), Login::MAX_ATTEMPTS));

        // After the decay the address can log in again.
        $this->travel(Login::DECAY_SECONDS + 1)->seconds();
        $this->clearIpLimiter();
        Livewire::test(Login::class)->fillForm(['email' => $target->email, 'password' => $password])
            ->call('authenticate')->assertHasNoFormErrors()
            ->assertNotSet('userUndertakingMultiFactorAuthentication', null);
    }
}
