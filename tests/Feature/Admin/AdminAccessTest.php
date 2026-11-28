<?php

use App\Models\User;

test('guests are redirected to login when accessing admin routes', function () {
    $routes = [
        route('admin.dashboard'),
        route('admin.orders.index'),
        route('admin.products.index'),
        route('admin.coupons.index'),
        route('admin.customers.index'),
        route('admin.reviews.index'),
    ];

    foreach ($routes as $url) {
        $response = $this->get($url);
        $response->assertRedirect(route('login'));
    }
});

test('clients are forbidden (403) from accessing admin routes', function () {
    $client = User::factory()->create([
        'role' => 'client',
        'email_verified_at' => now(),
    ]);

    $routes = [
        route('admin.dashboard'),
        route('admin.orders.index'),
        route('admin.products.index'),
        route('admin.coupons.index'),
        route('admin.customers.index'),
        route('admin.reviews.index'),
    ];

    foreach ($routes as $url) {
        $response = $this->actingAs($client)->get($url);
        $response->assertForbidden();
    }
});

test('admins can access admin dashboard and routes', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.products.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.coupons.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.customers.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.reviews.index'))->assertOk();
});

test('/dashboard redirects admins to admin.dashboard', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get(route('dashboard'));
    $response->assertRedirect(route('admin.dashboard'));
});

test('admin dashboard is reachable from /dashboard redirect', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
});
