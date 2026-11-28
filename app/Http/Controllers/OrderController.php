<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    /**
     * Display order confirmation and live status tracking.
     */
    public function show(string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['details.product', 'details.selections', 'coupon'])
            ->firstOrFail();

        Gate::authorize('view', $order);

        return view('orders.show', [
            'order' => $order,
        ]);
    }
}
