<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/**
 * The admin's emailed two-factor code. Sent right away (not queued), so the code never sits in the jobs table and
 * does not depend on a queue worker. Same texts as Filament's own email.
 */
class AdminLoginCode extends Notification
{
    public function __construct(
        #[SensitiveParameter]
        public string $code,
        public int $codeExpiryMinutes,
    ) {}

    /** @return array<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $replace = ['code' => $this->code, 'minutes' => $this->codeExpiryMinutes];
        $key = 'filament-panels::auth/multi-factor/email/notifications/verify-email-authentication';

        return (new MailMessage)
            ->subject(__($key.'.subject'))
            ->line(trans_choice($key.'.lines.0', $this->codeExpiryMinutes, $replace))
            ->line(trans_choice($key.'.lines.1', $this->codeExpiryMinutes, $replace));
    }
}
