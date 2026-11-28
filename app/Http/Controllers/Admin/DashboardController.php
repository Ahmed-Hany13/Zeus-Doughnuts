<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('access-admin-only');
        $days = (int) $request->query('days', 30);
        if (! in_array($days, [7, 30], true)) {
            $days = 30;
        }

        $today = Carbon::today();
        $startDate = Carbon::today()->subDays($days - 1)->startOfDay();

        // High-level stat metrics
        $todayOrdersCount = Order::whereDate('created_at', $today)->count();
        $totalOrdersCount = Order::count();
        $pendingOrdersCount = Order::where('status', 'pending')->count();

        $totalRevenue = (float) Order::where('status', '!=', 'cancelled')->sum('total');
        $todayRevenue = (float) Order::where('status', '!=', 'cancelled')
            ->whereDate('created_at', $today)
            ->sum('total');

        // Low stock products (active items where stock is set and <= configured threshold)
        $lowStockThreshold = (int) config('shop.low_stock_threshold', 5);
        $lowStockProducts = Product::query()
            ->active()
            ->whereNotNull('stock')
            ->where('stock', '<=', $lowStockThreshold)
            ->orderBy('stock', 'asc')
            ->take(6)
            ->get();

        // Recent orders
        $recentOrders = Order::query()
            ->with(['user', 'details.product'])
            ->latest()
            ->take(8)
            ->get();

        // Sales and Order trend for the chart (excluding cancelled orders)
        $dailyData = Order::query()
            ->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $startDate)
            ->select([
                DB::raw('DATE(created_at) as order_date'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total) as revenue'),
            ])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()
            ->keyBy('order_date');

        $chartLabels = [];
        $chartRevenues = [];
        $chartOrderCounts = [];

        $period = CarbonPeriod::create($startDate, Carbon::today());
        foreach ($period as $date) {
            $dateString = $date->format('Y-m-d');
            $displayLabel = $date->format($days === 7 ? 'D, M j' : 'M j');

            $chartLabels[] = $displayLabel;
            $revenue = isset($dailyData[$dateString]) ? (float) $dailyData[$dateString]->revenue : 0.0;
            $count = isset($dailyData[$dateString]) ? (int) $dailyData[$dateString]->count : 0;

            $chartRevenues[] = $revenue;
            $chartOrderCounts[] = $count;
        }

        $chartMaxRevenue = max($chartRevenues) > 0 ? max($chartRevenues) : 100;

        return view('admin.dashboard', [
            'todayOrdersCount' => $todayOrdersCount,
            'totalOrdersCount' => $totalOrdersCount,
            'pendingOrdersCount' => $pendingOrdersCount,
            'totalRevenue' => $totalRevenue,
            'todayRevenue' => $todayRevenue,
            'lowStockProducts' => $lowStockProducts,
            'recentOrders' => $recentOrders,
            'chartDays' => $days,
            'chartLabels' => $chartLabels,
            'chartRevenues' => $chartRevenues,
            'chartOrderCounts' => $chartOrderCounts,
            'chartMaxRevenue' => $chartMaxRevenue,
        ]);
    }
}
