<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Told to someone who already had an account when a company adds them.
 */
class AddedToTeam extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Company $company,
        public readonly string $inviter,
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
        $names = ['inviter' => $this->inviter, 'company' => $this->company->name];

        return (new MailMessage)
            ->subject(__('You have joined :company', $names))
            ->line(__(':inviter has added you to the :company team. Your card now shows :company.', $names))
            ->action(__('Open my dashboard'), route('dashboard'));
    }
}
