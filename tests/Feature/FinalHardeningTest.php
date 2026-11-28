<?php

use App\Enums\ProductCategory;
use App\Models\AdminAuditLog;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| Admin Audit Log
|--------------------------------------------------------------------------
*/

test('admin product create, update, and delete are recorded in audit logs', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

    $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'Audit Donut',
        'description' => 'Testing audit log',
        'category' => 'classic',
        'price' => 25.00,
        'stock' => 10,
        'is_active' => '1',
    ])->assertRedirect(route('admin.products.index'));

    $product = Product::where('name', 'Audit Donut')->firstOrFail();

    $createLog = AdminAuditLog::where('action', 'created')
        ->where('model_type', 'Product')
        ->where('model_id', $product->id)
        ->first();

    expect($createLog)->not->toBeNull()
        ->and($createLog->admin_user_id)->toBe($admin->id)
        ->and($createLog->changes['after']['name'])->toBe('Audit Donut');

    $this->actingAs($admin)->put(route('admin.products.update', $product), [
        'name' => 'Audit Donut Updated',
        'description' => 'Updated desc',
        'category' => 'classic',
        'price' => 30.00,
        'stock' => 15,
        'is_active' => '1',
    ])->assertRedirect(route('admin.products.index'));

    $updateLog = AdminAuditLog::where('action', 'updated')
        ->where('model_type', 'Product')
        ->where('model_id', $product->id)
        ->first();

    expect($updateLog)->not->toBeNull()
        ->and($updateLog->changes['before']['name'])->toBe('Audit Donut')
        ->and($updateLog->changes['after']['name'])->toBe('Audit Donut Updated');

    $this->actingAs($admin)->delete(route('admin.products.destroy', $product))
        ->assertRedirect(route('admin.products.index'));

    $deleteLog = AdminAuditLog::where('action', 'deleted')
        ->where('model_type', 'Product')
        ->where('model_id', $product->id)
        ->first();

    expect($deleteLog)->not->toBeNull()
        ->and($deleteLog->changes['before']['name'])->toBe('Audit Donut Updated');
});

test('admin coupon, hero slot, order, and review actions are recorded in audit logs', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $client = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
    $donut = Product::factory()->create(['category' => ProductCategory::Classic, 'is_active' => true]);
    $donut2 = Product::factory()->create(['category' => ProductCategory::Filled, 'is_active' => true]);

    // Coupon create + update + delete
    $this->actingAs($admin)->post(route('admin.coupons.store'), [
        'code' => 'AUDIT10',
        'type' => 'percent',
        'value' => 10,
        'min_order_amount' => 0,
        'is_active' => '1',
    ])->assertRedirect(route('admin.coupons.index'));

    $coupon = Coupon::where('code', 'AUDIT10')->firstOrFail();
    expect(AdminAuditLog::where('model_type', 'Coupon')->where('model_id', $coupon->id)->where('action', 'created')->exists())->toBeTrue();

    // Hero slot update
    $this->actingAs($admin)->put(route('admin.hero.update'), [
        'slots' => [
            'special_left' => ['product_id' => $donut->id, 'badge_text' => 'Chef Pick'],
            'best_seller' => ['is_auto' => '1', 'badge_text' => 'Best Seller'],
            'special_right' => ['product_id' => $donut2->id, 'badge_text' => 'Special'],
        ],
    ])->assertRedirect(route('admin.hero.edit'));

    expect(AdminAuditLog::where('model_type', 'HeroSlot')->exists())->toBeTrue();

    // Order status & payment
    $order = Order::factory()->create([
        'user_id' => $client->id,
        'status' => 'pending',
        'payment_status' => 'unpaid',
    ]);

    $this->actingAs($admin)->patch(route('admin.orders.update-status', $order), [
        'status' => 'confirmed',
    ])->assertRedirect();

    $this->actingAs($admin)->patch(route('admin.orders.mark-paid', $order))
        ->assertRedirect();

    expect(AdminAuditLog::where('model_type', 'Order')->where('model_id', $order->id)->where('action', 'status_updated')->exists())->toBeTrue()
        ->and(AdminAuditLog::where('model_type', 'Order')->where('model_id', $order->id)->where('action', 'marked_paid')->exists())->toBeTrue();

    // Review approval toggle & delete
    $review = Review::create([
        'user_id' => $client->id,
        'product_id' => $donut->id,
        'rating' => 5,
        'comment' => 'Great!',
        'is_approved' => false,
    ]);

    $this->actingAs($admin)->patch(route('admin.reviews.toggle-approval', $review))->assertRedirect();
    expect(AdminAuditLog::where('model_type', 'Review')->where('model_id', $review->id)->where('action', 'approval_toggled')->exists())->toBeTrue();

    $this->actingAs($admin)->delete(route('admin.reviews.destroy', $review))->assertRedirect();
    expect(AdminAuditLog::where('model_type', 'Review')->where('model_id', $review->id)->where('action', 'deleted')->exists())->toBeTrue();
});

