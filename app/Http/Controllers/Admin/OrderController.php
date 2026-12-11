<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Models\Order;
use App\Models\Product;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function __construct(private readonly AdminAuditLogger $auditLogger) {}

    /**
     * Map of permitted status transitions.
     */
    protected array $allowedTransitions = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['out_for_delivery', 'ready_for_pickup', 'cancelled'],
        'out_for_delivery' => ['completed', 'cancelled'],
        'ready_for_pickup' => ['completed', 'cancelled'],
        'completed' => [], // terminal
        'cancelled' => [], // terminal
    ];

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Order::class);

        $query = Order::query()->with('details:id,order_id,quantity');

        // Filters
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($fulfillment = $request->query('fulfillment_type')) {
            $query->where('fulfillment_type', $fulfillment);
        }

        if ($paymentStatus = $request->query('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }

        // Search (cashiers cannot search by customer email)
        if ($search = $request->query('search')) {
            $isAdmin = $request->user()?->isAdmin() ?? false;
            $query->where(function ($q) use ($search, $isAdmin) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");

                if ($isAdmin) {
                    $q->orWhere('customer_email', 'like', "%{$search}%");
                }
            });
        }

        $orders = $query->latest()->paginate(10)->withQueryString();

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'html' => view('admin.orders._table', [
                    'orders' => $orders,
                ])->render(),
                'total' => $orders->total(),
                'pending_count' => Cache::remember(
                    'admin.pending_orders_count',
                    30,
                    fn () => Order::where('status', 'pending')->count()
                ),
                'updated_at' => now()->format('H:i'),
            ]);
        }

        return view('admin.orders.index', [
            'orders' => $orders,
            'currentStatus' => $request->query('status'),
            'currentFulfillment' => $request->query('fulfillment_type'),
            'currentPaymentStatus' => $request->query('payment_status'),
            'search' => $request->query('search'),
            'updatedAt' => now()->format('H:i'),
        ]);
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        $order->load(['user', 'coupon', 'details.product.items', 'details.selections']);

        return view('admin.orders.show', [
            'order' => $order,
            'allowedNextStatuses' => $this->getAllowedTransitions($order),
        ]);
    }

    public function updateStatus(OrderStatusRequest $request, Order $order)
    {
        Gate::authorize('updateStatus', $order);

        $newStatus = $request->validated('status');

        $result = DB::transaction(function () use ($order, $newStatus) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $currentStatus = $lockedOrder->status;

            if ($newStatus === $currentStatus) {
                return ['outcome' => 'info', 'message' => "Order is already marked as {$newStatus}."];
            }

            $allowed = $this->getAllowedTransitions($lockedOrder);
            if (! in_array($newStatus, $allowed, true)) {
                return ['outcome' => 'error', 'message' => "Cannot transition order status from '{$currentStatus}' to '{$newStatus}'."];
            }

            // If transitioning to cancelled, restore inventory (only if not previously cancelled)
            if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled') {
                $this->restoreInventory($lockedOrder);
            }

            $lockedOrder->update(['status' => $newStatus]);

            return [
                'outcome' => 'success',
                'before' => $currentStatus,
                'order' => $lockedOrder,
            ];
        });

        if ($result['outcome'] !== 'success') {
            return back()->with($result['outcome'], $result['message']);
        }

        $this->auditLogger->log(
            'status_updated',
            $result['order'],
            ['status' => $result['before']],
            ['status' => $newStatus]
        );

        return back()->with('success', "Order #{$order->order_number} status updated to ".ucfirst(str_replace('_', ' ', $newStatus)).'.');
    }

    public function markAsPaid(Order $order)
    {
        Gate::authorize('markAsPaid', $order);

        $result = DB::transaction(function () use ($order) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'cancelled') {
                return ['outcome' => 'error', 'message' => 'Cancelled orders cannot be marked as paid.'];
            }

            if ($lockedOrder->payment_status === 'paid') {
                return ['outcome' => 'info', 'message' => "Order #{$lockedOrder->order_number} is already paid."];
            }

            $before = ['payment_status' => $lockedOrder->payment_status];
            $lockedOrder->update(['payment_status' => 'paid']);

            return [
                'outcome' => 'success',
                'before' => $before,
                'order' => $lockedOrder,
            ];
        });

        if ($result['outcome'] !== 'success') {
            return back()->with($result['outcome'], $result['message']);
        }

        $this->auditLogger->log(
            'marked_paid',
            $result['order'],
            $result['before'],
            ['payment_status' => 'paid']
        );

        return back()->with('success', "Order #{$order->order_number} marked as paid.");
    }

    /**
     * Get permitted status transitions for an order.
     */
    protected function getAllowedTransitions(Order $order): array
    {
        $allowed = $this->allowedTransitions[$order->status] ?? [];

        if ($order->status === 'confirmed') {
            return $order->fulfillment_type === 'delivery'
                ? ['out_for_delivery', 'cancelled']
                : ['ready_for_pickup', 'cancelled'];
        }

        return $allowed;
    }

    /**
     * Restore inventory for cancelled order lines.
     */
    protected function restoreInventory(Order $order): void
    {
        $order->loadMissing('details.product.items', 'details.selections.product');

        foreach ($order->details as $detail) {
            $orderQty = (int) $detail->quantity;

            if ($detail->selections->isNotEmpty()) {
                foreach ($detail->selections as $selection) {
                    $selProduct = $selection->product;
                    if (! $selProduct || is_null($selProduct->stock)) {
                        continue;
                    }

                    $selProduct->increment('stock', (int) $selection->quantity * $orderQty);
                }

                continue;
            }

            $product = $detail->product;
            if (! $product) {
                continue;
            }

            if ($product->isBox()) {
                // Restore constituent box component items
                foreach ($product->items as $component) {
                    if (is_null($component->stock)) {
                        continue; // unlimited stock
                    }

                    $pivotQty = (int) ($component->pivot->quantity ?? 1);
                    $restoreQty = $pivotQty * $orderQty;

                    $component->increment('stock', $restoreQty);
                }
            } else {
                // Standard product
                if (! is_null($product->stock)) {
                    $product->increment('stock', $orderQty);
                }
            }
        }
    }
}
