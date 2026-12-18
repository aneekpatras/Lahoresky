<?php

namespace App\Auth;

use App\Models\User;
use App\Notifications\AdminLoginCode;
use Closure;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use SensitiveParameter;

/**
 * Admin two-factor authentication by a code emailed to the admin's own address (Filament's email provider, tightened):
 * - 6 digits, valid 10 minutes, single use, stored only as a hash (Filament);
 * - one email per minute per admin, the login's own email included;
 * - 5 wrong codes lock the admin's 2FA for 15 minutes and void the pending codes;
 * - recovery when mail fails: `php artisan admin:login-code` (server access) prints a one-time code for the same field.
 * Every admin has it: there is nothing to set up, and existing admins need no new registration.
 */
class EmailCodeAuthentication extends EmailAuthentication
{
    public const EXPIRY_MINUTES = 10;

    public const SEND_DECAY_SECONDS = 60;

    public const MAX_FAILURES = 5;

    public const LOCKOUT_SECONDS = 900;

    protected int $codeExpiryMinutes = self::EXPIRY_MINUTES;

    protected string $codeNotification = AdminLoginCode::class;

    public static function sendKey(Authenticatable $user): string
    {
        return 'admin-2fa:send:'.$user->getAuthIdentifier();
    }

    public static function failureKey(Authenticatable $user): string
    {
        return 'admin-2fa:failures:'.$user->getAuthIdentifier();
    }

    public static function recoveryKey(Authenticatable $user): string
    {
        return 'admin-2fa:recovery:'.$user->getAuthIdentifier();
    }

    public function isLockedOut(Authenticatable $user): bool
    {
        return RateLimiter::tooManyAttempts(static::failureKey($user), self::MAX_FAILURES);
    }

    public function sendCode(HasEmailAuthentication $user): bool
    {
        if ($this->isLockedOut($user) || RateLimiter::tooManyAttempts(static::sendKey($user), 1)) {
            return false;
        }
        RateLimiter::hit(static::sendKey($user), self::SEND_DECAY_SECONDS);

        try {
            return parent::sendCode($user);
        } catch (\Throwable $e) {
            // Mail is down: the admin can still use `php artisan admin:login-code`. No code or address in the log.
            Log::warning('Admin two-factor code email could not be sent ('.class_basename($e).').');

            return false;
        }
    }

    /**
     * A one-time code for `php artisan admin:login-code`: same field, same expiry, single use; voided by the lockout.
     */
    public function issueRecoveryCode(User $user): string
    {
        $code = $this->generateCode();
        $this->getCacheRepository()->put(static::recoveryKey($user), Hash::make($code), now()->addMinutes(self::EXPIRY_MINUTES));
        RateLimiter::clear(static::failureKey($user));

        return $code;
    }

    public function verifyCode(#[SensitiveParameter] string $code, ?HasEmailAuthentication $user = null): bool
    {
        $user ??= \Filament\Facades\Filament::auth()->user();
        if (! $user instanceof Authenticatable || $this->isLockedOut($user)) {
            return false;
        }

        if (preg_match('/^\d{6}$/', $code) && (parent::verifyCode($code, $user) || $this->consumeRecoveryCode($code, $user))) {
            RateLimiter::clear(static::failureKey($user));

            return true;
        }

        RateLimiter::hit(static::failureKey($user), self::LOCKOUT_SECONDS);
        if ($this->isLockedOut($user)) {
            $this->voidCodes($user);
        }

        return false;
    }

    private function consumeRecoveryCode(string $code, Authenticatable $user): bool
    {
        $cache = $this->getCacheRepository();
        $hash = $cache->get(static::recoveryKey($user));

        return is_string($hash) && Hash::check($code, $hash) && $cache->forget(static::recoveryKey($user));
    }

    private function voidCodes(Authenticatable $user): void
    {
        $cache = $this->getCacheRepository();
        $cache->forget($this->getCodeCacheKey($user));
        $cache->forget(static::recoveryKey($user));
    }

    /** Same field and resend link as Filament's, with a lockout message instead of "invalid" once locked. */
    public function getChallengeFormComponents(Authenticatable $user): array
    {
        return [
            OneTimeCodeInput::make('code')
                ->label(__('filament-panels::auth/multi-factor/email/provider.login_form.code.label'))
                ->submitOnCompletion()
                ->validationAttribute('code')
                ->belowContent(Action::make('resend')
                    ->label(__('filament-panels::auth/multi-factor/email/provider.login_form.code.actions.resend.label'))
                    ->link()
                    ->action(function () use ($user): void {
                        $sent = $this->sendCode($user);
                        Notification::make()
                            ->title($sent
                                ? __('filament-panels::auth/multi-factor/email/provider.login_form.code.actions.resend.notifications.resent.title')
                                : ($this->isLockedOut($user)
                                    ? $this->lockoutMessage($user)
                                    : __('filament-panels::auth/multi-factor/email/provider.login_form.code.actions.resend.notifications.throttled.title')))
                            ->{$sent ? 'success' : 'danger'}()
                            ->send();
                    }))
                ->required()
                ->rule(fn (): Closure => function (string $attribute, #[SensitiveParameter] $value, Closure $fail) use ($user): void {
                    if (is_string($value) && $this->verifyCode($value, $user)) {
                        return;
                    }
                    $fail($this->isLockedOut($user)
                        ? $this->lockoutMessage($user)
                        : __('filament-panels::auth/multi-factor/email/provider.login_form.code.messages.invalid'));
                }),
        ];
    }

    public function lockoutMessage(Authenticatable $user): string
    {
        $minutes = (int) ceil(RateLimiter::availableIn(static::failureKey($user)) / 60);

        return "Too many wrong codes. Try again in $minutes minute(s) and request a new code.";
    }

    /** Nothing to set up or switch off: codes always go to the admin's own email address. */
    public function getManagementSchemaComponents(): array
    {
        return [
            Text::make('Two-factor authentication: a 6-digit code is emailed to your account address at every login.'),
        ];
    }

    public function getActions(): array
    {
        return [];
    }
}
