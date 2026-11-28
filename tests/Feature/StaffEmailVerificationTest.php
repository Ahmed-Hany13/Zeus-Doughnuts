<?php

use App\Events\OrderPlaced;
use App\Models\AdminAuditLog;
use App\Models\Order;
use App\Models\User;
use App\Notifications\NewOrderPlaced;
use App\Notifications\StaffVerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('staff email validation rejects invalid, disposable, and case-insensitive duplicate emails', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['email' => 'taken.staff@gmail.com']);

    $base = [
        'name' => 'Staff Candidate',
        'password' => 'StrongStaffPass123!',
        'password_confirmation' => 'StrongStaffPass123!',
    ];

    $this->actingAs($admin)->post(route('admin.staff.store'), array_merge($base, ['email' => 'bad-email']))
        ->assertSessionHasErrors('email');

    $this->actingAs($admin)->post(route('admin.staff.store'), array_merge($base, ['email' => 'staff@yopmail.com']))
        ->assertSessionHasErrors('email');

    $this->actingAs($admin)->post(route('admin.staff.store'), array_merge($base, ['email' => 'TAKEN.STAFF@GMAIL.COM']))
        ->assertSessionHasErrors('email');

    Notification::fake();
    $this->actingAs($admin)->post(route('admin.staff.store'), array_merge($base, ['email' => 'valid.staff@gmail.com']))
        ->assertSessionDoesntHaveErrors();
});

test('staff creation stores hashed password, sends verification email, blocks admin pages until verified, and excludes from notifications', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $tempPassword = 'StaffTempPassword99!';

    $response = $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'Mona Cashier',
        'email' => 'mona.cashier@gmail.com',
        'phone' => '+20 100 444 5555',
        'password' => $tempPassword,
        'password_confirmation' => $tempPassword,
        'role' => 'admin',
        'is_active' => false,
        'email_verified_at' => now()->toDateTimeString(),
        'must_change_password' => false,
    ]);

    $response->assertRedirect(route('admin.staff.index'));
    $response->assertSessionMissing('generated_password');

    $cashier = User::where('email', 'mona.cashier@gmail.com')->firstOrFail();
    expect($cashier->role)->toBe('cashier');
    expect($cashier->is_active)->toBeTrue();
    expect($cashier->email_verified_at)->toBeNull();
    expect($cashier->must_change_password)->toBeTrue();
    expect(Hash::check($tempPassword, $cashier->password))->toBeTrue();

    Notification::assertSentTo($cashier, StaffVerifyEmail::class);

    // Password never appears in Staff list HTML or audit log
    $staffPage = $this->actingAs($admin)->get(route('admin.staff.index'));
    $staffPage->assertOk();
    $staffPage->assertSee('Unverified');
    $staffPage->assertDontSee($tempPassword);

    $log = AdminAuditLog::where('action', 'staff_created')->latest('id')->first();
    expect(json_encode($log->changes))->not->toContain($tempPassword);

    // Unverified cashier is excluded from orderNotifiable scope
    expect(User::orderNotifiable()->where('id', $cashier->id)->exists())->toBeFalse();

    // Unverified cashier is blocked from all /admin/* pages with verify notice
    $this->actingAs($cashier)->get(route('admin.orders.index'))
        ->assertRedirect(route('verification.notice'));
    $this->actingAs($cashier)->get(route('admin.products.index'))
        ->assertRedirect(route('verification.notice'));
});

