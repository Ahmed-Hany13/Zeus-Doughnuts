<?php

use App\Models\Address;
use App\Models\Order;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
});

test('admin can view customer list with total spent and search by name or email', function () {
    $client = User::factory()->create([
        'role' => 'client',
        'name' => 'Athena Wisdom',
        'email' => 'athena@olympus.gr',
    ]);

    Order::factory()->create([
        'user_id' => $client->id,
        'total' => 45.00,
        'status' => 'completed',
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.customers.index', ['search' => 'Athena']));
    $response->assertOk()
        ->assertSee('Athena Wisdom')
        ->assertSee('athena@olympus.gr');
});

test('admin can view customer profile with addresses, orders and total spent', function () {
    $client = User::factory()->create([
        'role' => 'client',
        'name' => 'Poseidon Sea',
    ]);

    Address::create([
        'user_id' => $client->id,
        'label' => 'Ocean Palace',
        'recipient_name' => 'Poseidon Sea',
        'phone' => '555-1234',
        'city' => 'Alexandria',
        'address_line' => '1 Harbor Way',
        'is_default' => true,
    ]);

    $order = Order::factory()->create([
        'user_id' => $client->id,
        'order_number' => 'ZD-CLIENT-99',
        'total' => 60.00,
        'status' => 'completed',
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $client));
    $response->assertOk()
        ->assertSee('Poseidon Sea')
        ->assertSee('Ocean Palace')
        ->assertSee('ZD-CLIENT-99');
});
