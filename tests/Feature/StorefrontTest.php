<?php

use App\Enums\ProductCategory;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

beforeEach(function () {
    $this->seed(\Database\Seeders\ProductSeeder::class);
});

test('storefront homepage renders with products, categories and featured items', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('TRY OUR BEST')
        ->assertSee('DOUGHNUTS IN TOWN')
        ->assertSee('Traditional Glazed')
        ->assertSee('Zeus Pink Berry');
});

test('homepage shows active custom boxes separately while keeping fixed boxes and other products in the menu', function () {
    $customBox = Product::factory()->create([
        'name' => 'Build Your Own Box Test',
        'category' => ProductCategory::Boxes,
        'is_custom_box' => true,
        'is_featured' => true,
        'box_size' => 3,
        'allowed_categories' => ['classic'],
        'price' => 135.00,
        'is_active' => true,
    ]);
    $inactiveCustomBox = Product::factory()->create([
        'name' => 'Inactive Custom Box Test',
        'category' => ProductCategory::Boxes,
        'is_custom_box' => true,
        'box_size' => 4,
        'allowed_categories' => ['classic'],
        'is_active' => false,
    ]);

    $response = $this->get('/');
    $products = $response->viewData('products');

    $response->assertOk()
        ->assertSee('id="custom-boxes"', false)
        ->assertSee('Build Your Own Box')
        ->assertSee($customBox->name)
        ->assertSee('Pick 3 flavors')
        ->assertSee(format_currency($customBox->price))
        ->assertSee('Customize Box (3)')
        ->assertSee('return_to=%2F%23custom-boxes', false)
        ->assertDontSee($inactiveCustomBox->name);

    expect($products->contains(fn (Product $product) => $product->id === $customBox->id))->toBeFalse()
        ->and($products->contains(fn (Product $product) => $product->slug === 'zeus-signature-6-pack'))->toBeTrue()
        ->and($products->contains(fn (Product $product) => $product->slug === 'zeus-chocolate-chip-cookie'))->toBeTrue()
        ->and($response->viewData('featuredProducts')->contains(fn (Product $product) => $product->id === $customBox->id))->toBeFalse()
        ->and($response->viewData('boxes')->every(fn (Product $product) => $product->isFixedBox()))->toBeTrue()
        ->and($response->viewData('customBoxes')->pluck('id'))->toContain($customBox->id)
        ->not->toContain($inactiveCustomBox->id);
});

test('custom boxes are excluded from all ajax menu categories and search results', function () {
    $customBox = Product::factory()->create([
        'name' => 'Unique Custom Box Search Result',
        'category' => ProductCategory::Boxes,
        'is_custom_box' => true,
        'box_size' => 3,
        'allowed_categories' => ['classic'],
    ]);

    $urls = ['/'];

    foreach (ProductCategory::cases() as $category) {
        $urls[] = '/?category='.$category->value;
    }

    $urls[] = '/?search='.urlencode($customBox->name);

    foreach ($urls as $url) {
        $response = $this->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ])->get($url);

        $response->assertOk();
        expect($response->json('html'))->not->toContain($customBox->name);
    }

    $searchPage = $this->flushHeaders()->get('/menu?search='.urlencode($customBox->name));
    $searchPage->assertOk()
        ->assertDontSee('id="custom-boxes"', false);

    expect($searchPage->viewData('products')->contains(fn (Product $product) => $product->id === $customBox->id))->toBeFalse();

    $boxesResponse = $this->withHeaders([
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ])->get('/?category=boxes');

    expect($boxesResponse->json('html'))->toContain('Hera')
        ->and($boxesResponse->json('html'))->not->toContain($customBox->name);
});

test('custom boxes section is omitted when there are no active custom boxes', function () {
    Product::factory()->create([
        'category' => ProductCategory::Boxes,
        'is_custom_box' => true,
        'is_active' => false,
        'box_size' => 3,
        'allowed_categories' => ['classic'],
    ]);

    $response = $this->get('/');

    $response->assertOk()
        ->assertDontSee('id="custom-boxes"', false);

    expect($response->viewData('customBoxes'))->toBeEmpty();
});

test('can filter products by category', function () {
    $response = $this->get('/?category=filled');

    $response->assertOk()
        ->assertSee('Mount Olympus Boston Creme');

    $products = $response->viewData('products');
    expect($products->pluck('name'))->toContain('Mount Olympus Boston Creme')
        ->not->toContain('Traditional Glazed');
});

