<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Filament's login (which already allows 5 attempts per minute per IP) plus a second limit: 5 password attempts per
 * minute per IP + email, so one address cannot be hammered from one client. Submitting the emailed 2FA code is not a
 * password attempt and has its own limits (App\Auth\EmailCodeAuthentication).
 */
class Login extends BaseLogin
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    public static function throttleKey(string $email, string $ip): string
    {
        return 'admin-login:'.hash('sha256', strtolower(trim($email)).'|'.$ip);
    }

    public function authenticate(): ?LoginResponse
    {
        if ($this->isSubmittingMultiFactorChallenge()) {
            return parent::authenticate();
        }

        $key = static::throttleKey((string) ($this->data['email'] ?? ''), (string) request()->ip());
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);
            Notification::make()
                ->title(__('filament-panels::auth/pages/login.notifications.throttled.title', [
                    'seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60),
                ]))
                ->danger()
                ->send();

            return null;
        }
        RateLimiter::hit($key, self::DECAY_SECONDS);

        $response = parent::authenticate();
        if ($response !== null) {
            RateLimiter::clear($key);
        }

        return $response;
    }
}
