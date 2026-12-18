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
 * "role" is deliberately not mass-assignable: only `php artisan admin:create` (or code) makes an admin.
 * The admin panel requires role "admin" and a two-factor code emailed to the user's own address (App\Auth\EmailCodeAuthentication).
 * The old authenticator-app columns (app_authentication_*) are no longer used.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasEmailAuthentication
{
    public const ROLE_ADMIN = 'admin';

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

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin();
    }

    /** Every admin gets emailed codes: nothing to register, nothing to switch off. */
    public function hasEmailAuthentication(): bool
    {
        return $this->isAdmin() && filter_var($this->email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function toggleEmailAuthentication(bool $condition): void
    {
        // Not stored: email two-factor follows the admin role (see hasEmailAuthentication()).
    }
}