test('cookies category lists and filters its seeded products idempotently', function () {
    $this->seed(\Database\Seeders\ProductSeeder::class);

    $response = $this->get('/?category=cookies');
    $response->assertOk()
        ->assertSeeInOrder(['ALL FLAVORS', 'CLASSIC', 'FILLED', 'COOKIES', 'BOXES'])
        ->assertSee('category=cookies#menu')
        ->assertSee('Olympus Chocolate Chip Cookie')
        ->assertSee('Double Chocolate Sea Salt Cookie');

    expect($response->viewData('categories'))->toBe([
        ProductCategory::Classic,
        ProductCategory::Filled,
        ProductCategory::Cookies,
        ProductCategory::Boxes,
    ]);

    $cookieProducts = $response->viewData('products');
    expect($cookieProducts->pluck('slug')->all())
        ->toContain('zeus-chocolate-chip-cookie')
        ->toContain('double-chocolate-sea-salt-cookie')
        ->not->toContain('traditional-glazed');

    expect(Product::where('category', 'cookies')->count())->toBe(2)
        ->and($cookieProducts->every(fn (Product $product) => $product->is_active))->toBeTrue();
});

test('can search products by name or description', function () {
    $response = $this->get('/?search=pistachio');

    $response->assertOk()
        ->assertSee('Pistachio');
});

test('product detail page displays product information and reviews', function () {
    $product = Product::where('slug', 'zeus-signature-pink-berry')->first();

    $response = $this->get(route('products.show', $product->slug));

    $response->assertOk()
        ->assertSee($product->name)
        ->assertSee('Customer Reviews');
});

test('box detail page shows fixed composition and derived availability', function () {
    $box = Product::where('slug', 'zeus-signature-6-pack')->first();

    $response = $this->get(route('products.show', $box->slug));

    $response->assertOk()
        ->assertSee($box->name)
        ->assertSee('Curated Box Contents')
        ->assertSee('Fixed Recipe');
});

