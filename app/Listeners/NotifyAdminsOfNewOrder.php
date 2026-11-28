<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Models\User;
use App\Notifications\NewOrderPlaced;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class NotifyAdminsOfNewOrder
{
    public function handle(OrderPlaced $event): void
    {
        $staff = User::orderNotifiable()->get();
        $recipient = config('mail.order_notification_address');

        if ($staff->isEmpty()) {
            Log::warning('No notifiable staff found for new order.', [
                'order_id' => $event->order->id,
                'order_number' => $event->order->order_number,
            ]);
        }

        if ($staff->isNotEmpty()) {
            try {
                Notification::send($staff, new NewOrderPlaced($event->order));
            } catch (\Throwable $e) {
                Log::error('Failed to send new order notification to staff.', [
                    'order_id' => $event->order->id,
                    'order_number' => $event->order->order_number,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        if ($recipient && ! $staff->contains(fn (User $u) => strcasecmp($u->email, $recipient) === 0)) {
            try {
                Notification::route('mail', $recipient)
                    ->notify(new NewOrderPlaced($event->order));
            } catch (\Throwable $e) {
                Log::error('Failed to send new order notification to the configured email address.', [
                    'order_id' => $event->order->id,
                    'order_number' => $event->order->order_number,
                    'exception' => $e->getMessage(),
                ]);
            }
        }
    }
}
