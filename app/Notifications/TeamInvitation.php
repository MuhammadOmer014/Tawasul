<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\CompanyMember;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The setup link a new teammate gets: it lets them choose a password and
 * build their card, already attached to the company.
 */
class TeamInvitation extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Company $company,
        public readonly string $inviter,
        public readonly string $url,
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
            ->subject(__(':inviter invited you to join :company', $names))
            ->line(__(':inviter has invited you to join the :company team and get your own digital business card.', $names))
            ->action(__('Set up my card'), $this->url)
            ->line(__('The link works for :days days.', ['days' => CompanyMember::INVITE_DAYS]));
    }
}
