<?php

use App\Enums\ProductCategory;
use App\Models\HeroSlot;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;

test('admin can update hero slots, auto mode picks top selling product, and client is forbidden', function () {
    // 1. Client gets 403
    $client = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $this->actingAs($client)->get(route('admin.hero.edit'))->assertForbidden();
    $this->actingAs($client)->put(route('admin.hero.update'), [])->assertForbidden();

    // 2. Admin can update slots
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $prod1 = Product::factory()->create(['name' => 'Donut Left', 'is_active' => true, 'category' => ProductCategory::Classic]);
    $prod2 = Product::factory()->create(['name' => 'Donut Right', 'is_active' => true, 'category' => ProductCategory::Classic]);
    $topSelling = Product::factory()->create(['name' => 'Top Donut', 'is_active' => true, 'category' => ProductCategory::Filled]);
    $otherSelling = Product::factory()->create(['name' => 'Other Donut', 'is_active' => true, 'category' => ProductCategory::Filled]);

    $updateResponse = $this->actingAs($admin)->put(route('admin.hero.update'), [
        'slots' => [
            'special_left' => [
                'product_id' => $prod1->id,
                'badge_text' => 'SPECIAL LEFT',
            ],
            'best_seller' => [
                'is_auto' => 1,
                'badge_text' => 'HOTTEST',
            ],
            'special_right' => [
                'product_id' => $prod2->id,
                'badge_text' => 'SPECIAL RIGHT',
            ],
        ],
    ]);

    $updateResponse->assertRedirect(route('admin.hero.edit'));
    $updateResponse->assertSessionHas('success');

    $this->assertDatabaseHas('hero_slots', [
        'slot' => 'best_seller',
        'is_auto' => 1,
        'badge_text' => 'HOTTEST',
    ]);
    $this->assertDatabaseHas('hero_slots', [
        'slot' => 'special_left',
        'product_id' => $prod1->id,
        'badge_text' => 'SPECIAL LEFT',
    ]);
    $this->assertDatabaseHas('hero_slots', [
        'slot' => 'special_right',
        'product_id' => $prod2->id,
        'badge_text' => 'SPECIAL RIGHT',
    ]);

    // 3. Auto mode picks top-selling product (excluding cancelled orders)
    // Order 1: 5 units of topSelling, completed
    $order1 = Order::factory()->create(['status' => 'completed']);
    OrderDetail::create([
        'order_id' => $order1->id,
        'product_id' => $topSelling->id,
        'product_name' => $topSelling->name,
        'unit_price' => $topSelling->price,
        'quantity' => 5,
        'line_total' => $topSelling->price * 5,
    ]);

    // Order 2: 10 units of otherSelling, cancelled (must be excluded)
    $order2 = Order::factory()->create(['status' => 'cancelled']);
    OrderDetail::create([
        'order_id' => $order2->id,
        'product_id' => $otherSelling->id,
        'product_name' => $otherSelling->name,
        'unit_price' => $otherSelling->price,
        'quantity' => 10,
        'line_total' => $otherSelling->price * 10,
    ]);

    // Order 3: 2 units of otherSelling, completed
    $order3 = Order::factory()->create(['status' => 'completed']);
    OrderDetail::create([
        'order_id' => $order3->id,
        'product_id' => $otherSelling->id,
        'product_name' => $otherSelling->name,
        'unit_price' => $otherSelling->price,
        'quantity' => 2,
        'line_total' => $otherSelling->price * 2,
    ]);

    $response = $this->get(route('home'))->assertOk();
    $response->assertViewHas('heroSlots', function ($slots) use ($topSelling) {
        return $slots['best_seller']->product->id === $topSelling->id;
    });
});

test('homepage shows chosen hero products and falls back when a product is inactive', function () {
    $fallbackProduct = Product::factory()->create([
        'name' => 'Fallback Hero Donut',
        'is_active' => true,
        'is_featured' => true,
        'category' => ProductCategory::Classic,
    ]);

    $left = Product::factory()->create(['name' => 'Active Left Donut', 'is_active' => true, 'category' => ProductCategory::Classic]);
    $center = Product::factory()->create(['name' => 'Active Center Donut', 'is_active' => true, 'category' => ProductCategory::Filled]);
    $right = Product::factory()->create(['name' => 'Active Right Donut', 'is_active' => true, 'category' => ProductCategory::Classic]);

    HeroSlot::updateOrCreate(
        ['slot' => 'special_left'],
        ['product_id' => $left->id, 'is_auto' => false, 'badge_text' => 'LEFT BADGE']
    );
    HeroSlot::updateOrCreate(
        ['slot' => 'best_seller'],
        ['product_id' => $center->id, 'is_auto' => false, 'badge_text' => 'CENTER BADGE']
    );
    HeroSlot::updateOrCreate(
        ['slot' => 'special_right'],
        ['product_id' => $right->id, 'is_auto' => false, 'badge_text' => 'RIGHT BADGE']
    );

    // Initial check: shows chosen products
    $res = $this->get(route('home'))->assertOk();
    $res->assertSee('Active Left Donut');
    $res->assertSee('Active Center Donut');
    $res->assertSee('Active Right Donut');
    $res->assertSee('LEFT BADGE');
    $res->assertSee('CENTER BADGE');
    $res->assertSee('RIGHT BADGE');

    // Deactivate left product
    $left->update(['is_active' => false]);

    // Check fallback
    $resFallback = $this->get(route('home'))->assertOk();
    $resFallback->assertViewHas('heroSlots', function ($slots) use ($left) {
        $slotLeft = $slots['special_left'];

        return $slotLeft->product->id !== $left->id && $slotLeft->product->is_active;
    });
});
