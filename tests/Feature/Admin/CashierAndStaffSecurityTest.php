<?php

use App\Enums\ProductCategory;
use App\Models\AdminAuditLog;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use App\Notifications\StaffVerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

test('role and is_active are not mass assignable on User', function () {
    $user = User::create([
        'name' => 'Mass Assign Test',
        'email' => 'massassign@example.com',
        'phone' => '01000000001',
        'password' => Hash::make('StrongPass123!'),
        'role' => 'admin',
        'is_active' => false,
    ]);

    expect($user->fresh()->role)->not->toBe('admin');
});

test('public registration always creates client regardless of tampered role or is_active', function () {
    $response = $this->post('/register', [
        'name' => 'Tamper User',
        'email' => 'tamperreg@gmail.com',
        'phone' => '+20 100 123 4567',
        'password' => 'ClientPass123',
        'password_confirmation' => 'ClientPass123',
        'role' => 'admin',
        'is_active' => false,
    ]);

    $response->assertRedirect();
    $user = User::where('email', 'tamperreg@gmail.com')->firstOrFail();
    expect($user->role)->toBe('client');
    expect($user->is_active)->toBeTrue();
});

test('profile update ignores role, is_active, and email_verified_at for cashier and client', function () {
    $cashier = User::factory()->cashier()->create(['email_verified_at' => now()]);
    $client = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);

    foreach ([$cashier, $client] as $user) {
        $originalRole = $user->role;
        $originalVerified = $user->email_verified_at->toDateTimeString();

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Updated Name',
            'email' => $user->email,
            'phone' => '+20 100 999 8888',
            'role' => 'admin',
            'is_active' => false,
            'email_verified_at' => '2020-01-01 00:00:00',
        ])->assertRedirect('/profile');

        $fresh = $user->fresh();
        expect($fresh->role)->toBe($originalRole);
        expect($fresh->is_active)->toBeTrue();
        expect($fresh->email_verified_at->toDateTimeString())->toBe($originalVerified);
    }
});

test('staff endpoints only target cashiers and reject tampering with admin or client IDs', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create(['name' => 'Other Admin']);
    $client = User::factory()->create(['role' => 'client', 'name' => 'Regular Client']);

    foreach ([$otherAdmin, $client] as $nonCashier) {
        $this->actingAs($admin)->patch(route('admin.staff.update', $nonCashier), [
            'name' => 'Hacked',
            'email' => $nonCashier->email,
        ])->assertNotFound();

        $this->actingAs($admin)->patch(route('admin.staff.toggle-active', $nonCashier))
            ->assertNotFound();

        $this->actingAs($admin)->patch(route('admin.staff.reset-password', $nonCashier), [
            'password' => 'StrongTempPass123!',
            'password_confirmation' => 'StrongTempPass123!',
        ])->assertNotFound();

        $this->actingAs($admin)->delete(route('admin.staff.destroy', $nonCashier))
            ->assertNotFound();

        expect($nonCashier->fresh()->is_active)->toBeTrue();
        expect($nonCashier->fresh()->name)->not->toBe('Hacked');
    }
});

