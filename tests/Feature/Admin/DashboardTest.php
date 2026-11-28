<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
});

test('admin dashboard computes today orders, total orders, revenue excluding cancelled, and low stock', function () {
    // Active orders
    Order::factory()->create([
        'total' => 100.00,
        'status' => 'completed',
        'created_at' => today(),
    ]);

    Order::factory()->create([
        'total' => 50.00,
        'status' => 'pending',
        'created_at' => today(),
    ]);

    // Cancelled order (must be excluded from revenue)
    Order::factory()->create([
        'total' => 200.00,
        'status' => 'cancelled',
        'created_at' => today(),
    ]);

    $threshold = (int) config('shop.low_stock_threshold', 5);

    // Below threshold -> shown in low stock alerts
    Product::factory()->create([
        'name' => 'Low Stock Glazed',
        'stock' => max(0, $threshold - 2),
        'is_active' => true,
    ]);

    // Equal to threshold -> shown in low stock alerts (<=)
    Product::factory()->create([
        'name' => 'Threshold Edge Donut',
        'stock' => $threshold,
        'is_active' => true,
    ]);

    // Above threshold -> NOT shown in low stock alerts
    Product::factory()->create([
        'name' => 'Abundant Boston Creme',
        'stock' => $threshold + 1,
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertViewHas('totalOrdersCount', 3)
        ->assertViewHas('todayOrdersCount', 3)
        ->assertViewHas('pendingOrdersCount', 1)
        ->assertViewHas('totalRevenue', 150.0) // 100 + 50 (200 cancelled excluded)
        ->assertSee('Low Stock Glazed')
        ->assertSee('Threshold Edge Donut')
        ->assertDontSee('Abundant Boston Creme');
});

test('admin dashboard supports toggling sales chart period between 7 and 30 days', function () {
    $response7 = $this->actingAs($this->admin)->get(route('admin.dashboard', ['days' => 7]));
    $response7->assertOk()
        ->assertViewHas('chartDays', 7);

    $response30 = $this->actingAs($this->admin)->get(route('admin.dashboard', ['days' => 30]));
    $response30->assertOk()
        ->assertViewHas('chartDays', 30);
});
