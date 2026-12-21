<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\PasswordReset\ResetPassword as BaseResetPassword;
use Filament\Schemas\Components\Component;
use Filament\Forms\Components\TextInput;
use Illuminate\Validation\Rules\Password;

/**
 * Filament's "Reset password" page (the link from the email), with the same password rule as admin:create and
 * admin:password: at least 12 characters, upper and lower case, a number and a symbol.
 *
 * Kept from Filament: the token expires (auth.passwords.users.expire) and is deleted when used, so a link works once;
 * 2 tries per minute per IP and per email; on success the remember token changes and the admin is sent back to the
 * login page, not logged in, so the emailed sign-in code is still asked. Other sessions end (AppServiceProvider).
 */
class ResetPassword extends BaseResetPassword
{
    protected function getPasswordFormComponent(): Component
    {
        /** @var TextInput $field */
        $field = parent::getPasswordFormComponent();

        return $field->rule(Password::min(12)->mixedCase()->numbers()->symbols());
    }
}
