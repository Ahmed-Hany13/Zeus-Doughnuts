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

        if ($staff->isEmpty()) {
            Log::warning('No notifiable staff found for new order.');

            return;
        }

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
}
