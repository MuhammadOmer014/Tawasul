<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The sign-in code for someone who chose two-step verification by email.
 * Sent straight away rather than queued: they are waiting on the screen.
 */
class EmailTwoFactorCode extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly int $minutes,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your sign-in code: :code', ['code' => $this->code]))
            ->line(__('Enter this code to finish signing in:'))
            ->line('**'.$this->code.'**')
            ->line(__('It works once and expires in :minutes minutes.', ['minutes' => $this->minutes]))
            ->line(__('If you did not try to sign in, change your password: someone else knows it.'));
    }
}
