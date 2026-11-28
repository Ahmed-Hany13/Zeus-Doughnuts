<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewOrderPlaced;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

// ----------------------------------------------------------
// Helpers
// ----------------------------------------------------------

function createAdmin(array $attrs = []): User
{
    return User::factory()->create(array_merge([
        'role' => 'admin',
        'email_verified_at' => now(),
    ], $attrs));
}

function createClient(array $attrs = []): User
{
    return User::factory()->create(array_merge([
        'role' => 'client',
        'email_verified_at' => now(),
    ], $attrs));
}

function addProductToCart(Product $product, int $quantity = 1): void
{
    test()->post(route('cart.add'), [
        'product_id' => $product->id,
        'quantity' => $quantity,
    ]);
}

function checkoutData(array $overrides = []): array
{
    return array_merge([
        'customer_name' => 'Ahmed Zeyad',
        'customer_phone' => '+20 100 000 0000',
        'customer_email' => 'ahmed@test.dev',
        'fulfillment_type' => 'pickup',
    ], $overrides);
}

// ----------------------------------------------------------
// 1. Notification dispatch tests
// ----------------------------------------------------------

test('placing an order sends NewOrderPlaced once to active verified admins and cashiers only', function () {
    Notification::fake();

    $admin1 = createAdmin(['name' => 'Admin One']);
    $admin2 = createAdmin(['name' => 'Admin Two']);
    $cashier = User::factory()->cashier()->create();
    $unverifiedAdmin = User::factory()->admin()->unverified()->create();
    $inactiveCashier = User::factory()->cashier()->inactive()->create();
    $client = createClient();
    $product = Product::factory()->create(['stock' => 50, 'is_active' => true, 'price' => 40]);

    addProductToCart($product);

    $response = $this->post(route('checkout.store'), checkoutData());

    $order = Order::latest()->first();
    expect($order)->not->toBeNull();

    Notification::assertSentTo([$admin1, $admin2], NewOrderPlaced::class, function ($notification) use ($order) {
        return $notification->order->id === $order->id;
    });
    Notification::assertSentToTimes($admin1, NewOrderPlaced::class, 1);
    Notification::assertSentToTimes($admin2, NewOrderPlaced::class, 1);
    Notification::assertSentToTimes($cashier, NewOrderPlaced::class, 1);
    Notification::assertNotSentTo($unverifiedAdmin, NewOrderPlaced::class);
    Notification::assertNotSentTo($inactiveCashier, NewOrderPlaced::class);
    Notification::assertNotSentTo($client, NewOrderPlaced::class);
    Notification::assertNotSentTo(new AnonymousNotifiable, NewOrderPlaced::class);
    Notification::assertCount(3);

    $response->assertRedirect(route('orders.show', $order->order_number));
});

test('placing an order does not send NewOrderPlaced to client users', function () {
    Notification::fake();

    $admin = createAdmin();
    $client = createClient(['name' => 'Regular Client']);
    $product = Product::factory()->create(['stock' => 50, 'is_active' => true, 'price' => 40]);

    addProductToCart($product);

    $this->post(route('checkout.store'), checkoutData());

    Notification::assertSentTo($admin, NewOrderPlaced::class);
    Notification::assertNotSentTo($client, NewOrderPlaced::class);
});

test('placing an order never sends NewOrderPlaced on demand', function () {
    Notification::fake();

    createAdmin();
    $product = Product::factory()->create(['stock' => 50, 'is_active' => true, 'price' => 40]);
    addProductToCart($product);

    $this->post(route('checkout.store'), checkoutData())
        ->assertRedirect();

    Notification::assertNotSentTo(new AnonymousNotifiable, NewOrderPlaced::class);
});

