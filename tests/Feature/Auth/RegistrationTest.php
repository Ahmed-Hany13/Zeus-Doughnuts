<?php

use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Database\Seeders\ProductSeeder;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register with role client and phone saved', function () {
    $response = $this->post('/register', [
        'name' => 'Hercules Doe',
        'email' => 'hercules@gmail.com',
        'phone' => '+1 (555) 366-8877',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $this->assertAuthenticated();

    $user = User::where('email', 'hercules@gmail.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('client')
        ->and($user->phone)->toBe('+1 (555) 366-8877');

    $response->assertRedirect(route('verification.notice', absolute: false));
});

test('registered user always gets role client on the server', function () {
    $this->post('/register', [
        'name' => 'Regular User',
        'email' => 'regular@gmail.com',
        'phone' => '+1 (555) 123-4567',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $user = User::where('email', 'regular@gmail.com')->first();
    expect($user->role)->toBe('client');
});

test('sending role=admin in the register request still creates a client', function () {
    $response = $this->post('/register', [
        'name' => 'Hacker Wannabe',
        'email' => 'hacker@gmail.com',
        'phone' => '+1 (555) 999-0000',
        'role' => 'admin',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $user = User::where('email', 'hacker@gmail.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('client')
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->isClient())->toBeTrue();
});

test('register fails without phone', function () {
    $response = $this->post('/register', [
        'name' => 'No Phone User',
        'email' => 'nophone@gmail.com',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertSessionHasErrors(['phone']);
    expect(User::where('email', 'nophone@gmail.com')->exists())->toBeFalse();
});

test('register fails with an invalid phone', function () {
    $response = $this->post('/register', [
        'name' => 'Invalid Phone User',
        'email' => 'invalidphone@gmail.com',
        'phone' => 'not-a-valid-phone!',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertSessionHasErrors(['phone']);
    expect(User::where('email', 'invalidphone@gmail.com')->exists())->toBeFalse();
});

test('register works with a valid phone format and saves it', function () {
    $response = $this->post('/register', [
        'name' => 'Valid Phone User',
        'email' => 'validphone@gmail.com',
        'phone' => '+1-555-444-3333',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertSessionDoesntHaveErrors();
    $user = User::where('email', 'validphone@gmail.com')->first();
    expect($user->phone)->toBe('+1-555-444-3333');
});

test('registering from cart redirects back there', function () {
    $this->get('/cart');
    $this->get('/register');

    $response = $this->post('/register', [
        'name' => 'Cart Visitor',
        'email' => 'cartvisitor@gmail.com',
        'phone' => '+1 (555) 111-2222',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertRedirect(route('verification.notice', absolute: false));
});

test('registering from checkout redirects back there', function () {
    $this->get('/checkout');
    $this->get('/register');

    $response = $this->post('/register', [
        'name' => 'Checkout Visitor',
        'email' => 'checkoutvisitor@gmail.com',
        'phone' => '+1 (555) 222-3333',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertRedirect(route('verification.notice', absolute: false));
});

test('registering with no previous page falls back to dashboard', function () {
    $response = $this->post('/register', [
        'name' => 'Direct Visitor',
        'email' => 'directvisitor@gmail.com',
        'phone' => '+1 (555) 333-4444',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertRedirect(route('verification.notice', absolute: false));
});

test('external redirect url is ignored and falls back to dashboard', function () {
    $this->withHeaders(['Referer' => 'https://evil.com/phishing'])->get('/register');

    $response = $this->post('/register', [
        'name' => 'Phished Visitor',
        'email' => 'phished@gmail.com',
        'phone' => '+1 (555) 444-5555',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertRedirect(route('verification.notice', absolute: false));
});

test('redirecting back never goes to login or register', function () {
    $this->withHeaders(['Referer' => url('/login')])->get('/register');

    $response = $this->post('/register', [
        'name' => 'Login Transition Visitor',
        'email' => 'logintrans@gmail.com',
        'phone' => '+1 (555) 555-6666',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertRedirect(route('verification.notice', absolute: false));
});

test('guest cart items are present in the user cart after registration', function () {
    $this->seed(ProductSeeder::class);

    $donut = Product::where('stock', '>', 5)->firstOrFail();

    // Guest adds item to cart
    $this->post(route('cart.add'), [
        'product_id' => $donut->id,
        'quantity' => 2,
    ]);

    expect(session()->has('cart_token'))->toBeTrue();

    // Guest navigates from cart to register
    $this->get('/cart');
    $this->get('/register');

    $response = $this->post('/register', [
        'name' => 'Shopper User',
        'email' => 'shopper@gmail.com',
        'phone' => '+1 (555) 666-7777',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertRedirect(route('verification.notice', absolute: false));

    $user = User::where('email', 'shopper@gmail.com')->first();
    $cartService = app(CartService::class);
    $userCart = $cartService->getCart();

    expect($userCart->user_id)->toBe($user->id)
        ->and($userCart->items)->toHaveCount(1)
        ->and($userCart->items->first()->product_id)->toBe($donut->id)
        ->and($userCart->items->first()->quantity)->toBe(2);
});

test('applied coupon in the session survives registration and merges correctly', function () {
    $this->seed(ProductSeeder::class);

    $donut = Product::where('stock', '>', 5)->firstOrFail();

    // Guest adds item to cart
    $this->post(route('cart.add'), [
        'product_id' => $donut->id,
        'quantity' => 3,
    ]);

    // Create and apply coupon
    $coupon = Coupon::create([
        'code' => 'SAVE10',
        'type' => 'percent',
        'value' => 10,
        'min_order_amount' => 5,
        'is_active' => true,
    ]);

    $this->post(route('cart.coupon.apply'), [
        'code' => 'SAVE10',
    ]);

    expect(session('applied_coupon_id'))->toBe($coupon->id);

    // Register from cart
    $this->get('/cart');
    $this->get('/register');

    $response = $this->post('/register', [
        'name' => 'Coupon User',
        'email' => 'couponuser@gmail.com',
        'phone' => '+1 (555) 888-9999',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertRedirect(route('verification.notice', absolute: false));

    expect(session('applied_coupon_id'))->toBe($coupon->id);

    $cartService = app(CartService::class);
    $totals = $cartService->getTotals();
    expect($totals['coupon'])->not->toBeNull()
        ->and($totals['coupon']->id)->toBe($coupon->id)
        ->and($totals['discount'])->toBeGreaterThan(0);
});
