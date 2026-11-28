<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    /**
     * Return the authenticated admin's latest notifications and unread count.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('access-admin-only');
        $user = $request->user();

        $notifications = $user->notifications()
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (DatabaseNotification $notification) => self::formatNotification($notification))
            ->values();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'notifications' => $notifications,
        ]);
    }

    /**
     * Mark a single notification belonging to the authenticated admin as read.
     */
    public function markAsRead(Request $request, string $notification): JsonResponse|RedirectResponse
    {
        Gate::authorize('access-admin-only');

        $record = $request->user()
            ->notifications()
            ->findOrFail($notification);

        $record->markAsRead();

        $targetUrl = $record->data['url']
            ?? (! empty($record->data['order_id'])
                ? route('admin.orders.show', $record->data['order_id'])
                : route('admin.orders.index'));

        // Validate redirect target is an internal path to prevent open redirects
        if (! $this->isSafeRedirectUrl($targetUrl)) {
            $targetUrl = route('admin.orders.index');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'unread_count' => $request->user()->unreadNotifications()->count(),
                'redirect_url' => $targetUrl,
            ]);
        }

        return redirect()->to($targetUrl);
    }

    /**
     * Mark all unread notifications belonging to the authenticated admin as read.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('access-admin-only');

        $request->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'unread_count' => 0,
            ]);
        }

        return back();
    }

    /**
     * Check that a redirect URL is a safe, same-app target (relative path or matching app URL).
     */
    private function isSafeRedirectUrl(string $url): bool
    {
        // Allow relative paths that start with /
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        // Allow absolute URLs matching the app URL host
        $parsed = parse_url($url);
        if ($parsed === false || ! isset($parsed['host'])) {
            return false;
        }

        $appParsed = parse_url(config('app.url'));

        return isset($appParsed['host'])
            && strcasecmp($parsed['host'], $appParsed['host']) === 0
            && (! isset($parsed['scheme']) || in_array(strtolower($parsed['scheme']), ['http', 'https'], true));
    }

    /**
     * Format a database notification for the admin header bell dropdown.
     *
     * @return array<string, mixed>
     */
    public static function formatNotification(DatabaseNotification $notification): array
    {
        $data = $notification->data ?? [];
        $orderId = $data['order_id'] ?? null;
        $orderNumber = (string) ($data['order_number'] ?? '');
        $customerName = (string) ($data['customer_name'] ?? 'Customer');
        $formattedTotal = format_currency($data['total'] ?? 0);

        $url = $data['url']
            ?? ($orderId ? route('admin.orders.show', $orderId) : route('admin.orders.index'));

        return [
            'id' => $notification->id,
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'customer_name' => $customerName,
            'total' => (float) ($data['total'] ?? 0),
            'formatted_total' => $formattedTotal,
            'fulfillment_type' => $data['fulfillment_type'] ?? null,
            'message' => "New order #{$orderNumber} from {$customerName}, {$formattedTotal}",
            'url' => $url,
            'is_unread' => is_null($notification->read_at),
            'time_ago' => $notification->created_at?->diffForHumans() ?? 'Just now',
            'mark_read_url' => route('admin.notifications.read', $notification->id),
        ];
    }
}
