<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('access-admin-only');
        $query = User::query()
            ->where('role', 'client')
            ->withCount('orders')
            ->withSum([
                'orders as total_spent' => function ($q) {
                    $q->where('status', '!=', 'cancelled');
                },
            ], 'total');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $customers = $query->latest()->paginate(10)->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $request->query('search'),
        ]);
    }

    public function show(User $user)
    {
        Gate::authorize('access-admin-only');

        abort_unless($user->isClient(), 404);

        $user->load([
            'addresses',
            'orders' => function ($q) {
                $q->with('details')->latest();
            },
        ]);

        $totalSpent = (float) $user->orders->where('status', '!=', 'cancelled')->sum('total');
        $completedOrdersCount = $user->orders->where('status', 'completed')->count();

        return view('admin.customers.show', [
            'customer' => $user,
            'totalSpent' => $totalSpent,
            'completedOrdersCount' => $completedOrdersCount,
        ]);
    }
}
