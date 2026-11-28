<?php

use App\Enums\ProductCategory;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\CustomBoxReturnUrl;

function makeAdmin(): User
{
    return User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
}

function makeCustomBox(array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'name' => 'Build Your Own Box',
        'category' => ProductCategory::Boxes,
        'price' => 120.00,
        'stock' => null,
        'is_active' => true,
        'is_custom_box' => true,
        'box_size' => 3,
        'allowed_categories' => ['classic', 'filled'],
        'allow_duplicates' => false,
    ], $overrides));
}

test('admin can create and edit a custom box with valid fields', function () {
    $admin = makeAdmin();

    $createResponse = $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'Zeus Custom 3-Pack',
        'category' => 'boxes',
        'box_type' => 'custom',
        'price' => 120,
        'box_size' => 3,
        'allowed_categories' => ['classic', 'filled'],
        'allow_duplicates' => '1',
        'is_active' => '1',
    ]);

    $createResponse->assertRedirect(route('admin.products.index'));

    $box = Product::where('name', 'Zeus Custom 3-Pack')->first();
    expect($box)->not->toBeNull()
        ->and($box->isCustomBox())->toBeTrue()
        ->and($box->box_size)->toBe(3)
        ->and($box->allowed_categories)->toBe(['classic', 'filled'])
        ->and($box->allow_duplicates)->toBeTrue()
        ->and($box->stock)->toBeNull()
        ->and($box->items()->count())->toBe(0);

    $updateResponse = $this->actingAs($admin)->put(route('admin.products.update', $box), [
        'name' => 'Zeus Custom 4-Pack',
        'slug' => $box->slug,
        'category' => 'boxes',
        'box_type' => 'custom',
        'price' => 150,
        'box_size' => 4,
        'allowed_categories' => ['cookies'],
        'allow_duplicates' => '0',
        'is_active' => '1',
    ]);

    $updateResponse->assertRedirect(route('admin.products.index'));

    $box->refresh();
    expect($box->name)->toBe('Zeus Custom 4-Pack')
        ->and($box->box_size)->toBe(4)
        ->and($box->allowed_categories)->toBe(['cookies'])
        ->and($box->allow_duplicates)->toBeFalse();
});

test('admin rejects invalid custom box size or boxes in allowed categories', function () {
    $admin = makeAdmin();

    $invalidSize = $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'Bad Size Box',
        'category' => 'boxes',
        'box_type' => 'custom',
        'price' => 100,
        'box_size' => 0,
        'allowed_categories' => ['classic'],
    ]);
    $invalidSize->assertSessionHasErrors(['box_size']);

    $invalidCategory = $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'Bad Category Box',
        'category' => 'boxes',
        'box_type' => 'custom',
        'price' => 100,
        'box_size' => 3,
        'allowed_categories' => ['classic', 'boxes'],
    ]);
    $invalidCategory->assertSessionHasErrors(['allowed_categories.1']);

    expect(Product::where('name', 'Bad Size Box')->exists())->toBeFalse()
        ->and(Product::where('name', 'Bad Category Box')->exists())->toBeFalse();
});

test('adding a custom box with fewer or more than box_size items is rejected', function () {
    $box = makeCustomBox(['box_size' => 3, 'allow_duplicates' => false]);
    $f1 = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $f2 = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $f3 = Product::factory()->create(['category' => ProductCategory::Filled, 'stock' => 10]);
    $f4 = Product::factory()->create(['category' => ProductCategory::Filled, 'stock' => 10]);

    $tooFew = $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'quantity' => 1,
        'selections' => [$f1->id => 1, $f2->id => 1],
    ]);
    $tooFew->assertStatus(422)->assertJson(['success' => false]);

    $tooMany = $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'quantity' => 1,
        'selections' => [$f1->id => 1, $f2->id => 1, $f3->id => 1, $f4->id => 1],
    ]);
    $tooMany->assertStatus(422)->assertJson(['success' => false]);

    expect(Cart::count())->toBe(1);
    expect(Cart::first()->items()->count())->toBe(0);
});

