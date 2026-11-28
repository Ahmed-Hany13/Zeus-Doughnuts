<?php

use App\Models\Coupon;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
});

test('admin can create a valid coupon with percent max 100 validation', function () {
    // Valid coupon
    $response = $this->actingAs($this->admin)->post(route('admin.coupons.store'), [
        'code' => 'summer50',
        'type' => 'percent',
        'value' => 50,
        'min_order_amount' => 20,
        'max_uses' => 100,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('admin.coupons.index'));
    $coupon = Coupon::where('code', 'SUMMER50')->first();
    expect($coupon)->not->toBeNull();
    expect($coupon->code)->toBe('SUMMER50'); // Capitalized
    expect((float) $coupon->value)->toBe(50.0);

    // Invalid percent > 100
    $invalidResponse = $this->actingAs($this->admin)->post(route('admin.coupons.store'), [
        'code' => 'INVALID150',
        'type' => 'percent',
        'value' => 150,
    ]);

    $invalidResponse->assertSessionHasErrors('value');
});

test('admin can update and delete coupons', function () {
    $coupon = Coupon::factory()->create(['code' => 'SPRING10', 'value' => 10]);

    $this->actingAs($this->admin)->put(route('admin.coupons.update', $coupon), [
        'code' => 'SPRING20',
        'type' => 'percent',
        'value' => 20,
        'min_order_amount' => 10,
        'is_active' => true,
    ])->assertRedirect(route('admin.coupons.index'));

    $coupon->refresh();
    expect($coupon->code)->toBe('SPRING20');
    expect((float) $coupon->value)->toBe(20.0);

    $this->actingAs($this->admin)->delete(route('admin.coupons.destroy', $coupon))
        ->assertRedirect(route('admin.coupons.index'));

    expect(Coupon::where('id', $coupon->id)->exists())->toBeFalse();
});
