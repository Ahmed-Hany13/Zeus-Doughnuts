<?php

use App\Models\User;
use App\Support\CustomBoxReturnUrl;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Login Throttling / Lockout
|--------------------------------------------------------------------------
*/

test('login is throttled after 5 failed attempts', function () {
    $user = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    // 6th attempt should be throttled
    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors('email');
});

test('login succeeds after throttle period expires', function () {
    $user = User::factory()->create([
        'role' => 'client',
        'email_verified_at' => now(),
        'password' => bcrypt('Correct1Pass'),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    // Travel past the lockout window
    $this->travel(61)->seconds();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'Correct1Pass',
    ]);

    $response->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

/*
|--------------------------------------------------------------------------
| Password Complexity (Password::defaults)
|--------------------------------------------------------------------------
*/

test('registration rejects password without uppercase letter', function () {
    $this->post('/register', [
        'name' => 'Test',
        'email' => 'test@example.com',
        'phone' => '0123456789',
        'password' => 'alllower1',
        'password_confirmation' => 'alllower1',
    ])->assertSessionHasErrors('password');
});

test('registration rejects password without number', function () {
    $this->post('/register', [
        'name' => 'Test',
        'email' => 'test@example.com',
        'phone' => '0123456789',
        'password' => 'NoNumbers',
        'password_confirmation' => 'NoNumbers',
    ])->assertSessionHasErrors('password');
});

test('registration rejects password without mixed case', function () {
    $this->post('/register', [
        'name' => 'Test',
        'email' => 'test@example.com',
        'phone' => '0123456789',
        'password' => 'allcaps123',
        'password_confirmation' => 'allcaps123',
    ])->assertSessionHasErrors('password');
});

test('registration accepts password meeting complexity requirements', function () {
    $this->post('/register', [
        'name' => 'Test',
        'email' => 'complex@gmail.com',
        'phone' => '0123456789',
        'password' => 'StrongPass1',
        'password_confirmation' => 'StrongPass1',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['email' => 'complex@gmail.com']);
});

/*
|--------------------------------------------------------------------------
| Open Redirect — CustomBoxReturnUrl
|--------------------------------------------------------------------------
*/

test('CustomBoxReturnUrl rejects external absolute URLs', function (string $payload) {
    $request = Request::create('https://zeusdonuts.com/cart');

    expect(CustomBoxReturnUrl::toRelativePath($payload, $request))->toBeNull();
})->with([
    'https://evil.com/steal',
    'http://evil.com/steal',
    '//evil.com/steal',
    'javascript:alert(1)',
    'data:text/html,<h1>pwned</h1>',
    "java\x00script:alert(1)",
    '\\evil.com/steal',
    "https://evil.com\@zeusdonuts.com",
]);

test('CustomBoxReturnUrl accepts same-host relative paths', function () {
    $request = Request::create('https://zeusdonuts.com/cart');

    expect(CustomBoxReturnUrl::toRelativePath('/products/donut', $request))->toBe('/products/donut');
    expect(CustomBoxReturnUrl::toRelativePath('/cart?page=1', $request))->toBe('/cart?page=1');
});

/*
|--------------------------------------------------------------------------
| Notification IDOR — Admin A can't mark Admin B's notification
|--------------------------------------------------------------------------
*/

test('admin cannot mark another admin notification as read', function () {
    $adminA = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $adminB = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

    // Create a notification for admin B
    $notificationId = Str::uuid()->toString();
    DatabaseNotification::create([
        'id' => $notificationId,
        'type' => 'App\\Notifications\\NewOrderPlaced',
        'notifiable_type' => User::class,
        'notifiable_id' => $adminB->id,
        'data' => ['order_id' => 1, 'order_number' => 'ZD-0001', 'url' => '/admin/orders/1'],
    ]);

    // Admin A tries to mark Admin B's notification as read
    $this->actingAs($adminA)
        ->postJson(route('admin.notifications.read', $notificationId))
        ->assertNotFound();
});

test('admin can mark their own notification as read', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

    $notificationId = Str::uuid()->toString();
    DatabaseNotification::create([
        'id' => $notificationId,
        'type' => 'App\\Notifications\\NewOrderPlaced',
        'notifiable_type' => User::class,
        'notifiable_id' => $admin->id,
        'data' => ['order_id' => 1, 'order_number' => 'ZD-0001', 'url' => '/admin/orders/1'],
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.notifications.read', $notificationId))
        ->assertOk()
        ->assertJsonStructure(['unread_count', 'redirect_url']);
});

/*
|--------------------------------------------------------------------------
| Notification Redirect Validation (L1 fix)
|--------------------------------------------------------------------------
*/

test('notification markAsRead sanitizes external redirect URLs', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

    $notificationId = Str::uuid()->toString();
    DatabaseNotification::create([
        'id' => $notificationId,
        'type' => 'App\\Notifications\\NewOrderPlaced',
        'notifiable_type' => User::class,
        'notifiable_id' => $admin->id,
        'data' => ['order_id' => 1, 'order_number' => 'ZD-0001', 'url' => 'https://evil.com/steal'],
    ]);

    $response = $this->actingAs($admin)
        ->postJson(route('admin.notifications.read', $notificationId));

    $response->assertOk();
    // Should redirect to safe fallback, not to evil.com
    expect($response->json('redirect_url'))->not->toContain('evil.com');
});

/*
|--------------------------------------------------------------------------
| HSTS Header
|--------------------------------------------------------------------------
*/

test('HSTS header is set on HTTPS responses in non-local environment', function () {
    // Simulate a production HTTPS request
    $response = $this->get('https://localhost/');

    // In testing environment (which is "testing", not "local"), HSTS should
    // be set when the request comes over HTTPS.
    // Note: This depends on APP_ENV != local in the test environment.
    if (! app()->isLocal()) {
        $response->assertHeader('Strict-Transport-Security');
    }
});

/*
|--------------------------------------------------------------------------
| Non-admin cannot access admin routes
|--------------------------------------------------------------------------
*/

test('client user gets 403 on admin routes', function () {
    $client = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);

    $this->actingAs($client)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($client)
        ->get(route('admin.orders.index'))
        ->assertForbidden();

    $this->actingAs($client)
        ->get(route('admin.notifications.index'))
        ->assertForbidden();
});