test('flavor from disallowed category, inactive, or out of stock is rejected', function () {
    $box = makeCustomBox([
        'box_size' => 2,
        'allowed_categories' => ['classic'],
        'allow_duplicates' => false,
    ]);

    $valid = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $disallowed = Product::factory()->create(['category' => ProductCategory::Cookies, 'stock' => 10]);
    $inactive = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10, 'is_active' => false]);
    $outOfStock = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 0]);

    $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$valid->id => 1, $disallowed->id => 1],
    ])->assertStatus(422)->assertJson(['success' => false]);

    $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$valid->id => 1, $inactive->id => 1],
    ])->assertStatus(422)->assertJson(['success' => false]);

    $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$valid->id => 1, $outOfStock->id => 1],
    ])->assertStatus(422)->assertJson(['success' => false]);
});

test('duplicates are rejected when allow_duplicates is false and accepted when true', function () {
    $f1 = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $f2 = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);

    $noDupBox = makeCustomBox(['box_size' => 3, 'allow_duplicates' => false]);
    $this->postJson(route('cart.add'), [
        'product_id' => $noDupBox->id,
        'selections' => [$f1->id => 2, $f2->id => 1],
    ])->assertStatus(422)->assertJson(['success' => false]);

    $dupBox = makeCustomBox(['box_size' => 3, 'allow_duplicates' => true]);
    $this->postJson(route('cart.add'), [
        'product_id' => $dupBox->id,
        'selections' => [$f1->id => 2, $f2->id => 1],
    ])->assertOk()->assertJson(['success' => true]);
});

test('different selections produce separate cart lines and identical selections merge', function () {
    $box = makeCustomBox(['box_size' => 2, 'allow_duplicates' => true]);
    $f1 = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $f2 = Product::factory()->create(['category' => ProductCategory::Filled, 'stock' => 10]);

    // Selection A: f1 + f2
    $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$f1->id => 1, $f2->id => 1],
    ])->assertOk();

    // Selection B: 2x f1
    $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$f1->id => 2],
    ])->assertOk();

    // Selection A again (different order in input, same selections)
    $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$f2->id => 1, $f1->id => 1],
    ])->assertOk();

    $cart = Cart::with('items.selections')->first();
    expect($cart->items)->toHaveCount(2);

    $quantities = $cart->items->pluck('quantity')->sort()->values()->all();
    expect($quantities)->toBe([1, 2]);
});

test('guest cart merge on login preserves custom box selections and merges identical ones', function () {
    $user = User::factory()->create();
    $box = makeCustomBox(['box_size' => 2, 'allow_duplicates' => true]);
    $f1 = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $f2 = Product::factory()->create(['category' => ProductCategory::Filled, 'stock' => 10]);

    // Pre-existing user cart with Selection A (qty 1)
    $this->actingAs($user)->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$f1->id => 1, $f2->id => 1],
    ])->assertOk();

    $this->post(route('logout'));

    // Guest adds Selection A (qty 1) and Selection B (qty 1)
    $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$f1->id => 1, $f2->id => 1],
    ])->assertOk();

    $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$f1->id => 2],
    ])->assertOk();

    // Login triggers MergeGuestCart
    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect();

    $userCart = Cart::where('user_id', $user->id)->with('items.selections')->first();
    expect($userCart->items)->toHaveCount(2);

    $selAItem = $userCart->items->first(fn ($i) => $i->selections->count() === 2);
    $selBItem = $userCart->items->first(fn ($i) => $i->selections->count() === 1);

    expect($selAItem->quantity)->toBe(2)
        ->and($selBItem->quantity)->toBe(1)
        ->and($selBItem->selections->first()->product_id)->toBe($f1->id)
        ->and($selBItem->selections->first()->quantity)->toBe(2);
});

