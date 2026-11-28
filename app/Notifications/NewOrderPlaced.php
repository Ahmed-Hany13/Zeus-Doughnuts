<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewOrderPlaced extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Order $order
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable
            ? ['mail']
            : ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $this->order->loadMissing('details.selections', 'coupon');

        return (new MailMessage)
            ->subject("New Order #{$this->order->order_number} — ".format_currency($this->order->total))
            ->view('emails.orders.new-order-placed', [
                'order' => $this->order,
                'adminOrderUrl' => route('admin.orders.show', $this->order),
            ]);
    }

    /**
     * Get the array/database representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'customer_name' => $this->order->customer_name,
            'total' => (float) $this->order->total,
            'fulfillment_type' => $this->order->fulfillment_type,
            'url' => route('admin.orders.show', $this->order),
        ];
    }
}
