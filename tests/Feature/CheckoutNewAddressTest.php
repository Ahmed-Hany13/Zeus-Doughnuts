<?php

use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

beforeEach(function () {
    $this->seed(\Database\Seeders\ProductSeeder::class);
});

function addCheckoutProductToCart($testCase, int $quantity = 1): Product
{
    $product = Product::where('is_active', true)->where('category', 'classic')->where('stock', '>', 0)->firstOrFail();

    $testCase->post(route('cart.add'), [
        'product_id' => $product->id,
        'quantity' => $quantity,
    ])->assertRedirect();

    return $product;
}

function checkoutPayload(array $overrides = []): array
{
    return array_merge([
        'customer_name' => 'Test Client',
        'customer_phone' => '555-000-1234',
        'customer_email' => 'client@example.com',
        'fulfillment_type' => 'delivery',
        'address_id' => '',
        'delivery_address' => '12 Zeus Street',
        'delivery_notes' => 'Leave at door',
        'notes' => null,
        'save_address' => '1',
    ], $overrides);
}

test('checkout with a new address and save checkbox creates an address for the user', function () {
    $user = User::factory()->create();

    addCheckoutProductToCart($this->actingAs($user));

    $response = $this->actingAs($user)->post(route('checkout.store'), checkoutPayload([
        'save_address' => '1',
    ]));

    $order = Order::first();
    expect($order)->not->toBeNull();
    $response->assertRedirect(route('orders.show', $order->order_number));
    expect($order->delivery_city)->toBe('Suez');

    $address = Address::where('user_id', $user->id)->first();
    expect($address)->not->toBeNull()
        ->and($address->city)->toBe('Suez')
        ->and($address->address_line)->toBe('12 Zeus Street')
        ->and($address->notes)->toBe('Leave at door')
        ->and($address->recipient_name)->toBe('Test Client')
        ->and($address->phone)->toBe('555-000-1234')
        ->and($address->label)->toBe('Home')
        ->and($address->is_default)->toBeTrue();
});

test('checkout with a new address and save checkbox off does not create an address', function () {
    $user = User::factory()->create();

    addCheckoutProductToCart($this->actingAs($user));

    $response = $this->actingAs($user)->post(route('checkout.store'), checkoutPayload([
        'save_address' => null,
    ]));

    $order = Order::first();
    expect($order)->not->toBeNull();
    $response->assertRedirect(route('orders.show', $order->order_number));
    expect($order->delivery_city)->toBe('Suez');
    expect(Address::where('user_id', $user->id)->count())->toBe(0);
});

test('checkout with duplicate city and street does not create a second address', function () {
    $user = User::factory()->create();

    Address::create([
        'user_id' => $user->id,
        'label' => 'Athens',
        'recipient_name' => 'Existing',
        'phone' => '111-111-1111',
        'city' => '  athens  ',
        'address_line' => '  12 Zeus Street ',
        'notes' => null,
        'is_default' => true,
    ]);

    addCheckoutProductToCart($this->actingAs($user));

    $response = $this->actingAs($user)->post(route('checkout.store'), checkoutPayload([
        'delivery_address' => '12 zeus street',
        'save_address' => '1',
    ]));

    $order = Order::first();
    expect($order)->not->toBeNull();
    $response->assertRedirect(route('orders.show', $order->order_number));
    expect($order->delivery_city)->toBe('Suez');
    expect(Address::where('user_id', $user->id)->count())->toBe(1);
});

test('checkout rejects an address_id that belongs to another user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $otherAddress = Address::create([
        'user_id' => $otherUser->id,
        'label' => 'Other',
        'recipient_name' => 'Other Person',
        'phone' => '222-222-2222',
        'city' => 'Piraeus',
        'address_line' => '99 Harbor Road',
        'notes' => null,
        'is_default' => true,
    ]);

    addCheckoutProductToCart($this->actingAs($user));

    $response = $this->from(route('checkout.index'))->actingAs($user)->post(route('checkout.store'), checkoutPayload([
        'address_id' => $otherAddress->id,
        'delivery_address' => '99 Harbor Road',
    ]));

    $response->assertRedirect(route('checkout.index'));
    $response->assertSessionHasErrors('address_id');
    expect(Order::count())->toBe(0);
    expect(Address::where('user_id', $user->id)->count())->toBe(0);
});

test('guest checkout still works and saves nothing', function () {
    addCheckoutProductToCart($this);

    $response = $this->post(route('checkout.store'), checkoutPayload([
        'fulfillment_type' => 'pickup',
        'address_id' => '',
        'delivery_address' => null,
        'save_address' => '1',
    ]));

    $order = Order::first();
    expect($order)->not->toBeNull()
        ->and($order->user_id)->toBeNull()
        ->and($order->delivery_city)->toBeNull();
    $response->assertRedirect(route('orders.show', $order->order_number));
    expect(Address::count())->toBe(0);
});

test('pickup order saves no address for authenticated user', function () {
    $user = User::factory()->create();

    addCheckoutProductToCart($this->actingAs($user));

    $response = $this->actingAs($user)->post(route('checkout.store'), checkoutPayload([
        'fulfillment_type' => 'pickup',
        'address_id' => '',
        'delivery_address' => null,
        'save_address' => '1',
    ]));

    $order = Order::first();
    expect($order)->not->toBeNull()
        ->and($order->delivery_city)->toBeNull();
    $response->assertRedirect(route('orders.show', $order->order_number));
    expect(Address::where('user_id', $user->id)->count())->toBe(0);
});