test('audit logger never persists passwords or tokens', function () {
    $logger = app(AdminAuditLogger::class);
    $log = $logger->log(
        'updated',
        User::class,
        ['name' => 'Old', 'password' => 'secret123', 'remember_token' => 'tok'],
        ['name' => 'New', 'password' => 'secret456', 'api_key' => 'key123', 'token' => 'abc'],
        1
    );

    expect($log->changes['before'])->toBe(['name' => 'Old'])
        ->and($log->changes['after'])->toBe(['name' => 'New']);
});

test('admin can view and filter audit logs page while non-admins are forbidden', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $client = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);

    $this->get(route('admin.audit-logs.index'))->assertRedirect(route('login'));
    $this->actingAs($client)->get(route('admin.audit-logs.index'))->assertForbidden();

    AdminAuditLog::create([
        'admin_user_id' => $admin->id,
        'action' => 'created',
        'model_type' => 'Product',
        'model_id' => 99,
        'changes' => ['before' => [], 'after' => ['name' => 'Logged Donut']],
        'ip_address' => '127.0.0.1',
        'created_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['action' => 'created', 'model_type' => 'Product']))
        ->assertOk()
        ->assertSee('Product#99');
});

/*
|--------------------------------------------------------------------------
| Trusted Proxies
|--------------------------------------------------------------------------
*/

test('trusted proxies defaults to none and ignores spoofed forwarded headers', function () {
    expect(config('security.trusted_proxies'))->toBe([]);

    $response = $this->withHeaders([
        'X-Forwarded-For' => '203.0.113.50',
        'X-Forwarded-Proto' => 'https',
    ])->get('/');

    $response->assertOk();
    expect(request()->getClientIp())->not->toBe('203.0.113.50');
});

/*
|--------------------------------------------------------------------------
| HSTS Configuration
|--------------------------------------------------------------------------
*/

test('HSTS defaults to max-age=300 without includeSubDomains or preload', function () {
    $response = $this->get('https://localhost/');

    $hsts = $response->headers->get('Strict-Transport-Security');
    expect($hsts)->toBe('max-age=300')
        ->and($hsts)->not->toContain('includeSubDomains')
        ->and($hsts)->not->toContain('preload');
});

test('HSTS respects configured max-age and includeSubDomains', function () {
    config([
        'security.hsts.max_age' => 600,
        'security.hsts.include_subdomains' => true,
    ]);

    $response = $this->get('https://localhost/');

    expect($response->headers->get('Strict-Transport-Security'))
        ->toBe('max-age=600; includeSubDomains');
});

/*
|--------------------------------------------------------------------------
| Admin Password Policy
|--------------------------------------------------------------------------
*/

test('admin password update requires at least 12 characters while client allows 8', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $client = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);

    // 11-char password passes for client
    $this->actingAs($client)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'ClientPass1',
            'password_confirmation' => 'ClientPass1',
        ])
        ->assertSessionHasNoErrors();

    // Same 11-char password fails for admin
    $this->actingAs($admin)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'ClientPass1',
            'password_confirmation' => 'ClientPass1',
        ])
        ->assertSessionHasErrorsIn('updatePassword', 'password');

    // 12+ char strong password succeeds for admin
    $this->actingAs($admin)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'ZeusAdmin!9823',
            'password_confirmation' => 'ZeusAdmin!9823',
        ])
        ->assertSessionHasNoErrors();
});

test('admin password reset enforces minimum 12 characters', function () {
    Notification::fake();

    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

    $this->post('/forgot-password', ['email' => $admin->email]);

    Notification::assertSentTo($admin, ResetPassword::class, function ($notification) use ($admin) {
        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $admin->email,
            'password' => 'ShortAdmin1',
            'password_confirmation' => 'ShortAdmin1',
        ])->assertSessionHasErrors('password');

        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $admin->email,
            'password' => 'ZeusAdmin!9823',
            'password_confirmation' => 'ZeusAdmin!9823',
        ])->assertSessionHasNoErrors();

        return true;
    });
});

/*
|--------------------------------------------------------------------------
| CSP Check in Non-Local / Production Mode
|--------------------------------------------------------------------------
*/

test('CSP header allows bunny fonts and covers storefront, cart, checkout, auth, and admin', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $donut = Product::factory()->create(['is_active' => true, 'stock' => 10]);

    foreach (['/', route('products.show', $donut->slug), route('cart.index'), route('checkout.index'), '/login'] as $url) {
        $response = $this->get($url);
        $csp = $response->headers->get('Content-Security-Policy');
        expect($csp)->not->toBeNull()
            ->and($csp)->toContain('https://fonts.bunny.net')
            ->and($csp)->toContain('https://fonts.googleapis.com')
            ->and($csp)->toContain('https://fonts.gstatic.com');
    }

    $adminCsp = $this->actingAs($admin)->get(route('admin.dashboard'))->headers->get('Content-Security-Policy');
    expect($adminCsp)->not->toBeNull()
        ->and($adminCsp)->toContain("default-src 'self'");
});
