<?php

namespace App\Notifications;

use App\Models\Card;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The mail a recipient gets when a super admin issues them a card.
 *
 * Delivery goes through Laravel's mail manager, so swapping Resend, SES, SMTP
 * or the log driver is a change to MAIL_MAILER and nothing else.
 */
class CardIssued extends Notification
{
    use Queueable;

    public function __construct(private readonly Card $card) {}

    /**
     * The delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the mail representation.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->card->issued_to_name;

        return (new MailMessage)
            ->subject(__('Your :app card is ready', ['app' => config('app.name')]))
            ->greeting($name === null ? __('Hello!') : __('Hello :name!', ['name' => $name]))
            ->line(__('A digital card has been created for you.'))
            ->line(__('Card serial: :serial', ['serial' => $this->card->serial]))
            ->action(__('Activate your card'), $this->card->activationUrl())
            // Deliberately in the body rather than the link: following the
            // link alone is not enough to claim the card.
            ->line(__('Your activation code is :code', ['code' => $this->card->activation_code]))
            ->line(__('If you were not expecting this, you can ignore this email.'));
    }
}
