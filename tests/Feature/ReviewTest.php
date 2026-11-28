<?php

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Str;

function createReviewableProduct(): Product
{
    return Product::create([
        'name' => 'Review Test Donut',
        'slug' => 'review-test-donut-' . Str::lower(Str::random(8)),
        'description' => 'A donut for review tests.',
        'image' => 'images/products/test-donut.jpg',
        'category' => 'classic',
        'price' => 3.50,
        'stock' => 10,
        'is_active' => true,
        'is_featured' => false,
    ]);
}

test('authenticated user can submit a review that is stored approved and appears on the product page', function () {
    $user = User::factory()->create();
    $product = createReviewableProduct();

    $response = $this->actingAs($user)->post(route('reviews.store', $product), [
        'rating' => 5,
        'comment' => 'Absolutely amazing donut!',
    ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('reviews', [
        'user_id' => $user->id,
        'product_id' => $product->id,
        'rating' => 5,
        'comment' => 'Absolutely amazing donut!',
        'is_approved' => 1,
    ]);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('Absolutely amazing donut!')
        ->assertSee($user->name)
        ->assertSee('Customer Reviews (1)');
});

test('second review submission by the same user updates the existing review instead of duplicating it', function () {
    $user = User::factory()->create();
    $product = createReviewableProduct();

    $this->actingAs($user)->post(route('reviews.store', $product), [
        'rating' => 4,
        'comment' => 'Pretty good.',
    ])->assertRedirect();

    $this->actingAs($user)->post(route('reviews.store', $product), [
        'rating' => 5,
        'comment' => 'Even better on second thought!',
    ])->assertRedirect();

    expect(Review::query()
        ->where('user_id', $user->id)
        ->where('product_id', $product->id)
        ->count())->toBe(1);

    $this->assertDatabaseHas('reviews', [
        'user_id' => $user->id,
        'product_id' => $product->id,
        'rating' => 5,
        'comment' => 'Even better on second thought!',
        'is_approved' => 1,
    ]);

    $this->assertDatabaseMissing('reviews', [
        'user_id' => $user->id,
        'product_id' => $product->id,
        'comment' => 'Pretty good.',
    ]);
});

test('guest is redirected to login when submitting a review', function () {
    $product = createReviewableProduct();

    $response = $this->post(route('reviews.store', $product), [
        'rating' => 5,
        'comment' => 'Guest review',
    ]);

    $response->assertRedirect(route('login'));
    $this->assertDatabaseCount('reviews', 0);
});
