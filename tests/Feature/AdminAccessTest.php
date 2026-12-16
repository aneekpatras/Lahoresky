<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Step 7: who can reach the admin panel. No fixed credentials: every user here has a random password. */
class AdminAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        RateLimiter::clear('livewire-rate-limiter:'.sha1(Login::class.'|authenticate|127.0.0.1'));
    }

    private function user(string $role = 'none', bool $twoFactor = false, ?string $password = null): User
    {
        $user = User::factory()->create(['password' => $password ?? Str::random(32)]);
        $user->role = $role;
        if ($twoFactor) {
            $user->app_authentication_secret = (new Google2FA)->generateSecretKey();
        }
        $user->save();

        return $user;
    }

    private function admin(string $path = ''): string
    {
        return '/'.admin_path().$path;
    }

    public function test_the_panel_is_not_at_a_default_address(): void
    {
        $this->assertDoesNotMatchRegularExpression('/^(admin|wp-admin|login|dashboard)$/', admin_path());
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
        $this->actingAs($this->user('none', twoFactor: true));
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

    public function test_an_admin_must_set_up_two_factor_authentication_first(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN));
        $response = $this->get($this->admin('/posts'));
        $response->assertRedirect();
        $this->assertStringContainsString('/'.admin_path().'/', $response->headers->get('Location'));
        $this->assertStringNotContainsString('/posts', $response->headers->get('Location'));
    }

    public function test_an_admin_with_two_factor_authentication_gets_in(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN, twoFactor: true));
        $this->get($this->admin())->assertOk();
        $this->get($this->admin('/posts'))->assertOk()->assertSee('Posts');
        $this->get($this->admin('/properties'))->assertOk()->assertSee('Properties');
    }

    public function test_an_admin_with_two_factor_authentication_gets_a_code_challenge_at_login(): void
    {
        $password = Str::random(32);
        $user = $this->user(User::ROLE_ADMIN, twoFactor: true, password: $password);

        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => $password])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertNotSet('userUndertakingMultiFactorAuthentication', null);
        $this->assertGuest(); // not logged in before the code is entered
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $user = $this->user(User::ROLE_ADMIN, twoFactor: true);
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
}