test('cross-cart stock aggregation blocks exceeding shared flavor stock across fixed and custom boxes', function () {
    $chocolate = Product::factory()->create([
        'name' => 'Chocolate Glazed',
        'category' => ProductCategory::Classic,
        'stock' => 4,
    ]);
    $vanilla = Product::factory()->create([
        'name' => 'Vanilla Glazed',
        'category' => ProductCategory::Classic,
        'stock' => 10,
    ]);

    $fixedBox = Product::factory()->create([
        'name' => 'Fixed Duo',
        'category' => ProductCategory::Boxes,
        'is_custom_box' => false,
        'price' => 80,
        'stock' => null,
    ]);
    $fixedBox->items()->attach($chocolate->id, ['quantity' => 2]);

    $customBox = makeCustomBox([
        'box_size' => 2,
        'allow_duplicates' => true,
        'allowed_categories' => ['classic'],
    ]);

    // Add 1 fixed box (uses 2 chocolate)
    $this->postJson(route('cart.add'), ['product_id' => $fixedBox->id, 'quantity' => 1])->assertOk();

    // Add 1 custom box with 2 chocolates (total 4 chocolate -> ok)
    $this->postJson(route('cart.add'), [
        'product_id' => $customBox->id,
        'selections' => [$chocolate->id => 2],
    ])->assertOk();

    // Try adding another custom box with 1 chocolate + 1 vanilla (would require 5 chocolate > 4 -> rejected)
    $this->postJson(route('cart.add'), [
        'product_id' => $customBox->id,
        'selections' => [$chocolate->id => 1, $vanilla->id => 1],
    ])->assertStatus(422)
        ->assertJson(['success' => false]);
});

test('checkout decrements flavor stock, stores order selection snapshots, and blocks oversell', function () {
    $user = User::factory()->create();
    $box = makeCustomBox(['box_size' => 3, 'allow_duplicates' => true]);
    $f1 = Product::factory()->create(['name' => 'Lotus Biscoff', 'category' => ProductCategory::Filled, 'stock' => 5]);
    $f2 = Product::factory()->create(['name' => 'Classic Glazed', 'category' => ProductCategory::Classic, 'stock' => 5]);

    $this->actingAs($user)->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'quantity' => 2,
        'selections' => [$f1->id => 2, $f2->id => 1],
    ])->assertOk();

    // Simulate concurrent oversell: f1 stock drops from 5 to 3 before checkout (needs 4)
    $f1->update(['stock' => 3]);

    $oversellResponse = $this->actingAs($user)
        ->from(route('checkout.index'))
        ->post(route('checkout.store'), [
            'customer_name' => 'Zeyad',
            'customer_phone' => '01000000000',
            'fulfillment_type' => 'pickup',
        ]);

    $oversellResponse->assertRedirect(route('cart.index'));
    $oversellResponse->assertSessionHas('error');
    expect(session('error'))->toContain('Lotus Biscoff');
    expect(Order::count())->toBe(0);

    // Restore enough stock (4) and place order
    $f1->update(['stock' => 5]);

    $okResponse = $this->actingAs($user)->post(route('checkout.store'), [
        'customer_name' => 'Zeyad',
        'customer_phone' => '01000000000',
        'fulfillment_type' => 'pickup',
    ]);

    $order = Order::with('details.selections')->first();
    expect($order)->not->toBeNull();
    $okResponse->assertRedirect(route('orders.show', $order->order_number));

    $f1->refresh();
    $f2->refresh();
    expect($f1->stock)->toBe(1) // 5 - (2 * 2)
        ->and($f2->stock)->toBe(3); // 5 - (1 * 2)

    $detail = $order->details->first();
    expect($detail->selections)->toHaveCount(2);
    expect($detail->selections->firstWhere('product_id', $f1->id)->product_name)->toBe('Lotus Biscoff')
        ->and($detail->selections->firstWhere('product_id', $f1->id)->quantity)->toBe(2)
        ->and($detail->selections->firstWhere('product_id', $f2->id)->quantity)->toBe(1);

    // Verify order confirmation, client history, and admin order detail display the chosen flavors
    $this->actingAs($user)->get(route('orders.show', $order->order_number))
        ->assertOk()
        ->assertSee('Lotus Biscoff')
        ->assertSee('Classic Glazed');

    $this->actingAs($user)->get(route('client.orders'))
        ->assertOk()
        ->assertSee('Lotus Biscoff')
        ->assertSee('Classic Glazed');

    $admin = makeAdmin();
    $this->actingAs($admin)->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('Lotus Biscoff')
        ->assertSee('Classic Glazed');
});

