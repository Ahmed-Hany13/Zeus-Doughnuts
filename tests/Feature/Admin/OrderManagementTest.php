<?php

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
});

test('admin can view paginated orders with filters and search', function () {
    $order1 = Order::factory()->create([
        'order_number' => 'ZD-TEST-001',
        'customer_name' => 'Zeus Thunder',
        'status' => 'pending',
        'fulfillment_type' => 'delivery',
        'payment_status' => 'unpaid',
    ]);

    $order2 = Order::factory()->create([
        'order_number' => 'ZD-TEST-002',
        'customer_name' => 'Apollo Sun',
        'status' => 'completed',
        'fulfillment_type' => 'pickup',
        'payment_status' => 'paid',
    ]);

    // Search by order number
    $response = $this->actingAs($this->admin)->get(route('admin.orders.index', ['search' => 'ZD-TEST-001']));
    $response->assertOk()
        ->assertSee('ZD-TEST-001')
        ->assertDontSee('ZD-TEST-002');

    // Filter by status
    $statusResponse = $this->actingAs($this->admin)->get(route('admin.orders.index', ['status' => 'completed']));
    $statusResponse->assertOk()
        ->assertSee('ZD-TEST-002')
        ->assertDontSee('ZD-TEST-001');
});

test('orders index renders the full page for a normal request', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.orders.index'));

    $response->assertOk()
        ->assertViewIs('admin.orders.index')
        ->assertSee('orders-table-container')
        ->assertSee('orders-total-count')
        ->assertSee('data-refresh-seconds');
});

test('ajax orders refresh returns filtered table rows, pagination, totals, and pending count', function () {
    foreach (range(1, 11) as $number) {
        Order::factory()->create([
            'order_number' => sprintf('ZD-REFRESH-%02d', $number),
            'customer_name' => 'Refresh Customer',
            'status' => 'pending',
            'fulfillment_type' => 'delivery',
            'payment_status' => 'unpaid',
            'created_at' => now()->subMinutes($number),
        ]);
    }

    Order::factory()->create([
        'order_number' => 'ZD-REFRESH-WRONG-STATUS',
        'customer_name' => 'Refresh Customer',
        'status' => 'completed',
        'fulfillment_type' => 'delivery',
        'payment_status' => 'unpaid',
    ]);

    Order::factory()->create([
        'order_number' => 'ZD-REFRESH-WRONG-FULFILLMENT',
        'customer_name' => 'Refresh Customer',
        'status' => 'pending',
        'fulfillment_type' => 'pickup',
        'payment_status' => 'unpaid',
    ]);

    Order::factory()->create([
        'order_number' => 'ZD-REFRESH-WRONG-PAYMENT',
        'customer_name' => 'Refresh Customer',
        'status' => 'pending',
        'fulfillment_type' => 'delivery',
        'payment_status' => 'paid',
    ]);

    Order::factory()->create([
        'order_number' => 'ZD-REFRESH-WRONG-SEARCH',
        'customer_name' => 'Different Customer',
        'status' => 'pending',
        'fulfillment_type' => 'delivery',
        'payment_status' => 'unpaid',
    ]);

    $response = $this->actingAs($this->admin)
        ->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ])
        ->get(route('admin.orders.index', [
            'search' => 'Refresh Customer',
            'status' => 'pending',
            'fulfillment_type' => 'delivery',
            'payment_status' => 'unpaid',
            'page' => 2,
        ]));

    $response->assertOk()
        ->assertJsonStructure(['html', 'total', 'pending_count', 'updated_at'])
        ->assertJsonPath('total', 11)
        ->assertJsonPath('pending_count', 14);

    $html = $response->json('html');
    expect($html)->toContain('ZD-REFRESH-11');
    expect($html)->not->toContain('ZD-REFRESH-01');
    expect($html)->not->toContain('ZD-REFRESH-WRONG-STATUS');
    expect($html)->not->toContain('ZD-REFRESH-WRONG-FULFILLMENT');
    expect($html)->not->toContain('ZD-REFRESH-WRONG-PAYMENT');
    expect($html)->not->toContain('ZD-REFRESH-WRONG-SEARCH');
    expect($html)->toContain('page=1');
    expect($html)->toContain('status=pending');
});

