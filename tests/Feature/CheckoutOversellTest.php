<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;

beforeEach(function () {
    $this->seed(\Database\Seeders\ProductSeeder::class);
});

function checkoutOrderPayload(array $overrides = []): array
{
    return array_merge([
        'customer_name' => 'Test Client',
        'customer_phone' => '555-000-1234',
        'customer_email' => 'client@example.com',
        'fulfillment_type' => 'pickup',
        'notes' => null,
    ], $overrides);
}

test('rejects checkout when the last unit is sold during concurrent carts and persists only one order', function () {
    $product = Product::where('category', 'classic')->where('is_active', true)->firstOrFail();
    $product->update(['stock' => 1]);

    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA)->post(route('cart.add'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ])->assertRedirect();

    $this->actingAs($userB)->post(route('cart.add'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ])->assertRedirect();

    $firstResponse = $this->actingAs($userA)->post(route('checkout.store'), checkoutOrderPayload([
        'customer_name' => 'Buyer One',
    ]));

    $firstOrder = Order::first();
    expect($firstOrder)->not->toBeNull();
    $firstResponse->assertRedirect(route('orders.show', $firstOrder->order_number));

    $product->refresh();
    expect($product->stock)->toBe(0)
        ->and(Order::count())->toBe(1);

    $secondResponse = $this->actingAs($userB)
        ->from(route('checkout.index'))
        ->post(route('checkout.store'), checkoutOrderPayload([
            'customer_name' => 'Buyer Two',
        ]));

    $secondResponse->assertRedirect(route('cart.index'));
    $secondResponse->assertSessionHas('error');
    expect(session('error'))->toContain($product->name)
        ->toContain('just sold out or doesn\'t have enough stock');

    $product->refresh();
    expect($product->stock)->toBe(0)
        ->and(Order::count())->toBe(1)
        ->and($userB->fresh()->orders()->count())->toBe(0);
});

test('rejects box checkout when shared component stock is insufficient and leaves component stock unchanged', function () {
    $box = Product::where('category', 'boxes')->where('slug', 'zeus-signature-6-pack')->with('items')->firstOrFail();
    $component = $box->items->firstOrFail();
    $requiredPerBox = (int) ($component->pivot->quantity ?? 1);

    $component->update(['stock' => $requiredPerBox]);

    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA)->post(route('cart.add'), ['product_id' => $box->id, 'quantity' => 1])->assertRedirect();
    $this->actingAs($userB)->post(route('cart.add'), ['product_id' => $box->id, 'quantity' => 1])->assertRedirect();

    $this->actingAs($userA)->post(route('checkout.store'), checkoutOrderPayload())->assertRedirect();

    $component->refresh();
    expect($component->stock)->toBe(0)
        ->and(Order::count())->toBe(1);

    $response = $this->actingAs($userB)->post(route('checkout.store'), checkoutOrderPayload([
        'customer_name' => 'Late Buyer',
    ]));

    $response->assertRedirect(route('cart.index'));
    $response->assertSessionHas('error');

    $component->refresh();
    expect($component->stock)->toBe(0)
        ->and($component->stock)->toBeGreaterThanOrEqual(0)
        ->and(Order::count())->toBe(1);
});

test('validates combined direct and box quantities against the same donut stock', function () {
    $box = Product::where('category', 'boxes')->where('slug', 'zeus-signature-6-pack')->with('items')->firstOrFail();
    $component = $box->items->firstOrFail();
    $requiredPerBox = (int) ($component->pivot->quantity ?? 1);

    $component->update(['stock' => $requiredPerBox]);

    $user = User::factory()->create();

    $this->actingAs($user)->post(route('cart.add'), ['product_id' => $component->id, 'quantity' => 1])->assertRedirect();
    $this->actingAs($user)->post(route('cart.add'), ['product_id' => $box->id, 'quantity' => 1])->assertRedirect();

    $response = $this->actingAs($user)
        ->from(route('checkout.index'))
        ->post(route('checkout.store'), checkoutOrderPayload());

    $response->assertRedirect(route('cart.index'));
    $response->assertSessionHas('error');
    expect(session('error'))->toContain($component->name);

    $component->refresh();
    expect($component->stock)->toBe($requiredPerBox)
        ->and(Order::count())->toBe(0);
});

test('allows checkout for products with null stock', function () {
    $product = Product::create([
        'name' => 'Unlimited Zeus Brew',
        'slug' => 'unlimited-zeus-brew',
        'description' => 'Always available drink',
        'image' => null,
        'category' => 'classic',
        'price' => 4.50,
        'stock' => null,
        'is_active' => true,
        'is_featured' => false,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)->post(route('cart.add'), [
        'product_id' => $product->id,
        'quantity' => 2,
    ])->assertRedirect();

    $response = $this->actingAs($user)->post(route('checkout.store'), checkoutOrderPayload());

    $order = Order::first();
    expect($order)->not->toBeNull();
    $response->assertRedirect(route('orders.show', $order->order_number));

    $product->refresh();
    expect($product->stock)->toBeNull()
        ->and($order->details()->count())->toBe(1);
});