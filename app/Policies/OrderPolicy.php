<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /**
     * Staff (admin or cashier) can list orders in the admin/cashier panel.
     */
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    /**
     * Determine whether the user (or guest session) can view the order.
     */
    public function view(?User $user, Order $order): bool
    {
        if ($user?->isStaff()) {
            return true;
        }

        if ($order->user_id !== null) {
            return $user !== null && $user->id === $order->user_id;
        }

        $guestOrderNumbers = session('guest_order_numbers', []);

        return is_array($guestOrderNumbers)
            && in_array($order->order_number, $guestOrderNumbers, true);
    }

    /**
     * Staff (admin or cashier) can update order status within valid transitions.
     */
    public function updateStatus(User $user, Order $order): bool
    {
        return $user->isStaff();
    }

    /**
     * Staff (admin or cashier) can mark an order as paid.
     */
    public function markAsPaid(User $user, Order $order): bool
    {
        return $user->isStaff();
    }
}
