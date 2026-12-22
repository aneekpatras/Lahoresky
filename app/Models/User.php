<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * "role" is deliberately not mass-assignable: only an admin (Users page in the panel), `php artisan admin:create`
 * or code sets it. Roles: admin (everything), editor (website content, no leads, no users), sales (leads only).
 * Every panel user needs a two-factor code emailed to their own address (App\Auth\EmailCodeAuthentication).
 * The old authenticator-app columns (app_authentication_*) are no longer used.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasEmailAuthentication
{
    public const ROLE_ADMIN = 'admin';

    public const ROLE_EDITOR = 'editor';

    public const ROLE_SALES = 'sales';

    /** Roles that may open the panel, with their labels. Any other role (e.g. "none") cannot. */
    public const ROLES = [
        self::ROLE_ADMIN => 'Admin (everything)',
        self::ROLE_EDITOR => 'Editor (website content, no leads)',
        self::ROLE_SALES => 'Sales (leads only)',
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function hasPanelRole(): bool
    {
        return array_key_exists((string) $this->role, self::ROLES);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasPanelRole();
    }

    /** Every panel user gets emailed codes: nothing to register, nothing to switch off. */
    public function hasEmailAuthentication(): bool
    {
        return $this->hasPanelRole() && filter_var($this->email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function toggleEmailAuthentication(bool $condition): void
    {
        // Not stored: email two-factor follows the role (see hasEmailAuthentication()).
    }
}
