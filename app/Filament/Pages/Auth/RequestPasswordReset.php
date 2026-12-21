<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Password;

/**
 * Filament's "Forgot password?" page, unchanged except for one thing: an address that has no account gets exactly the
 * same answer as an admin's address (Filament says "We can't find a user with that email address" for it, which would
 * tell a visitor which addresses are admins). Non-admin users already get the "sent" answer and no email (Filament).
 *
 * Kept from Filament: 2 requests per minute per IP, the broker's 60 s throttle per account (answered as "sent"),
 * a timebox so both answers take the same time, and the reset email is queued (Filament\Auth\Notifications\ResetPassword).
 */
class RequestPasswordReset extends BaseRequestPasswordReset
{
    protected function getFailureNotification(string $status): ?Notification
    {
        if ($status === Password::INVALID_USER) {
            $this->form->fill(); // the "sent" path clears the field too, so the page looks the same

            return $this->getSentNotification(Password::RESET_LINK_SENT);
        }

        return parent::getFailureNotification($status);
    }
}