test('after verifying email, cashier is forced to change password on first login and cannot bypass it', function () {
    $tempPassword = 'TempStaffPassword99!';
    $cashier = User::factory()->cashier()->mustChangePassword()->create([
        'email' => 'verified.cashier@gmail.com',
        'password' => Hash::make($tempPassword),
    ]);

    // Every authenticated route redirects to forced password change
    $this->actingAs($cashier)->get(route('admin.orders.index'))
        ->assertRedirect(route('staff.force-change-password'));
    $this->actingAs($cashier)->get(route('admin.products.index'))
        ->assertRedirect(route('staff.force-change-password'));
    $this->actingAs($cashier)->get('/profile')
        ->assertRedirect(route('staff.force-change-password'));

    // Forced password change page renders
    $this->actingAs($cashier)->get(route('staff.force-change-password'))
        ->assertOk();

    // Rejects weak password
    $this->actingAs($cashier)->post(route('staff.force-change-password'), [
        'current_password' => $tempPassword,
        'password' => 'weak',
        'password_confirmation' => 'weak',
    ])->assertSessionHasErrors('password');

    // Rejects reusing the same temporary password
    $this->actingAs($cashier)->post(route('staff.force-change-password'), [
        'current_password' => $tempPassword,
        'password' => $tempPassword,
        'password_confirmation' => $tempPassword,
    ])->assertSessionHasErrors('password');

    // Valid new password clears flag and reaches /admin/orders
    $newPassword = 'BrandNewStaffPass99!';
    $this->actingAs($cashier)->post(route('staff.force-change-password'), [
        'current_password' => $tempPassword,
        'password' => $newPassword,
        'password_confirmation' => $newPassword,
    ])->assertRedirect(route('admin.orders.index'));

    expect($cashier->fresh()->must_change_password)->toBeFalse();
    $this->actingAs($cashier->fresh())->get(route('admin.orders.index'))->assertOk();
});

test('editing cashier email resets verification and sends new email, and password reset invalidates sessions and sets flag', function () {
    Notification::fake();
    config(['session.driver' => 'database']);

    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create([
        'email' => 'old.cashier@gmail.com',
        'must_change_password' => false,
    ]);

    DB::table('sessions')->insert([
        'id' => 'cashier-old-session',
        'user_id' => $cashier->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Browser',
        'payload' => base64_encode('data'),
        'last_activity' => time(),
    ]);

    $this->actingAs($admin)->patch(route('admin.staff.update', $cashier), [
        'name' => $cashier->name,
        'email' => 'new.cashier@gmail.com',
        'phone' => '+20 100 555 6666',
    ])->assertRedirect(route('admin.staff.index'));

    $fresh = $cashier->fresh();
    expect($fresh->email)->toBe('new.cashier@gmail.com');
    expect($fresh->email_verified_at)->toBeNull();
    expect(DB::table('sessions')->where('id', 'cashier-old-session')->exists())->toBeFalse();
    Notification::assertSentTo($fresh, StaffVerifyEmail::class);

    // Admin resets password -> sets must_change_password = true and invalidates sessions
    DB::table('sessions')->insert([
        'id' => 'cashier-session-2',
        'user_id' => $cashier->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Browser',
        'payload' => base64_encode('data'),
        'last_activity' => time(),
    ]);

    $this->actingAs($admin)->patch(route('admin.staff.reset-password', $cashier), [
        'password' => 'ResetTempStaff99!',
        'password_confirmation' => 'ResetTempStaff99!',
    ])->assertRedirect(route('admin.staff.index'));

    expect($cashier->fresh()->must_change_password)->toBeTrue();
    expect(DB::table('sessions')->where('id', 'cashier-session-2')->exists())->toBeFalse();
});

test('notifiable scope and order notifications include only active verified admins and cashiers', function () {
    Notification::fake();

    $verifiedAdmin = User::factory()->admin()->create(['email' => 'v.admin@gmail.com']);
    $verifiedCashier = User::factory()->cashier()->create(['email' => 'v.cashier@gmail.com']);
    $unverifiedCashier = User::factory()->cashier()->unverified()->create(['email' => 'u.cashier@gmail.com']);
    $disabledCashier = User::factory()->cashier()->inactive()->create(['email' => 'd.cashier@gmail.com']);
    $verifiedClient = User::factory()->create(['role' => 'client', 'email' => 'v.client@gmail.com']);

    $notifiableIds = User::orderNotifiable()->pluck('id')->all();

    expect($notifiableIds)->toContain($verifiedAdmin->id, $verifiedCashier->id);
    expect($notifiableIds)->not->toContain($unverifiedCashier->id, $disabledCashier->id, $verifiedClient->id);

    $order = Order::create([
        'order_number' => 'ZD-NTF-9001',
        'customer_name' => 'Order Tester',
        'customer_phone' => '+20 100 777 8888',
        'fulfillment_type' => 'pickup',
        'payment_method' => 'cash',
        'payment_status' => 'unpaid',
        'status' => 'pending',
        'subtotal' => 20,
        'discount_amount' => 0,
        'total' => 20,
    ]);

    OrderPlaced::dispatch($order);

    Notification::assertSentTo($verifiedAdmin, NewOrderPlaced::class);
    Notification::assertSentTo($verifiedCashier, NewOrderPlaced::class);
    Notification::assertNotSentTo($unverifiedCashier, NewOrderPlaced::class);
    Notification::assertNotSentTo($disabledCashier, NewOrderPlaced::class);
    Notification::assertNotSentTo($verifiedClient, NewOrderPlaced::class);
});

