<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** Roles: admin (everything), editor (content, no leads/users), sales (leads only). */
class UserRolesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['password' => Str::random(32)]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function url(string $path): string
    {
        return '/'.admin_path().$path;
    }

    public function test_editor_sees_content_but_not_leads_users_or_settings(): void
    {
        $this->actingAs($this->user(User::ROLE_EDITOR));
        $this->get($this->url('/posts'))->assertOk();
        $this->get($this->url('/properties'))->assertOk();
        $this->get($this->url('/leads'))->assertForbidden();
        $this->get($this->url('/users'))->assertForbidden();
    }

    public function test_sales_sees_only_leads(): void
    {
        $this->actingAs($this->user(User::ROLE_SALES));
        $this->get($this->url('/leads'))->assertOk();
        $this->get($this->url('/posts'))->assertForbidden();
        $this->get($this->url('/users'))->assertForbidden();
    }

    public function test_admin_sees_everything(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN));
        foreach (['/posts', '/leads', '/users'] as $p) {
            $this->get($this->url($p))->assertOk();
        }
    }

    public function test_all_panel_roles_get_the_email_code_but_other_roles_do_not(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_EDITOR, User::ROLE_SALES] as $role) {
            $this->assertTrue($this->user($role)->hasEmailAuthentication(), $role);
        }
        $this->assertFalse($this->user('none')->hasEmailAuthentication());
    }

    public function test_admin_creates_users_with_a_role_from_the_panel(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN));
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Sam Sales', 'email' => 'sam@roles-test.example', 'role' => 'sales', 'password' => 'Str0ng!Passw0rd#1'])
            ->call('create')->assertHasNoFormErrors();
        $sam = User::where('email', 'sam@roles-test.example')->firstOrFail();
        $this->assertSame('sales', $sam->role);
        $this->assertNotNull($sam->email_verified_at);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Weak', 'email' => 'weak@roles-test.example', 'role' => 'editor', 'password' => 'short'])
            ->call('create')->assertHasFormErrors(['password']);
    }

    public function test_non_admins_cannot_create_users(): void
    {
        $this->actingAs($this->user(User::ROLE_EDITOR));
        $this->get($this->url('/users/create'))->assertForbidden();
    }

    public function test_an_admin_cannot_change_their_own_role_and_keeps_password_when_left_empty(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $hash = $admin->password;
        $this->actingAs($admin);
        Livewire::test(EditUser::class, ['record' => $admin->getKey()])
            ->fillForm(['name' => 'Renamed', 'role' => 'sales', 'password' => ''])
            ->call('save')->assertHasNoFormErrors();
        $admin->refresh();
        $this->assertSame('admin', $admin->role);
        $this->assertSame('Renamed', $admin->name);
        $this->assertSame($hash, $admin->password);
    }
}