test('checkout succeeds without eligible staff and logs a generic warning without sending notifications', function () {
    Notification::fake();
    Log::shouldReceive('warning')
        ->once()
        ->with('No notifiable staff found for new order.');

    $product = Product::factory()->create(['stock' => 50, 'is_active' => true, 'price' => 40]);
    addProductToCart($product);

    $response = $this->post(route('checkout.store'), checkoutData());

    $order = Order::latest()->firstOrFail();

    $response->assertRedirect(route('orders.show', $order->order_number));
    Notification::assertNothingSent();
    Notification::assertNotSentTo(new AnonymousNotifiable, NewOrderPlaced::class);
});

// ----------------------------------------------------------
// 2. No notification on failed checkout
// ----------------------------------------------------------

test('no notification is sent when cart is empty', function () {
    Notification::fake();
    createAdmin();

    $this->post(route('checkout.store'), checkoutData())
        ->assertRedirect();

    Notification::assertNothingSent();
});

test('no notification is sent when stock is oversold', function () {
    Notification::fake();
    createAdmin();

    $product = Product::factory()->create(['stock' => 1, 'is_active' => true, 'price' => 20]);
    addProductToCart($product, 3);

    $this->from(route('checkout.index'))
        ->post(route('checkout.store'), checkoutData())
        ->assertRedirect();

    // The product only has 1 in stock but we tried to buy 3
    Notification::assertNothingSent();
});

test('no notification is sent when validation fails', function () {
    Notification::fake();
    createAdmin();

    $product = Product::factory()->create(['stock' => 50, 'is_active' => true, 'price' => 20]);
    addProductToCart($product);

    // Missing required customer_name
    $this->from(route('checkout.index'))
        ->post(route('checkout.store'), [
            'customer_phone' => '+20 100 000 0000',
            'fulfillment_type' => 'pickup',
        ])
        ->assertRedirect();

    Notification::assertNothingSent();
});

// ----------------------------------------------------------
// 3. Mail content checks
// ----------------------------------------------------------

test('the mail notification contains the order number and formatted total', function () {
    $order = Order::factory()->create([
        'order_number' => 'ZD-MAIL-TEST',
        'customer_name' => 'Mail Tester',
        'total' => 240.00,
    ]);

    $notification = new NewOrderPlaced($order);
    $admin = createAdmin();

    $mailMessage = $notification->toMail($admin);

    // MailMessage::render() returns the full HTML of the rendered view
    $html = $mailMessage->render();

    expect($html)->toContain('ZD-MAIL-TEST')
        ->and($html)->toContain(format_currency(240.00));
});

// ----------------------------------------------------------
// 4. Notification failure does not break checkout
// ----------------------------------------------------------

test('a notification exception does not break checkout', function () {
    // We'll use a real notification but force the listener to throw
    Notification::fake();
    Notification::shouldReceive('send')
        ->andThrow(new RuntimeException('SMTP server exploded'));

    Log::shouldReceive('error')->once();

    $product = Product::factory()->create(['stock' => 50, 'is_active' => true, 'price' => 60]);
    addProductToCart($product);

    $response = $this->post(route('checkout.store'), checkoutData());

    // Order should still be created
    $order = Order::latest()->first();
    expect($order)->not->toBeNull();

    // Customer should be redirected to confirmation page
    $response->assertRedirect(route('orders.show', $order->order_number));
});

// ----------------------------------------------------------
// 5. Bell notification endpoint tests
// ----------------------------------------------------------

test('admin can view their notifications via the bell endpoint', function () {
    $admin = createAdmin();
    $order = Order::factory()->create([
        'order_number' => 'ZD-BELL-001',
        'customer_name' => 'Bell Tester',
        'total' => 120.00,
        'fulfillment_type' => 'delivery',
    ]);

    $admin->notify(new NewOrderPlaced($order));

    $response = $this->actingAs($admin)
        ->getJson(route('admin.notifications.index'));

    $response->assertOk()
        ->assertJsonPath('unread_count', 1)
        ->assertJsonCount(1, 'notifications');

    $notification = $response->json('notifications.0');
    expect($notification['order_number'])->toBe('ZD-BELL-001')
        ->and($notification['customer_name'])->toBe('Bell Tester')
        ->and($notification['is_unread'])->toBeTrue();
});

