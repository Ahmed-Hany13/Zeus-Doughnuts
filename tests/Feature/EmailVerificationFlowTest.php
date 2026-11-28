<?php

use App\Enums\ProductCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

function createTestDonut(): Product
{
    return Product::create([
        'name' => 'Verification Glazed',
        'slug' => 'verification-glazed-'.uniqid(),
        'description' => 'Fresh glazed donut',
        'image' => 'images/products/traditional-glazed.svg',
        'category' => ProductCategory::Classic,
        'price' => 5.00,
        'stock' => 20,
        'is_active' => true,
        'is_featured' => false,
    ]);
}

test('client registers unverified and receives verification notification', function () {
    Notification::fake();

    $response = $this->post('/register', [
        'name' => '  Alice Client  ',
        'email' => '  ALICE.CLIENT@gmail.com  ',
        'phone' => '+20 100 111 2222',
        'password' => 'ClientPass123',
        'password_confirmation' => 'ClientPass123',
    ]);

    $response->assertRedirect();
    $user = User::where('email', 'alice.client@gmail.com')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse();
    expect($user->role)->toBe('client');

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('signed verification link verifies the right user and rejects wrong user, expired link, and tampered signature', function () {
    $user = User::factory()->unverified()->create();
    $otherUser = User::factory()->unverified()->create();

    $validUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    // Wrong user cannot verify using $user's link
    $this->actingAs($otherUser)->get($validUrl)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    // Tampered signature is rejected
    $tamperedUrl = $validUrl.'tampered';
    $this->actingAs($user)->get($tamperedUrl)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    // Expired link is rejected
    $expiredUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->subMinute(),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );
    $this->actingAs($user)->get($expiredUrl)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    // Valid link verifies the right user
    $this->actingAs($user)->get($validUrl)->assertOk()->assertSee('Email verified');
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('unverified client is redirected to verification notice across site while verified client can place an order', function () {
    $donut = createTestDonut();
    $unverified = User::factory()->unverified()->create(['role' => 'client']);

    // Redirected to verification.notice from storefront, profile, cart, and checkout
    $this->actingAs($unverified)->get('/')->assertRedirect(route('verification.notice'));
    $this->actingAs($unverified)->get('/profile')->assertRedirect(route('verification.notice'));
    $this->actingAs($unverified)->post(route('cart.add'), [
        'product_id' => $donut->id,
        'quantity' => 1,
    ])->assertRedirect(route('verification.notice'));
    $this->actingAs($unverified)->get('/checkout')->assertRedirect(route('verification.notice'));

    // Cannot place order while unverified
    $this->actingAs($unverified)->post(route('checkout.store'), [
        'customer_name' => $unverified->name,
        'customer_phone' => '+20 100 111 2222',
        'fulfillment_type' => 'pickup',
    ])->assertRedirect(route('verification.notice'));

    expect(Order::count())->toBe(0);

    // Once verified, can add to cart and place order
    $unverified->markEmailAsVerified();

    $this->actingAs($unverified->fresh())->post(route('cart.add'), [
        'product_id' => $donut->id,
        'quantity' => 1,
    ])->assertRedirect();

    $this->actingAs($unverified->fresh())->post(route('checkout.store'), [
        'customer_name' => $unverified->name,
        'customer_phone' => '+20 100 111 2222',
        'fulfillment_type' => 'pickup',
    ])->assertRedirect();

    expect(Order::count())->toBe(1);
});

test('guest checkout still works without email verification', function () {
    $donut = createTestDonut();

    $this->post(route('cart.add'), [
        'product_id' => $donut->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.store'), [
        'customer_name' => 'Guest Buyer',
        'customer_phone' => '+20 100 222 3333',
        'fulfillment_type' => 'pickup',
    ])->assertRedirect();

    expect(Order::whereNull('user_id')->count())->toBe(1);
});

test('changing email on profile resets email_verified_at and sends a new verification email', function () {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'original@gmail.com',
        'phone' => '+20 100 111 2222',
    ]);
    expect($user->hasVerifiedEmail())->toBeTrue();

    $this->actingAs($user)->patch('/profile', [
        'name' => $user->name,
        'email' => 'updated.email@gmail.com',
        'phone' => '+20 100 111 2222',
    ])->assertRedirect('/profile');

    $fresh = $user->fresh();
    expect($fresh->email)->toBe('updated.email@gmail.com');
    expect($fresh->email_verified_at)->toBeNull();
    Notification::assertSentTo($fresh, VerifyEmail::class);
});

test('client verification resend is throttled', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    for ($i = 0; $i < 6; $i++) {
        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
    }

    $this->actingAs($user)->post(route('verification.send'))->assertStatus(429);
});

test('client registration email validation rejects invalid, non-resolvable, disposable, and case-insensitive duplicates', function () {
    User::factory()->create(['email' => 'existing.user@gmail.com']);

    $basePayload = [
        'name' => 'Email Test',
        'phone' => '+20 100 111 2222',
        'password' => 'ClientPass123',
        'password_confirmation' => 'ClientPass123',
    ];

    // Invalid format
    $this->post('/register', array_merge($basePayload, ['email' => 'not-an-email']))
        ->assertSessionHasErrors('email');

    // Disposable domain
    $this->post('/register', array_merge($basePayload, ['email' => 'temp@mailinator.com']))
        ->assertSessionHasErrors('email');

    // Duplicate differing only by case
    $this->post('/register', array_merge($basePayload, ['email' => 'EXISTING.USER@GMAIL.COM']))
        ->assertSessionHasErrors('email');

    // Valid email passes
    Notification::fake();
    $this->post('/register', array_merge($basePayload, ['email' => 'valid.new.client@gmail.com']))
        ->assertSessionDoesntHaveErrors();
});

test('client registration rejects non-resolvable domain gracefully without 500 when DNS check is enabled', function () {
    config(['verification.email_validation' => 'email:rfc,dns']);

    $this->post('/register', [
        'name' => 'DNS Fail Test',
        'email' => 'user@nonexistent-domain-xyz-99999.invalid',
        'phone' => '+20 100 111 2222',
        'password' => 'ClientPass123',
        'password_confirmation' => 'ClientPass123',
    ])->assertSessionHasErrors('email');
})->group('network');
