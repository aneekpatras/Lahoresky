<?php

namespace App\Filament\Concerns;

use App\Models\User;

/**
 * Limits a Filament resource or page to some roles (hides it from the menu and blocks its URLs).
 * Default: admin and editor. Override allowedRoles() for anything else.
 */
trait RestrictedByRole
{
    /** @return list<string> */
    protected static function allowedRoles(): array
    {
        return [User::ROLE_ADMIN, User::ROLE_EDITOR];
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && in_array($user->role, static::allowedRoles(), true);
    }
}