test('admin resend verification is throttled and cashier/client get 403 on staff page', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->unverified()->create();
    $client = User::factory()->create(['role' => 'client']);

    $this->actingAs($cashier)->get(route('admin.staff.index'))->assertRedirect(route('verification.notice'));
    $this->actingAs($client)->get(route('admin.staff.index'))->assertForbidden();

    // Mark cashier verified so they can't be blocked by verified middleware on the 403 check
    $cashier->markEmailAsVerified();
    $this->actingAs($cashier->fresh())->get(route('admin.staff.index'))->assertForbidden();

    $unverifiedTarget = User::factory()->cashier()->unverified()->create();
    for ($i = 0; $i < 6; $i++) {
        $this->actingAs($admin)
            ->post(route('admin.staff.resend-verification', $unverifiedTarget))
            ->assertRedirect();
    }

    $this->actingAs($admin)
        ->post(route('admin.staff.resend-verification', $unverifiedTarget))
        ->assertStatus(429);
});

test('staff verification link uses configurable 48-hour expiry', function () {
    config(['verification.staff_link_expiry_minutes' => 2880]);
    $cashier = User::factory()->cashier()->unverified()->create();

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(2880),
        ['id' => $cashier->id, 'hash' => sha1($cashier->email)]
    );

    // Travel 24 hours forward (client link would be expired, staff link is still valid)
    $this->travel(24)->hours();
    $this->actingAs($cashier)->get($url)->assertOk()->assertSee('Email verified');
    expect($cashier->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('staff password uncompromised check rejects breached passwords and fails open gracefully when HIBP is unreachable', function () {
    config(['verification.check_uncompromised_passwords' => true]);
    $admin = User::factory()->admin()->create();
    Notification::fake();

    // 1. Simulate HIBP returning a match for SHA1('BreachedStaff99!@#')
    $sha1 = strtoupper(sha1('BreachedStaff99!@#'));
    $suffix = substr($sha1, 5);

    Http::fake([
        'api.pwnedpasswords.com/*' => Http::response("{$suffix}:42\r\n", 200),
    ]);

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'Breached Cashier',
        'email' => 'breached.cashier@gmail.com',
        'password' => 'BreachedStaff99!@#',
        'password_confirmation' => 'BreachedStaff99!@#',
    ])->assertSessionHasErrors('password');

    // 2. Simulate HIBP unreachable (503 / connection failure) -> fails open without 500
    Http::fake([
        'api.pwnedpasswords.com/*' => Http::response('', 503),
    ]);

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'Resilient Cashier',
        'email' => 'resilient.cashier@gmail.com',
        'password' => 'UniqueStrongStaff99!@#',
        'password_confirmation' => 'UniqueStrongStaff99!@#',
    ])->assertRedirect(route('admin.staff.index'));
});

test('real DNS check rejects non-resolvable domain and accepts valid domain', function () {
    config(['verification.email_validation' => 'email:rfc,dns']);
    $admin = User::factory()->admin()->create();
    Notification::fake();

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'Bad DNS',
        'email' => 'user@nonexistent-domain-xyz-99999.invalid',
        'password' => 'StrongStaffPass123!',
        'password_confirmation' => 'StrongStaffPass123!',
    ])->assertSessionHasErrors('email');

    $this->actingAs($admin)->post(route('admin.staff.store'), [
        'name' => 'Good DNS',
        'email' => 'good.dns.staff@gmail.com',
        'password' => 'StrongStaffPass123!',
        'password_confirmation' => 'StrongStaffPass123!',
    ])->assertSessionDoesntHaveErrors();
})->group('network');