test('admin sees only their own notifications', function () {
    $admin1 = createAdmin(['name' => 'Admin A']);
    $admin2 = createAdmin(['name' => 'Admin B']);

    $order = Order::factory()->create(['order_number' => 'ZD-OWN-001', 'total' => 50.00]);

    // Only admin1 gets the notification
    $admin1->notify(new NewOrderPlaced($order));

    // admin2 should see zero
    $response = $this->actingAs($admin2)
        ->getJson(route('admin.notifications.index'));

    $response->assertOk()
        ->assertJsonPath('unread_count', 0)
        ->assertJsonCount(0, 'notifications');
});

test('unread count is correct', function () {
    $admin = createAdmin();

    // Send 3 notifications
    for ($i = 1; $i <= 3; $i++) {
        $order = Order::factory()->create(['order_number' => "ZD-CNT-00{$i}", 'total' => 10.00 * $i]);
        $admin->notify(new NewOrderPlaced($order));
    }

    $response = $this->actingAs($admin)
        ->getJson(route('admin.notifications.index'));

    $response->assertOk()
        ->assertJsonPath('unread_count', 3)
        ->assertJsonCount(3, 'notifications');
});

test('marking a notification as read works', function () {
    $admin = createAdmin();
    $order = Order::factory()->create(['order_number' => 'ZD-MARK-001', 'total' => 80.00]);
    $admin->notify(new NewOrderPlaced($order));

    $notificationId = $admin->notifications()->first()->id;

    $response = $this->actingAs($admin)
        ->postJson(route('admin.notifications.read', $notificationId));

    $response->assertOk()
        ->assertJsonPath('unread_count', 0);

    // Verify it's actually read in the database
    expect($admin->unreadNotifications()->count())->toBe(0);
});

test('mark all as read works', function () {
    $admin = createAdmin();

    for ($i = 1; $i <= 4; $i++) {
        $order = Order::factory()->create(['total' => 10.00 * $i]);
        $admin->notify(new NewOrderPlaced($order));
    }

    expect($admin->unreadNotifications()->count())->toBe(4);

    $response = $this->actingAs($admin)
        ->postJson(route('admin.notifications.read-all'));

    $response->assertOk()
        ->assertJsonPath('unread_count', 0);

    expect($admin->unreadNotifications()->count())->toBe(0);
});

// ----------------------------------------------------------
// 6. Access control for bell endpoints
// ----------------------------------------------------------

test('client users cannot access admin notification endpoints', function () {
    $client = createClient();

    $this->actingAs($client)
        ->getJson(route('admin.notifications.index'))
        ->assertForbidden();

    $this->actingAs($client)
        ->postJson(route('admin.notifications.read-all'))
        ->assertForbidden();
});

test('guests are redirected when accessing admin notification endpoints', function () {
    $this->get(route('admin.notifications.index'))
        ->assertRedirect(route('login'));

    $this->post(route('admin.notifications.read-all'))
        ->assertRedirect(route('login'));
});

// ----------------------------------------------------------
// 7. Database payload shape
// ----------------------------------------------------------

test('database notification payload contains all required fields', function () {
    $admin = createAdmin();
    $order = Order::factory()->create([
        'order_number' => 'ZD-PAYLOAD-001',
        'customer_name' => 'Payload Test',
        'total' => 150.00,
        'fulfillment_type' => 'delivery',
    ]);

    $admin->notify(new NewOrderPlaced($order));

    $notification = $admin->notifications()->first();
    $data = $notification->data;

    expect($data)->toHaveKeys([
        'order_id',
        'order_number',
        'customer_name',
        'total',
        'fulfillment_type',
        'url',
    ]);

    expect($data['order_id'])->toBe($order->id)
        ->and($data['order_number'])->toBe('ZD-PAYLOAD-001')
        ->and($data['customer_name'])->toBe('Payload Test')
        ->and((float) $data['total'])->toBe(150.0)
        ->and($data['fulfillment_type'])->toBe('delivery')
        ->and($data['url'])->toContain('/admin/orders/');
});
