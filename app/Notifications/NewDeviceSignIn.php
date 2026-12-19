<?php

namespace App\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Was this you?": the account was just signed in to from a browser it has
 * never used before.
 */
class NewDeviceSignIn extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $device,
        public readonly ?string $ipAddress,
        public readonly CarbonImmutable $at,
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
        $app = (string) config('app.name');

        return (new MailMessage)
            ->subject(__('New sign-in to your :app account', ['app' => $app]))
            ->line(__('Your account was just signed in to from a device it has not used before.'))
            ->line(__('Device: :device', ['device' => $this->device]))
            ->line(__('IP address: :ip', ['ip' => $this->ipAddress ?? __('Unknown')]))
            ->line(__('Time: :time', ['time' => $this->at->isoFormat('LLLL').' ('.$this->at->format('T').')']))
            ->line(__('If this was you, there is nothing to do.'))
            ->line(__('If not, change your password straight away and sign that device out.'))
            ->action(__('Review my devices'), route('security.edit'));
    }
}
