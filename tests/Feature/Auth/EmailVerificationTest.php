<?php

use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertOk()
        ->assertSee('Email verified')
        ->assertSee('You can close this tab')
        ->assertSee('href="'.route('home', absolute: false).'"', false);
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('unverified client is redirected to verification notice from storefront and dashboard but can view notice and logout', function () {
    $client = User::factory()->unverified()->create(['role' => 'client']);

    foreach (['/', '/menu', '/cart', '/checkout', '/client/dashboard'] as $path) {
        $this->actingAs($client)
            ->get($path)
            ->assertRedirect(route('verification.notice'));
    }

    $this->actingAs($client)
        ->postJson(route('cart.add'), ['product_id' => 1, 'quantity' => 1])
        ->assertStatus(403)
        ->assertJsonStructure(['message', 'verification_url']);

    $this->actingAs($client)
        ->get(route('verification.notice'))
        ->assertOk();

    $this->actingAs($client)
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});

test('unverified admin is not blocked', function () {
    $admin = User::factory()->unverified()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/')->assertOk();
    $this->actingAs($admin)->get('/menu')->assertOk();
    $this->actingAs($admin)->get('/cart')->assertOk();
});

test('guest can still browse and complete checkout', function () {
    $this->seed(ProductSeeder::class);
    $donut = Product::where('stock', '>', 5)->firstOrFail();

    $this->get('/')->assertOk();
    $this->get('/menu')->assertOk();

    $this->post(route('cart.add'), [
        'product_id' => $donut->id,
        'quantity' => 1,
    ])->assertRedirect();

    $this->get('/cart')->assertOk();
    $this->get('/checkout')->assertOk();

    $this->post(route('checkout.store'), [
        'customer_name' => 'Guest Shopper',
        'customer_phone' => '+1 (555) 777-9999',
        'customer_email' => 'guest@example.com',
        'fulfillment_type' => 'delivery',
        'delivery_address' => '1 Acropolis Crest',
    ])->assertRedirect();
});

test('verified client can access storefront and client dashboard', function () {
    $client = User::factory()->create(['role' => 'client']);

    $this->actingAs($client)->get('/')->assertOk();
    $this->actingAs($client)->get('/menu')->assertOk();
    $this->actingAs($client)->get('/cart')->assertOk();
    $this->actingAs($client)->get('/client/dashboard')->assertOk();
});

test('verification status endpoint returns false for unverified user and homepage for verified client with no-store and no PII', function () {
    $unverified = User::factory()->unverified()->create([
        'role' => 'client',
        'name' => 'Secret Name',
        'email' => 'secret@example.com',
    ]);

    $res1 = $this->actingAs($unverified)->getJson(route('verification.status'));
    $res1->assertOk()
        ->assertExactJson([
            'verified' => false,
            'redirect' => null,
        ]);
    expect($res1->headers->get('Cache-Control'))->toContain('no-store');
    expect($res1->getContent())
        ->not->toContain('secret@example.com')
        ->not->toContain('Secret Name')
        ->not->toContain('client');

    $unverified->markEmailAsVerified();

    $res2 = $this->actingAs($unverified->fresh())->getJson(route('verification.status'));
    $res2->assertOk()
        ->assertExactJson([
            'verified' => true,
            'redirect' => route('home', absolute: false),
        ])
        ->assertSessionHas('success', 'Email verified. Welcome!');
    expect($res2->headers->get('Cache-Control'))->toContain('no-store');
});

test('verification status endpoint returns forced password change or panel url for verified cashier', function () {
    $cashierMustChange = User::factory()->create([
        'role' => 'cashier',
        'must_change_password' => true,
    ]);

    $this->actingAs($cashierMustChange)
        ->getJson(route('verification.status'))
        ->assertOk()
        ->assertExactJson([
            'verified' => true,
            'redirect' => route('staff.force-change-password', absolute: false),
        ]);

    $cashierNormal = User::factory()->create([
        'role' => 'cashier',
        'must_change_password' => false,
    ]);

    $this->actingAs($cashierNormal)
        ->getJson(route('verification.status'))
        ->assertOk()
        ->assertExactJson([
            'verified' => true,
            'redirect' => route('admin.orders.index', absolute: false),
        ]);
});

test('verification status endpoint requires authentication and is throttled', function () {
    $this->getJson(route('verification.status'))->assertUnauthorized();

    $client = User::factory()->unverified()->create(['role' => 'client']);

    for ($i = 0; $i < 30; $i++) {
        $this->actingAs($client)->getJson(route('verification.status'))->assertOk();
    }

    $this->actingAs($client)->getJson(route('verification.status'))->assertStatus(429);
});

test('tampered or expired verification link is rejected', function () {
    $user = User::factory()->unverified()->create(['role' => 'client']);

    $expiredUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->subMinute(),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($expiredUrl)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    $validUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($validUrl.'tampered')->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('verify-email notice and verified pages render Alpine components with no new inline scripts', function () {
    $user = User::factory()->unverified()->create(['role' => 'client']);

    $noticeResponse = $this->actingAs($user)->get(route('verification.notice'));
    $noticeResponse->assertOk()
        ->assertSee('emailVerificationPoller', false)
        ->assertSee('Waiting for you to verify...');

    $verifyEmailBlade = file_get_contents(resource_path('views/auth/verify-email.blade.php'));
    $verifiedBlade = file_get_contents(resource_path('views/auth/verified.blade.php'));
    expect($verifyEmailBlade)->not->toContain('<script')
        ->and($verifiedBlade)->not->toContain('<script');
});