test('adding a custom box returns to the previous menu query and refreshes the basket header', function () {
    $box = makeCustomBox(['box_size' => 1, 'price' => 42.50]);
    $flavor = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $menuUrl = route('menu', ['category' => 'boxes', 'search' => 'build'], false);

    $this->from($menuUrl)
        ->get(route('products.show', $box))
        ->assertOk()
        ->assertSee('name="return_to"', false);

    $sessionKey = CustomBoxReturnUrl::sessionKey($box->slug);
    expect(session($sessionKey))->toBe($menuUrl);

    $response = $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'quantity' => 1,
        'selections' => [$flavor->id => 1],
        'return_to' => session($sessionKey),
    ]);

    $response->assertOk()
        ->assertJsonPath('redirect_url', $menuUrl)
        ->assertJsonPath('message', 'Custom box added to your basket')
        ->assertSessionHas('cart_success', 'Custom box added to your basket');

    expect(session()->has($sessionKey))->toBeFalse();

    $this->get($menuUrl)
        ->assertOk()
        ->assertSee('cartCount: 1', false)
        ->assertSee("cartSubtotal: '42.50'", false)
        ->assertSee("cartTotal: '42.50'", false)
        ->assertSee('Custom box added to your basket', false);
});

test('refreshing a custom box page keeps its original return URL', function () {
    $box = makeCustomBox(['box_size' => 1]);
    $flavor = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $menuUrl = route('menu', ['category' => 'boxes', 'search' => 'fresh'], false);
    $boxUrl = route('products.show', $box);
    $sessionKey = CustomBoxReturnUrl::sessionKey($box->slug);

    $this->from($menuUrl)->get($boxUrl)->assertOk();
    $this->from($boxUrl)->get($boxUrl)->assertOk();

    expect(session($sessionKey))->toBe($menuUrl);

    $this->post(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$flavor->id => 1],
        'return_to' => session($sessionKey),
    ])->assertRedirect($menuUrl);
});

test('a direct custom box visit falls back to the menu after adding', function () {
    $box = makeCustomBox(['box_size' => 1]);
    $flavor = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $sessionKey = CustomBoxReturnUrl::sessionKey($box->slug);

    $this->get(route('products.show', $box))->assertOk();
    expect(session()->has($sessionKey))->toBeFalse();

    $this->post(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$flavor->id => 1],
    ])
        ->assertRedirect(route('menu'))
        ->assertSessionHas('cart_success', 'Custom box added to your basket');
});

test('unsafe custom box return URLs fall back to the menu', function (string $returnUrl) {
    $box = makeCustomBox(['box_size' => 1]);
    $flavor = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);

    $this->post(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$flavor->id => 1],
        'return_to' => $returnUrl,
    ])->assertRedirect(route('menu'));
})->with([
    'external absolute URL' => 'https://evil.com',
    'protocol-relative URL' => '//evil.com',
]);

test('custom box selection errors return to the box page and preserve the return URL', function () {
    $box = makeCustomBox(['box_size' => 2]);
    $flavor = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $menuUrl = route('menu', ['category' => 'boxes'], false);
    $boxUrl = route('products.show', $box);
    $sessionKey = CustomBoxReturnUrl::sessionKey($box->slug);

    $this->from($menuUrl)->get($boxUrl)->assertOk();

    $this->from($boxUrl)
        ->post(route('cart.add'), [
            'product_id' => $box->id,
            'selections' => [$flavor->id => 1],
            'return_to' => $menuUrl,
        ])
        ->assertRedirect($boxUrl)
        ->assertSessionHasErrors('selections')
        ->assertSessionHas('_old_input.return_to', $menuUrl);

    expect(session($sessionKey))->toBe($menuUrl);
});

test('opening a custom box from its homepage section returns to the section anchor', function () {
    $box = makeCustomBox(['box_size' => 1]);
    $flavor = Product::factory()->create(['category' => ProductCategory::Classic, 'stock' => 10]);
    $returnUrl = route('home', [], false).'#custom-boxes';
    $productUrl = route('products.show', $box->slug).'?'.http_build_query(['return_to' => $returnUrl]);
    $sessionKey = CustomBoxReturnUrl::sessionKey($box->slug);

    $this->get($productUrl)->assertOk();

    expect(session($sessionKey))->toBe($returnUrl);

    $this->postJson(route('cart.add'), [
        'product_id' => $box->id,
        'selections' => [$flavor->id => 1],
        'return_to' => session($sessionKey),
    ])->assertOk()
        ->assertJsonPath('redirect_url', $returnUrl);
});
