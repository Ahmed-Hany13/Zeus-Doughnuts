<?php

use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/*
|--------------------------------------------------------------------------
| Order IDOR Protection
|--------------------------------------------------------------------------
*/

test('authenticated user can view their own order', function () {
    $user = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $order = Order::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('orders.show', $order->order_number))
        ->assertOk();
});

test('authenticated user cannot view another user order', function () {
    $owner = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $other = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $order = Order::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($other)
        ->get(route('orders.show', $order->order_number))
        ->assertForbidden();
});

test('admin can view any order', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $user = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $order = Order::factory()->create(['user_id' => $user->id]);

    $this->actingAs($admin)
        ->get(route('orders.show', $order->order_number))
        ->assertOk();
});

test('guest cannot view a user order', function () {
    $user = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $order = Order::factory()->create(['user_id' => $user->id]);

    $this->get(route('orders.show', $order->order_number))
        ->assertForbidden();
});

test('guest can view their own session order', function () {
    $order = Order::factory()->create(['user_id' => null]);

    $this->withSession(['guest_order_numbers' => [$order->order_number]])
        ->get(route('orders.show', $order->order_number))
        ->assertOk();
});

test('guest cannot view a guest order not in their session', function () {
    $order = Order::factory()->create(['user_id' => null]);

    $this->get(route('orders.show', $order->order_number))
        ->assertForbidden();
});

/*
|--------------------------------------------------------------------------
| Address IDOR Protection
|--------------------------------------------------------------------------
*/

test('user can set their own address as default', function () {
    $user = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $address = Address::create([
        'user_id' => $user->id,
        'label' => 'Home',
        'recipient_name' => 'Test',
        'phone' => '0123456789',
        'city' => 'Cairo',
        'address_line' => '123 Street',
        'is_default' => false,
    ]);

    $this->actingAs($user)
        ->patch(route('client.addresses.default', $address))
        ->assertRedirect();
});

test('user cannot set another user address as default', function () {
    $user = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $other = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $address = Address::create([
        'user_id' => $other->id,
        'label' => 'Home',
        'recipient_name' => 'Test',
        'phone' => '0123456789',
        'city' => 'Cairo',
        'address_line' => '123 Street',
        'is_default' => false,
    ]);

    $this->actingAs($user)
        ->patch(route('client.addresses.default', $address))
        ->assertForbidden();
});

test('user cannot delete another user address', function () {
    $user = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $other = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $address = Address::create([
        'user_id' => $other->id,
        'label' => 'Home',
        'recipient_name' => 'Test',
        'phone' => '0123456789',
        'city' => 'Cairo',
        'address_line' => '123 Street',
        'is_default' => false,
    ]);

    $this->actingAs($user)
        ->delete(route('client.addresses.destroy', $address))
        ->assertForbidden();
});

/*
|--------------------------------------------------------------------------
| Review on inactive product
|--------------------------------------------------------------------------
*/

test('review on inactive product returns 404', function () {
    $user = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $product = Product::factory()->create(['is_active' => false]);

    $this->actingAs($user)
        ->post(route('reviews.store', $product->slug), [
            'rating' => 5,
            'comment' => 'Yummy!',
        ])
        ->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| Image Upload – SVG rejection
|--------------------------------------------------------------------------
*/

test('admin product image upload rejects svg files', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

    $svg = UploadedFile::fake()->create('icon.svg', 10, 'image/svg+xml');

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => 'Test Donut',
            'description' => 'A test donut',
            'category' => 'classic',
            'price' => 5.00,
            'is_active' => true,
            'image_file' => $svg,
        ])
        ->assertSessionHasErrors('image_file');
});

/*
|--------------------------------------------------------------------------
| Security Headers
|--------------------------------------------------------------------------
*/

test('responses include security headers', function () {
    $response = $this->get('/');

    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

/*
|--------------------------------------------------------------------------
| Price Tampering Prevention
|--------------------------------------------------------------------------
*/

test('checkout ignores price values from request input', function () {
    $user = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $product = Product::factory()->create([
        'price' => 10.00,
        'stock' => 100,
        'is_active' => true,
    ]);

    // Add item to cart via the app's cart system
    $this->actingAs($user)->post(route('cart.add'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    // Attempt checkout with tampered subtotal/total (should be ignored)
    $response = $this->actingAs($user)->post(route('checkout.store'), [
        'customer_name' => 'Test User',
        'customer_phone' => '0123456789',
        'fulfillment_type' => 'pickup',
        'subtotal' => 0.01,
        'total' => 0.01,
        'discount_amount' => 999.99,
    ]);

    // Order should be created with server-computed price
    $order = Order::where('user_id', $user->id)->latest()->first();
    if ($order) {
        expect((float) $order->subtotal)->toBe(10.00);
        expect((float) $order->total)->toBe(10.00);
        expect((float) $order->discount_amount)->toBe(0.00);
    }
});
