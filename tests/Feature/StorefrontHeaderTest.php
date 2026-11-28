<?php

use App\Models\User;

it('shows the admin dashboard and orders link for admins in both storefront menus', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $response = $this->actingAs($admin)->get(route('home'));

    $response->assertOk()
        ->assertSee('Dashboard & Orders')
        ->assertSee(route('admin.dashboard'), false)
        ->assertDontSee('Orders & Products')
        ->assertDontSee(route('client.dashboard'), false);

    expect(substr_count($response->getContent(), route('admin.dashboard')))->toBe(2);
});

it('shows the client dashboard and orders link for clients in both storefront menus', function () {
    $client = User::factory()->create([
        'role' => 'client',
    ]);

    $response = $this->actingAs($client)->get(route('home'));

    $response->assertOk()
        ->assertSee('Dashboard & Orders')
        ->assertSee(route('client.dashboard'), false)
        ->assertDontSee('Orders & Products')
        ->assertDontSee('/admin', false);

    expect(substr_count($response->getContent(), route('client.dashboard')))->toBe(2);
});

it('shows cashiers only their Orders and Products link and lets them open orders', function () {
    $cashier = User::factory()->cashier()->create();

    $response = $this->actingAs($cashier)->get(route('home', ['role' => 'admin']));

    $response->assertOk()
        ->assertSee('Orders &amp; Products', false)
        ->assertSee(route('admin.orders.index'), false)
        ->assertDontSee('Dashboard &amp; Orders', false);

    foreach ([
        'href="'.route('admin.dashboard').'"',
        route('admin.coupons.index'),
        route('admin.staff.index'),
        route('admin.customers.index'),
        route('admin.reviews.index'),
        route('admin.hero'),
    ] as $adminOnlyUrl) {
        $response->assertDontSee($adminOnlyUrl, false);
    }

    expect(substr_count($response->getContent(), route('admin.orders.index')))->toBe(2);

    $this->actingAs($cashier)->get(route('admin.orders.index'))->assertOk();
});

it('shows neither dashboard link for guests in the storefront header', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertDontSee('Dashboard &amp; Orders', false)
        ->assertDontSee('Orders &amp; Products', false)
        ->assertDontSee(route('client.dashboard'), false)
        ->assertDontSee('/admin', false);
});

it('uses the database role on each request and ignores role input', function () {
    $cashier = User::factory()->cashier()->create([
        'phone' => '+20 100 000 0000',
    ]);

    $this->actingAs($cashier)->patch(route('profile.update'), [
        'name' => $cashier->name,
        'email' => $cashier->email,
        'phone' => $cashier->phone,
        'role' => 'admin',
    ])->assertRedirect(route('profile.edit'));

    expect($cashier->fresh()->role)->toBe('cashier');

    $cashier->forceFill(['role' => 'client'])->save();
    $response = $this->actingAs($cashier->fresh())->get(route('home', ['role' => 'admin']));

    $response->assertOk()
        ->assertSee('Dashboard &amp; Orders', false)
        ->assertSee(route('client.dashboard'), false)
        ->assertDontSee('/admin', false);
});

it('falls back to the client panel for unknown roles', function () {
    $user = new User;
    $user->role = 'future-role';

    expect($user->panelLabel())->toBe('Dashboard & Orders')
        ->and($user->panelUrl())->toBe(route('client.dashboard'));
});

it('rejects a disabled cashier on the next request', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)->get(route('home'))
        ->assertOk()
        ->assertSee('Orders &amp; Products', false);

    $cashier->forceFill(['is_active' => false])->save();

    $this->actingAs($cashier->fresh())->get(route('home'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('keeps logout as a post form with csrf and rejects get requests', function () {
    $client = User::factory()->create(['role' => 'client']);

    $this->actingAs($client)->get(route('home'))
        ->assertSee('<form method="POST" action="'.route('logout').'">', false)
        ->assertSee('name="_token"', false);

    $this->get(route('logout'))->assertMethodNotAllowed();

    $this->actingAs($client)->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});