test('can add products to basket as a guest', function () {
    $donut = Product::where('category', 'classic')->first();

    $response = $this->post(route('cart.add'), [
        'product_id' => $donut->id,
        'quantity' => 2,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $cartResponse = $this->get(route('cart.index'));
    $cartResponse->assertOk()
        ->assertSee($donut->name)
        ->assertSee('2');
});

test('can apply and remove coupon in cart', function () {
    $donut = Product::where('category', 'classic')->first();

    // Add 10 doughnuts to ensure min order amount
    $this->post(route('cart.add'), [
        'product_id' => $donut->id,
        'quantity' => 10,
    ]);

    $couponResponse = $this->post(route('cart.coupon.apply'), [
        'code' => 'ZEUS10',
    ]);

    $couponResponse->assertRedirect();
    $couponResponse->assertSessionHas('success');

    $cartView = $this->get(route('cart.index'));
    $cartView->assertOk()
        ->assertSee('ZEUS10');

    $removeResponse = $this->delete(route('cart.coupon.remove'));
    $removeResponse->assertRedirect();
    $removeResponse->assertSessionHas('success');
});

test('guest can place a cash delivery order and stock is decremented', function () {
    $donut = Product::where('category', 'classic')->first();
    $initialStock = $donut->stock;

    $this->post(route('cart.add'), [
        'product_id' => $donut->id,
        'quantity' => 2,
    ]);

    $checkoutResponse = $this->post(route('checkout.store'), [
        'customer_name' => 'Alexander the Great',
        'customer_phone' => '+1 (555) 777-9999',
        'customer_email' => 'alex@olympus.gr',
        'fulfillment_type' => 'delivery',
        'delivery_address' => '1 Acropolis Crest',
        'delivery_notes' => 'Leave near the pillars',
        'notes' => 'Extra napkins please',
    ]);

    $donut->refresh();
    expect($donut->stock)->toBe($initialStock - 2);

    $order = Order::latest()->first();
    expect($order)->not->toBeNull();
    expect($order->customer_name)->toBe('Alexander the Great');
    expect($order->delivery_city)->toBe('Suez');
    expect($order->payment_method)->toBe('cash');
    expect($order->payment_status)->toBe('unpaid');
    expect($order->details->count())->toBe(1);

    $checkoutResponse->assertRedirect(route('orders.show', $order->order_number));

    $receiptResponse = $this->get(route('orders.show', $order->order_number));
    $receiptResponse->assertOk()
        ->assertSee($order->order_number)
        ->assertSee('Alexander the Great');
});

test('ordering a box decrements stock of constituent doughnuts', function () {
    $box = Product::where('slug', 'heras-berry-trio-box-of-3')->with('items')->first();

    $component = $box->items->first();
    $initialStock = $component->stock;
    $requiredPerBox = $component->pivot->quantity;

    $this->post(route('cart.add'), [
        'product_id' => $box->id,
        'quantity' => 1,
    ]);

    $checkoutResponse = $this->post(route('checkout.store'), [
        'customer_name' => 'Hera Queen',
        'customer_phone' => '+1 (555) 333-4444',
        'fulfillment_type' => 'pickup',
    ]);

    $checkoutResponse->assertRedirect();

    $component->refresh();
    expect($component->stock)->toBe($initialStock - $requiredPerBox);
});

test('authenticated client can view dashboard and save addresses', function () {
    $client = User::factory()->create(['role' => 'client']);

    $response = $this->actingAs($client)->get(route('client.dashboard'));
    $response->assertOk()
        ->assertSee('Welcome back, '.$client->name);

    $addressResponse = $this->actingAs($client)->post(route('client.addresses.store'), [
        'label' => 'Olympus Palace',
        'recipient_name' => $client->name,
        'phone' => '+1 (555) 222-1111',
        'city' => 'Thessaloniki',
        'address_line' => '42 Seafront Blvd',
    ]);

    $addressResponse->assertRedirect();
    $client->refresh();
    expect($client->addresses->count())->toBe(1);
    expect($client->addresses->first()->is_default)->toBeTrue();
});
test('ajax category filter returns json with only matching filled products', function () {
    $response = $this->withHeaders([
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ])->get('/?category=filled');

    $response->assertOk()
        ->assertJsonStructure(['html', 'category', 'search', 'count'])
        ->assertJsonPath('category', 'filled')
        ->assertJsonPath('search', '');

    $data = $response->json();
    expect($data['count'])->toBeGreaterThan(0);
    expect($data['html'])->toContain('Mount Olympus Boston Creme')
        ->and($data['html'])->not->toContain('Traditional Glazed');
});

test('ajax search returns json with only matching products', function () {
    $response = $this->withHeaders([
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ])->get('/?search=pistachio');

    $response->assertOk()
        ->assertJsonStructure(['html', 'category', 'search', 'count'])
        ->assertJsonPath('search', 'pistachio');

    $data = $response->json();
    expect($data['count'])->toBeGreaterThan(0);
    expect($data['html'])->toContain('Pistachio');
});

test('ajax combined category and search returns filtered json results', function () {
    $response = $this->withHeaders([
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ])->get('/?category=filled&search=Pistachio');

    $response->assertOk()
        ->assertJsonStructure(['html', 'category', 'search', 'count'])
        ->assertJsonPath('category', 'filled')
        ->assertJsonPath('search', 'Pistachio');

    $data = $response->json();
    expect($data['count'])->toBe(1);
    expect($data['html'])->toContain('Aegina Pistachio Custard')
        ->and($data['html'])->not->toContain('Mount Olympus Boston Creme');
});

test('ajax empty result returns count zero and empty state', function () {
    $response = $this->withHeaders([
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ])->get('/?search=zzzz-no-donut-match');

    $response->assertOk()
        ->assertJsonStructure(['html', 'category', 'search', 'count'])
        ->assertJsonPath('count', 0);

    expect($response->json('html'))->toContain('No donuts found');
});

test('normal storefront request still returns full page', function () {
    $response = $this->get('/?category=filled&search=Pistachio');

    $response->assertOk()
        ->assertViewIs('welcome')
        ->assertSee('TRY OUR BEST')
        ->assertSee('Pistachio');

    expect($response->headers->get('content-type'))->toContain('text/html');
});

test('applying a valid coupon on the checkout page shows the discount and the order total is discounted', function () {
    $donut = Product::where('category', 'classic')->where('is_active', true)->firstOrFail();
    $coupon = Coupon::factory()->create([
        'code' => 'SAVE5',
        'type' => 'fixed',
        'value' => 5.00,
        'min_order_amount' => 0,
        'max_uses' => null,
        'is_active' => true,
    ]);

    $this->post(route('cart.add'), [
        'product_id' => $donut->id,
        'quantity' => 2,
    ])->assertRedirect();

    $this->postJson(route('cart.coupon.apply'), [
        'code' => 'SAVE5',
    ])->assertOk()->assertJsonPath('success', true);

    $subtotal = round($donut->price * 2, 2);
    $discount = min($subtotal, 5.00);
    $total = max(0.0, round($subtotal - $discount, 2));

    $this->get(route('checkout.index'))
        ->assertOk()
        ->assertSee('SAVE5')
        ->assertSee('Discount')
        ->assertSee('E£'.number_format($discount, 2))
        ->assertSee('E£'.number_format($total, 2));

    $checkoutResponse = $this->post(route('checkout.store'), [
        'customer_name' => 'Coupon Tester',
        'customer_phone' => '+1 (555) 000-1111',
        'customer_email' => 'coupon@test.dev',
        'fulfillment_type' => 'delivery',
        'delivery_address' => '10 Nile Street',
    ]);

    $order = Order::latest()->first();
    expect($order)->not->toBeNull();
    expect((float) $order->discount_amount)->toBe($discount);
    expect((float) $order->total)->toBe($total);
    expect($order->coupon_id)->toBe($coupon->id);
    expect($order->delivery_city)->toBe('Suez');

    $checkoutResponse->assertRedirect(route('orders.show', $order->order_number));
});
