<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/** admin:password: interactive only, same password rule as admin:create, the password is never printed. */
class ResetAdminPasswordTest extends TestCase
{
    use DatabaseTransactions;

    private const NEW = 'Fresh-Passw0rd!x9';

    private function makeUser(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email, 'password' => Str::random(32)]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_sets_a_new_password_ends_other_sessions_and_prints_no_password(): void
    {
        config(['session.driver' => 'database']);
        $admin = $this->makeUser(User::ROLE_ADMIN, 'owner@reset-test.example');
        $oldToken = $admin->remember_token;
        DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => $admin->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);

        $this->artisan('admin:password')
            ->expectsQuestion('Admin email', 'Owner@Reset-Test.example')
            ->expectsQuestion('New password (min. 12 characters, upper and lower case, a number and a symbol)', 'short')
            ->expectsOutputToContain('at least 12 characters')
            ->expectsQuestion('New password (min. 12 characters, upper and lower case, a number and a symbol)', self::NEW)
            ->expectsQuestion('Repeat the new password', 'Something-else1!')
            ->expectsOutput('The passwords do not match.')
            ->expectsQuestion('New password (min. 12 characters, upper and lower case, a number and a symbol)', self::NEW)
            ->expectsQuestion('Repeat the new password', self::NEW)
            ->expectsOutputToContain('Password changed.')
            ->doesntExpectOutputToContain(self::NEW)
            ->assertSuccessful();

        $admin->refresh();
        $this->assertTrue(Hash::check(self::NEW, $admin->password));
        $this->assertNotSame($oldToken, $admin->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $admin->id)->count());
    }

    public function test_unknown_email_or_non_admin_changes_nothing(): void
    {
        $user = $this->makeUser('none', 'visitor@reset-test.example');
        $hash = $user->password;

        foreach (['visitor@reset-test.example', 'nobody@reset-test.example'] as $email) {
            $this->artisan('admin:password')
                ->expectsQuestion('Admin email', $email)
                ->expectsOutput('No admin user has that email.')
                ->assertFailed();
        }
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_gives_up_after_three_bad_attempts(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'owner2@reset-test.example');
        $hash = $admin->password;
        $q = 'New password (min. 12 characters, upper and lower case, a number and a symbol)';

        $this->artisan('admin:password')
            ->expectsQuestion('Admin email', 'owner2@reset-test.example')
            ->expectsQuestion($q, 'alllowercase-without-number')
            ->expectsQuestion($q, self::NEW)
            ->expectsQuestion('Repeat the new password', 'nope')
            ->expectsQuestion($q, 'short')
            ->expectsOutput('Password not changed (too many attempts).')
            ->assertFailed();

        $this->assertSame($hash, $admin->fresh()->password);
    }

    public function test_refuses_to_run_without_interaction(): void
    {
        $code = Artisan::call('admin:password', ['--no-interaction' => true]);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('interactive only', Artisan::output());
    }
}
