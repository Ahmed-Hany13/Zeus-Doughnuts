<?php

use App\Enums\ProductCategory;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

test('all registered admin routes enforce explicit role permissions for admin, cashier, client, and guest', function () {
    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create();
    $client = User::factory()->create(['role' => 'client']);
    $targetCashier = User::factory()->cashier()->create();

    $product = Product::create([
        'name' => 'Matrix Glazed',
        'slug' => 'matrix-glazed',
        'description' => 'Test donut',
        'image' => 'images/products/traditional-glazed.svg',
        'category' => ProductCategory::Classic,
        'price' => 5.00,
        'stock' => 20,
        'is_active' => true,
        'is_featured' => false,
    ]);

    $coupon = Coupon::create([
        'code' => 'MATRIX10',
        'type' => 'percent',
        'value' => 10,
        'is_active' => true,
    ]);

    $order = Order::create([
        'order_number' => 'ZD-MTX-1001',
        'user_id' => $client->id,
        'customer_name' => 'Matrix Buyer',
        'customer_email' => 'buyer@example.com',
        'customer_phone' => '01000000000',
        'fulfillment_type' => 'pickup',
        'payment_method' => 'cash',
        'payment_status' => 'unpaid',
        'status' => 'pending',
        'subtotal' => 10,
        'discount_amount' => 0,
        'total' => 10,
    ]);

    $review = Review::create([
        'user_id' => $client->id,
        'product_id' => $product->id,
        'rating' => 5,
        'comment' => 'Great!',
        'is_approved' => false,
    ]);

    $notification = DatabaseNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\NewOrderPlaced',
        'notifiable_type' => User::class,
        'notifiable_id' => $admin->id,
        'data' => [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'total' => 10,
            'url' => '/admin/orders/'.$order->id,
        ],
    ]);

    // Explicit permission matrix: route name => ['cashier_allowed' => bool]
    // Any new /admin/* route not listed here MUST fail this test.
    $matrix = [
        'admin.dashboard' => ['cashier_allowed' => false],
        'admin.orders.index' => ['cashier_allowed' => true],
        'admin.orders.show' => ['cashier_allowed' => true],
        'admin.orders.update-status' => ['cashier_allowed' => true],
        'admin.orders.mark-paid' => ['cashier_allowed' => true],
        'admin.products.index' => ['cashier_allowed' => true],
        'admin.products.cashier-update' => ['cashier_allowed' => true],
        'admin.products.create' => ['cashier_allowed' => false],
        'admin.products.store' => ['cashier_allowed' => false],
        'admin.products.edit' => ['cashier_allowed' => false],
        'admin.products.update' => ['cashier_allowed' => false],
        'admin.products.destroy' => ['cashier_allowed' => false],
        'admin.hero' => ['cashier_allowed' => false],
        'admin.hero.edit' => ['cashier_allowed' => false],
        'admin.hero.update' => ['cashier_allowed' => false],
        'admin.coupons.index' => ['cashier_allowed' => false],
        'admin.coupons.create' => ['cashier_allowed' => false],
        'admin.coupons.store' => ['cashier_allowed' => false],
        'admin.coupons.edit' => ['cashier_allowed' => false],
        'admin.coupons.update' => ['cashier_allowed' => false],
        'admin.coupons.destroy' => ['cashier_allowed' => false],
        'admin.customers.index' => ['cashier_allowed' => false],
        'admin.customers.show' => ['cashier_allowed' => false],
        'admin.staff.index' => ['cashier_allowed' => false],
        'admin.staff.store' => ['cashier_allowed' => false],
        'admin.staff.update' => ['cashier_allowed' => false],
        'admin.staff.toggle-active' => ['cashier_allowed' => false],
        'admin.staff.reset-password' => ['cashier_allowed' => false],
        'admin.staff.resend-verification' => ['cashier_allowed' => false],
        'admin.staff.destroy' => ['cashier_allowed' => false],
        'admin.reviews.index' => ['cashier_allowed' => false],
        'admin.reviews.toggle-approval' => ['cashier_allowed' => false],
        'admin.reviews.destroy' => ['cashier_allowed' => false],
        'admin.notifications.index' => ['cashier_allowed' => false],
        'admin.notifications.read-all' => ['cashier_allowed' => false],
        'admin.notifications.read' => ['cashier_allowed' => false],
        'admin.audit-logs.index' => ['cashier_allowed' => false],
    ];

    $adminRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => $route->uri() === 'admin' || str_starts_with($route->uri(), 'admin/'));

    $registeredNames = $adminRoutes->map(fn ($r) => $r->getName())->filter()->values()->all();

    foreach ($adminRoutes as $route) {
        $name = $route->getName();
        expect($name)->not->toBeNull("Admin route [{$route->uri()}] must have a route name.");
        expect(array_key_exists($name, $matrix))->toBeTrue("Route [{$name}] ({$route->uri()}) is missing from the permission matrix!");

        // Verify route declares role middleware explicitly
        $middlewares = $route->gatherMiddleware();
        $hasRoleMiddleware = collect($middlewares)->contains(fn ($m) => str_starts_with($m, 'role:'));
        expect($hasRoleMiddleware)->toBeTrue("Route [{$name}] must explicitly declare role middleware.");
    }

    foreach (array_keys($matrix) as $matrixRouteName) {
        expect(in_array($matrixRouteName, $registeredNames, true))
            ->toBeTrue("Matrix route [{$matrixRouteName}] is no longer registered.");
    }

    $resolveUri = function (string $uri) use ($order, $product, $coupon, $client, $targetCashier, $review, $notification): string {
        return '/'.str_replace(
            ['{order}', '{product}', '{coupon}', '{user}', '{staff}', '{review}', '{notification}'],
            [$order->id, $product->id, $coupon->id, $client->id, $targetCashier->id, $review->id, $notification->id],
            $uri
        );
    };

    // Pass 1: guest, client, cashier (non-destructive for admin-only DELETEs)
    foreach ($adminRoutes as $route) {
        $name = $route->getName();
        $method = collect($route->methods())->first(fn ($m) => $m !== 'HEAD') ?? 'GET';
        $url = $resolveUri($route->uri());
        $cashierAllowed = $matrix[$name]['cashier_allowed'];

        // 1. Guest -> redirected to login
        auth()->logout();
        $guestResponse = $this->call($method, $url);
        expect($guestResponse->getStatusCode())->toBe(302, "Guest on [{$method} {$name}] should redirect.");
        expect($guestResponse->headers->get('Location'))->toContain(route('login'));

        // 2. Client -> 403 Forbidden
        $clientResponse = $this->actingAs($client)->call($method, $url);
        expect($clientResponse->getStatusCode())->toBe(403, "Client on [{$method} {$name}] must be 403.");

        // 3. Cashier -> 403 if admin-only, otherwise allowed (never 403/401/500)
        $cashierResponse = $this->actingAs($cashier)->call($method, $url);
        if ($cashierAllowed) {
            expect($cashierResponse->getStatusCode())->not->toBeIn([401, 403, 500], "Cashier should be allowed on [{$method} {$name}].");
            if ($method === 'GET') {
                expect($cashierResponse->getStatusCode())->toBe(200, "Cashier GET [{$name}] should return 200.");
            }
        } else {
            expect($cashierResponse->getStatusCode())->toBe(403, "Cashier on admin-only [{$method} {$name}] must be 403.");
        }
    }

    // Pass 2: admin (allowed on all routes)
    foreach ($adminRoutes as $route) {
        $name = $route->getName();
        $method = collect($route->methods())->first(fn ($m) => $m !== 'HEAD') ?? 'GET';
        $url = $resolveUri($route->uri());

        $adminResponse = $this->actingAs($admin)->call($method, $url);
        expect($adminResponse->getStatusCode())->not->toBeIn([401, 403, 500], "Admin should be allowed on [{$method} {$name}].");
        if ($method === 'GET') {
            expect($adminResponse->getStatusCode())->toBe(200, "Admin GET [{$name}] should return 200.");
        }

        if ($method === 'DELETE' && $name === 'admin.products.destroy') {
            $product = Product::create([
                'name' => 'Matrix Glazed 2',
                'slug' => 'matrix-glazed-2',
                'description' => 'Test donut',
                'image' => 'images/products/traditional-glazed.svg',
                'category' => ProductCategory::Classic,
                'price' => 5.00,
                'stock' => 20,
                'is_active' => true,
                'is_featured' => false,
            ]);
            if (! Review::find($review->id)) {
                $review = Review::create([
                    'user_id' => $client->id,
                    'product_id' => $product->id,
                    'rating' => 5,
                    'comment' => 'Great!',
                    'is_approved' => false,
                ]);
            }
        }
    }
});
