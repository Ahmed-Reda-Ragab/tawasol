<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the account holder that a security setting of their account changed (P4-13, ASVS
 * 2.2.3): the password (changed or reset), the sign-in email (sent to the old address), or
 * two-step verification (turned on or off). It says what changed and what to do if it was
 * not them. Queued after the change commits, in the user's language.
 */
final class AccountSecurityNotice extends Notification implements ShouldQueue
{
    use Queueable;

    public const string PASSWORD_CHANGED = 'password_changed';

    public const string PASSWORD_RESET = 'password_reset';

    public const string EMAIL_CHANGED = 'email_changed';

    public const string TWO_FACTOR_ENABLED = 'two_factor_enabled';

    public const string TWO_FACTOR_DISABLED = 'two_factor_disabled';

    /**
     * @param  array<string, string>  $replace  placeholders of the message, such as the new email address
     */
    public function __construct(
        public readonly string $change,
        public readonly array $replace = [],
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.security.'.$this->change.'.subject'))
            ->line(__('mail.security.'.$this->change.'.intro', $this->replace))
            ->line(__('mail.security.if_you'))
            ->line(__('mail.security.if_not'))
            ->action(__('mail.security.action'), route('password.request'));
    }
}