test('ajax orders refresh remains protected from guests and clients', function () {
    $url = route('admin.orders.index');
    $headers = [
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ];

    $this->withHeaders($headers)->get($url)->assertUnauthorized();

    $client = User::factory()->create([
        'role' => 'client',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($client)->withHeaders($headers)->get($url)->assertForbidden();
});

test('admin can view order details page', function () {
    $product = Product::factory()->create(['name' => 'Olympus Doughnut', 'price' => 5.00]);

    $order = Order::factory()->create([
        'order_number' => 'ZD-VIEW-123',
        'customer_name' => 'Hermes Fast',
        'status' => 'pending',
    ]);

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'unit_price' => 5.00,
        'quantity' => 3,
        'line_total' => 15.00,
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.orders.show', $order));
    $response->assertOk()
        ->assertSee('ZD-VIEW-123')
        ->assertSee('Hermes Fast')
        ->assertSee('Olympus Doughnut');
});

test('admin can transition order through valid statuses only', function () {
    $order = Order::factory()->create(['status' => 'pending']);

    // Valid: pending -> confirmed
    $this->actingAs($this->admin)
        ->patch(route('admin.orders.update-status', $order), ['status' => 'confirmed'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $order->refresh();
    expect($order->status)->toBe('confirmed');

    // Invalid: confirmed -> completed (must go through delivery/pickup)
    $this->actingAs($this->admin)
        ->patch(route('admin.orders.update-status', $order), ['status' => 'completed'])
        ->assertRedirect()
        ->assertSessionHas('error');

    $order->refresh();
    expect($order->status)->toBe('confirmed');
});

test('admin can mark order as paid', function () {
    $order = Order::factory()->create(['payment_status' => 'unpaid']);

    $this->actingAs($this->admin)
        ->patch(route('admin.orders.mark-paid', $order))
        ->assertRedirect()
        ->assertSessionHas('success');

    $order->refresh();
    expect($order->payment_status)->toBe('paid');
});

test('order cancellation restores regular product inventory inside a transaction', function () {
    $product = Product::factory()->create([
        'category' => 'classic',
        'stock' => 10,
    ]);

    $order = Order::factory()->create(['status' => 'pending']);

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'unit_price' => 3.00,
        'quantity' => 4,
        'line_total' => 12.00,
    ]);

    $this->actingAs($this->admin)
        ->patch(route('admin.orders.update-status', $order), ['status' => 'cancelled'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $order->refresh();
    $product->refresh();

    expect($order->status)->toBe('cancelled');
    expect($product->stock)->toBe(14); // 10 + 4
});

test('order cancellation restores box constituent products based on pivot quantity', function () {
    $component = Product::factory()->create([
        'category' => 'classic',
        'stock' => 20,
    ]);

    $box = Product::factory()->create([
        'category' => 'boxes',
        'stock' => null,
    ]);
    $box->items()->attach($component->id, ['quantity' => 3]);

    $order = Order::factory()->create(['status' => 'confirmed']);

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $box->id,
        'product_name' => $box->name,
        'unit_price' => 15.00,
        'quantity' => 2, // 2 boxes * 3 components = 6 components
        'line_total' => 30.00,
    ]);

    $this->actingAs($this->admin)
        ->patch(route('admin.orders.update-status', $order), ['status' => 'cancelled'])
        ->assertRedirect();

    $component->refresh();
    expect($component->stock)->toBe(26); // 20 + (2 * 3) = 26
});

test('order cancellation skips null stock products and does not restore twice if cancelled again', function () {
    $unlimited = Product::factory()->create([
        'category' => 'classic',
        'stock' => null,
    ]);

    $limited = Product::factory()->create([
        'category' => 'classic',
        'stock' => 5,
    ]);

    $order = Order::factory()->create(['status' => 'pending']);

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $unlimited->id,
        'product_name' => $unlimited->name,
        'unit_price' => 2.00,
        'quantity' => 10,
        'line_total' => 20.00,
    ]);

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $limited->id,
        'product_name' => $limited->name,
        'unit_price' => 2.00,
        'quantity' => 3,
        'line_total' => 6.00,
    ]);

    // First cancel
    $this->actingAs($this->admin)
        ->patch(route('admin.orders.update-status', $order), ['status' => 'cancelled']);

    $unlimited->refresh();
    $limited->refresh();
    expect($unlimited->stock)->toBeNull();
    expect($limited->stock)->toBe(8); // 5 + 3

    // Attempt second cancel on already cancelled order (terminal transition rejected)
    $this->actingAs($this->admin)
        ->patch(route('admin.orders.update-status', $order), ['status' => 'cancelled']);

    $limited->refresh();
    expect($limited->stock)->toBe(8); // Must still be 8, NOT 11!
});