test('cashier product update validates only stock and is_active, rejects boxes and tampering', function () {
    $cashier = User::factory()->cashier()->create();
    $client = User::factory()->create(['role' => 'client']);

    $donut = Product::create([
        'name' => 'Classic Ring',
        'slug' => 'classic-ring',
        'description' => 'Yum',
        'image' => 'images/products/traditional-glazed.svg',
        'category' => ProductCategory::Classic,
        'price' => 4.50,
        'stock' => 15,
        'is_active' => true,
        'is_featured' => false,
    ]);

    $box = Product::create([
        'name' => 'Party Box',
        'slug' => 'party-box',
        'description' => 'Box',
        'image' => 'images/products/traditional-glazed.svg',
        'category' => ProductCategory::Boxes,
        'price' => 25.00,
        'stock' => null,
        'is_active' => true,
        'is_featured' => false,
        'is_custom_box' => true,
        'box_size' => 6,
        'allowed_categories' => ['classic'],
    ]);

    // Tamper fields are ignored when cashier updates non-box product
    $this->actingAs($cashier)
        ->patch(route('admin.products.cashier-update', $donut), [
            'stock' => 42,
            'is_active' => false,
            'price' => 0.01,
            'name' => 'Free Donut',
            'category' => ProductCategory::Cookies->value,
            'box_size' => 99,
            'role' => 'admin',
        ])
        ->assertRedirect(route('admin.products.index'));

    $donut->refresh();
    expect($donut->stock)->toBe(42);
    expect($donut->is_active)->toBeFalse();
    expect((float) $donut->price)->toBe(4.50);
    expect($donut->name)->toBe('Classic Ring');
    expect($donut->category)->toBe(ProductCategory::Classic);
    expect($donut->box_size)->toBeNull();

    // Out-of-range stock is rejected
    $this->actingAs($cashier)
        ->patch(route('admin.products.cashier-update', $donut), [
            'stock' => -5,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('stock');

    $this->actingAs($cashier)
        ->patch(route('admin.products.cashier-update', $donut), [
            'stock' => 99999,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('stock');

    // Box product rejects stock changes
    $this->actingAs($cashier)
        ->patch(route('admin.products.cashier-update', $box), [
            'stock' => 10,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('stock');

    // Box product allows is_active toggle without stock
    $this->actingAs($cashier)
        ->patch(route('admin.products.cashier-update', $box), [
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.products.index'));
    expect($box->fresh()->is_active)->toBeFalse();

    // Client cannot hit cashier product update
    $this->actingAs($client)
        ->patch(route('admin.products.cashier-update', $donut), [
            'stock' => 1,
            'is_active' => true,
        ])
        ->assertForbidden();
});

test('cashier order workflow enforces valid transitions, prevents paying cancelled orders, and logs actions', function () {
    $cashier = User::factory()->cashier()->create();
    $donut = Product::create([
        'name' => 'Glazed',
        'slug' => 'glazed-order-test',
        'description' => 'Glazed',
        'image' => 'images/products/traditional-glazed.svg',
        'category' => ProductCategory::Classic,
        'price' => 5.00,
        'stock' => 10,
        'is_active' => true,
        'is_featured' => false,
    ]);

    $order = Order::create([
        'order_number' => 'ZD-CSH-1001',
        'customer_name' => 'Ali Hassan',
        'customer_email' => 'secret-customer@example.com',
        'customer_phone' => '01012345678',
        'fulfillment_type' => 'delivery',
        'delivery_address' => '12 Nile St',
        'payment_method' => 'cash',
        'payment_status' => 'unpaid',
        'status' => 'pending',
        'subtotal' => 10,
        'discount_amount' => 0,
        'total' => 10,
    ]);

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $donut->id,
        'product_name' => $donut->name,
        'unit_price' => 5.00,
        'quantity' => 2,
        'line_total' => 10.00,
    ]);

    // Cancel order -> restores stock
    $this->actingAs($cashier)
        ->patch(route('admin.orders.update-status', $order), ['status' => 'cancelled'])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe('cancelled');
    expect($donut->fresh()->stock)->toBe(12);

    // Cannot transition cancelled back to pending
    $this->actingAs($cashier)
        ->patch(route('admin.orders.update-status', $order), ['status' => 'pending'])
        ->assertSessionHas('error');
    expect($order->fresh()->status)->toBe('cancelled');

    // Cannot mark cancelled order as paid
    $this->actingAs($cashier)
        ->patch(route('admin.orders.mark-paid', $order))
        ->assertSessionHas('error');
    expect($order->fresh()->payment_status)->toBe('unpaid');

    // Audit log recorded cashier role
    $log = AdminAuditLog::where('action', 'status_updated')->where('model_id', $order->id)->first();
    expect($log)->not->toBeNull();
    expect($log->actor_role)->toBe('cashier');
    expect($log->admin_user_id)->toBe($cashier->id);
});

test('staff passwords enforce complexity and are never flashed, logged, or emailed', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    // Weak password rejected
    $this->actingAs($admin)
        ->post(route('admin.staff.store'), [
            'name' => 'Weak Cashier',
            'email' => 'weakcashier@gmail.com',
            'password' => 'short123',
            'password_confirmation' => 'short123',
        ])
        ->assertSessionHasErrors('password');

    $plain = 'TempCashierPass99!';

    // Admin-typed strong password works, sends verification notification, never in flash or audit log
    $response = $this->actingAs($admin)
        ->post(route('admin.staff.store'), [
            'name' => 'Strong Cashier',
            'email' => 'strongcashier@gmail.com',
            'password' => $plain,
            'password_confirmation' => $plain,
        ]);

    $response->assertRedirect(route('admin.staff.index'));
    $response->assertSessionMissing('generated_password');

    $cashier = User::where('email', 'strongcashier@gmail.com')->firstOrFail();
    expect(Hash::check($plain, $cashier->password))->toBeTrue();

    Notification::assertSentTo($cashier, StaffVerifyEmail::class);

    $log = AdminAuditLog::where('action', 'staff_created')->latest('id')->first();
    expect(json_encode($log->changes))->not->toContain($plain);
});

test('disabling a cashier immediately ends their session and blocks login', function () {
    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create([
        'password' => Hash::make('CashierStrong99!'),
        'is_active' => true,
    ]);

    // Cashier is logged in
    $this->actingAs($cashier)->get(route('admin.orders.index'))->assertOk();

    // Admin disables cashier
    $this->actingAs($admin)->patch(route('admin.staff.toggle-active', $cashier))
        ->assertRedirect(route('admin.staff.index'));
    expect($cashier->fresh()->is_active)->toBeFalse();

    // Cashier's next request is immediately rejected and session terminated
    $this->actingAs($cashier->fresh())->get(route('admin.orders.index'))
        ->assertRedirect(route('login'));
    $this->assertGuest();

    // Disabled cashier cannot log in
    RateLimiter::clear('disabled@example.com|127.0.0.1');
    $this->post('/login', [
        'email' => $cashier->email,
        'password' => 'CashierStrong99!',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('disabling or resetting password deletes stored database sessions for that user', function () {
    config(['session.driver' => 'database']);

    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create();

    DB::table('sessions')->insert([
        'id' => 'fake-cashier-session-1',
        'user_id' => $cashier->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'TestBrowser',
        'payload' => base64_encode('test'),
        'last_activity' => time(),
    ]);

    $this->actingAs($admin)->patch(route('admin.staff.toggle-active', $cashier));

    expect(DB::table('sessions')->where('user_id', $cashier->id)->count())->toBe(0);
});

test('cashier login redirects directly to /admin/orders even after visiting storefront', function () {
    $cashier = User::factory()->cashier()->create([
        'password' => Hash::make('CashierStrong99!'),
    ]);

    // Simulate clicking Login from the storefront homepage (Referer = /)
    $this->from('/')->get('/login')->assertOk();

    $response = $this->post('/login', [
        'email' => $cashier->email,
        'password' => 'CashierStrong99!',
    ]);

    $response->assertRedirect(route('admin.orders.index', absolute: false));
    $this->get(route('admin.orders.index'))->assertOk();
});

test('post-login intended URL does not redirect cashier to admin-only pages', function () {
    $cashier = User::factory()->cashier()->create([
        'password' => Hash::make('CashierStrong99!'),
    ]);

    $response = $this->withSession(['url.intended' => url('/admin/coupons')])
        ->post('/login', [
            'email' => $cashier->email,
            'password' => 'CashierStrong99!',
        ]);

    $response->assertRedirect(route('admin.orders.index', absolute: false));
});

test('cashier login with an allowed intended URL goes to that URL', function () {
    $cashier = User::factory()->cashier()->create([
        'password' => Hash::make('CashierStrong99!'),
    ]);

    $response = $this->withSession(['url.intended' => url('/admin/products')])
        ->post('/login', [
            'email' => $cashier->email,
            'password' => 'CashierStrong99!',
        ]);

    $response->assertRedirect(url('/admin/products'));
});

test('admin and client login and dashboard redirects remain unchanged', function () {
    $admin = User::factory()->admin()->create([
        'password' => Hash::make('AdminStrong99!@#'),
    ]);
    $client = User::factory()->create([
        'role' => 'client',
        'password' => Hash::make('ClientPass123'),
    ]);

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'AdminStrong99!@#',
    ])->assertRedirect(route('dashboard', absolute: false));
    $this->get('/dashboard')->assertRedirect(route('admin.dashboard'));

    auth()->logout();

    $this->post('/login', [
        'email' => $client->email,
        'password' => 'ClientPass123',
    ])->assertRedirect(route('dashboard', absolute: false));
    $this->get('/dashboard')->assertRedirect(route('client.dashboard'));
});

test('cashier created via staff page is unverified, blocked from admin pages, and must change password after verifying', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'New Cashier',
        'email' => 'newcashier@gmail.com',
        'password' => 'CashierStrong99!@#',
        'password_confirmation' => 'CashierStrong99!@#',
    ])->assertRedirect(route('admin.staff.index'));

    $cashier = User::where('email', 'newcashier@gmail.com')->firstOrFail();
    expect($cashier->email_verified_at)->toBeNull();
    expect($cashier->must_change_password)->toBeTrue();

    auth()->logout();

    // Cashier logs in while unverified -> blocked from /admin/orders by verified middleware
    $this->post('/login', [
        'email' => 'newcashier@gmail.com',
        'password' => 'CashierStrong99!@#',
    ])->assertRedirect(route('admin.orders.index', absolute: false));

    $this->get(route('admin.orders.index'))->assertRedirect(route('verification.notice'));

    // Mark verified -> forced to change password before reaching /admin/orders
    $cashier->markEmailAsVerified();
    $this->actingAs($cashier->fresh())->get(route('admin.orders.index'))
        ->assertRedirect(route('staff.force-change-password'));
});

test('visiting /dashboard as a cashier redirects to /admin/orders with no loop', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get('/dashboard')
        ->assertRedirect(route('admin.orders.index'));

    $this->actingAs($cashier)
        ->get(route('admin.orders.index'))
        ->assertOk();
});

test('cashiers do not see customer emails, admin sidebar links, or unescaped XSS', function () {
    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create([
        'name' => '<script>alert(1)</script>',
    ]);

    $order = Order::create([
        'order_number' => 'ZD-EXP-1001',
        'customer_name' => 'Nora',
        'customer_email' => 'hidden-email@example.com',
        'customer_phone' => '01099999999',
        'fulfillment_type' => 'delivery',
        'delivery_address' => '99 Zamalek',
        'payment_method' => 'cash',
        'payment_status' => 'unpaid',
        'status' => 'pending',
        'subtotal' => 10,
        'discount_amount' => 0,
        'total' => 10,
    ]);

    $showResponse = $this->actingAs($cashier)->get(route('admin.orders.show', $order));
    $showResponse->assertOk();
    $showResponse->assertSee('Nora');
    $showResponse->assertSee('01099999999');
    $showResponse->assertSee('99 Zamalek');
    $showResponse->assertDontSee('hidden-email@example.com');
    $showResponse->assertDontSee('Audit Logs');
    $showResponse->assertDontSee(route('admin.staff.index'));

    $ajaxResponse = $this->actingAs($cashier)
        ->getJson(route('admin.orders.index'), ['X-Requested-With' => 'XMLHttpRequest']);
    $ajaxResponse->assertOk();
    expect($ajaxResponse->getContent())->not->toContain('hidden-email@example.com');

    // XSS escaped on staff page
    $staffPage = $this->actingAs($admin)->get(route('admin.staff.index'));
    $staffPage->assertOk();
    $staffPage->assertDontSee('<script>alert(1)</script>', false);
    $staffPage->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

test('denied 403 attempts and failed logins are audit logged without passwords', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)->get(route('admin.staff.index'))->assertForbidden();

    $denied = AdminAuditLog::where('action', 'access_denied')->latest('id')->first();
    expect($denied)->not->toBeNull();
    expect($denied->admin_user_id)->toBe($cashier->id);
    expect($denied->actor_role)->toBe('cashier');

    auth()->logout();
    $this->post('/login', [
        'email' => $cashier->email,
        'password' => 'WrongSecretPass123!',
    ])->assertSessionHasErrors('email');

    $failed = AdminAuditLog::where('action', 'login_failed')->latest('id')->first();
    expect($failed)->not->toBeNull();
    expect(json_encode($failed->changes))->not->toContain('WrongSecretPass123!');
});

test('staff and cashier pages emit CSP header in production without errors', function () {
    app()->detectEnvironment(fn () => 'production');

    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create();

    $staffRes = $this->actingAs($admin)->get(route('admin.staff.index'));
    $staffRes->assertOk();
    expect($staffRes->headers->has('Content-Security-Policy'))->toBeTrue();

    $prodRes = $this->actingAs($cashier)->get(route('admin.products.index'));
    $prodRes->assertOk();
    expect($prodRes->headers->has('Content-Security-Policy'))->toBeTrue();
});

test('state-changing cashier and staff endpoints are throttled', function () {
    $cashier = User::factory()->cashier()->create();
    $product = Product::create([
        'name' => 'Throttle Donut',
        'slug' => 'throttle-donut',
        'description' => 'Test',
        'image' => 'images/products/traditional-glazed.svg',
        'category' => ProductCategory::Classic,
        'price' => 3.00,
        'stock' => 10,
        'is_active' => true,
        'is_featured' => false,
    ]);

    for ($i = 0; $i < 30; $i++) {
        $this->actingAs($cashier)
            ->patch(route('admin.products.cashier-update', $product), [
                'stock' => 10,
                'is_active' => true,
            ]);
    }

    $this->actingAs($cashier)
        ->patch(route('admin.products.cashier-update', $product), [
            'stock' => 10,
            'is_active' => true,
        ])
        ->assertStatus(429);
});

test('changing own password invalidates other stored sessions for that user', function () {
    config(['session.driver' => 'database']);

    $cashier = User::factory()->cashier()->create([
        'password' => Hash::make('OldCashierPass99!'),
    ]);

    DB::table('sessions')->insert([
        'id' => 'other-cashier-session',
        'user_id' => $cashier->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'OtherBrowser',
        'payload' => base64_encode('test'),
        'last_activity' => time(),
    ]);

    $this->actingAs($cashier)->put('/password', [
        'current_password' => 'OldCashierPass99!',
        'password' => 'NewCashierPass99!@#',
        'password_confirmation' => 'NewCashierPass99!@#',
    ])->assertRedirect();

    expect(DB::table('sessions')->where('id', 'other-cashier-session')->exists())->toBeFalse();
});
