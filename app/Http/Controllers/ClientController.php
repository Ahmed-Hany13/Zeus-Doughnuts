<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientController extends Controller
{
    /**
     * Display client dashboard.
     */
    public function index()
    {
        $user = Auth::user();

        $recentOrders = $user->orders()
            ->with(['details.product'])
            ->latest()
            ->take(5)
            ->get();

        $addresses = $user->addresses()
            ->latest()
            ->get();

        $totalSpent = $user->orders()
            ->where('status', '!=', 'cancelled')
            ->sum('total');

        $activeOrdersCount = $user->orders()
            ->whereIn('status', ['pending', 'confirmed', 'out_for_delivery', 'ready_for_pickup'])
            ->count();

        return view('client.dashboard', [
            'user' => $user,
            'recentOrders' => $recentOrders,
            'addresses' => $addresses,
            'totalOrders' => $user->orders()->count(),
            'activeOrdersCount' => $activeOrdersCount,
            'totalSpent' => $totalSpent,
        ]);
    }

    /**
     * Display full client orders history.
     */
    public function orders()
    {
        $user = Auth::user();

        $orders = $user->orders()
            ->with(['details.product', 'details.selections'])
            ->latest()
            ->paginate(10);

        return view('client.orders', [
            'user' => $user,
            'orders' => $orders,
        ]);
    }
}
