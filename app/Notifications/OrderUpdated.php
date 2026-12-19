<?php

namespace App\Notifications;

use App\Models\ProfileOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The mail a buyer gets when the card owner confirms or cancels their order.
 */
class OrderUpdated extends Notification
{
    use Queueable;

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    public function __construct(
        private readonly ProfileOrder $order,
        public readonly string $change,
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
        $order = $this->order;
        $owner = $order->profile->name;
        $what = [
            'name' => $owner,
            'item' => $order->item_name,
            'quantity' => $order->quantity,
        ];

        $message = (new MailMessage)->greeting(__('Hello :name!', ['name' => $order->name]));

        if ($this->change === self::CANCELLED) {
            return $message
                ->subject(__('Your order from :name was cancelled', ['name' => $owner]))
                ->line(__(':name could not take your order for :quantity × :item.', $what))
                ->line(__('Reply to this email if you have any questions.'));
        }

        $message = $message
            ->subject(__('Your order from :name is confirmed', ['name' => $owner]))
            ->line(__(':name has confirmed your order for :quantity × :item.', $what));

        if ($order->total() !== null) {
            $message = $message->line(__('Total: :amount', [
                'amount' => $order->currency.' '.$order->total(),
            ]));
        }

        return $message->line(__(':name will be in touch about payment and delivery.', ['name' => $owner]));
    }
}
