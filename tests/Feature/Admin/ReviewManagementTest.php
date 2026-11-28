<?php

use App\Models\Product;
use App\Models\Review;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
});

test('admin can filter reviews, toggle approval and delete a review', function () {
    $client = User::factory()->create(['role' => 'client']);
    $product = Product::factory()->create(['name' => 'Zeus Pink Sprinkle']);

    $review = Review::create([
        'user_id' => $client->id,
        'product_id' => $product->id,
        'rating' => 5,
        'comment' => 'Heavenly divine sweetness!',
        'is_approved' => false,
    ]);

    // View reviews list
    $response = $this->actingAs($this->admin)->get(route('admin.reviews.index'));
    $response->assertOk()
        ->assertSee('Heavenly divine sweetness!')
        ->assertSee('Zeus Pink Sprinkle');

    // Toggle approval (false -> true)
    $this->actingAs($this->admin)->patch(route('admin.reviews.toggle-approval', $review))
        ->assertRedirect()
        ->assertSessionHas('success');

    $review->refresh();
    expect($review->is_approved)->toBeTrue();

    // Toggle approval (true -> false)
    $this->actingAs($this->admin)->patch(route('admin.reviews.toggle-approval', $review))
        ->assertRedirect();

    $review->refresh();
    expect($review->is_approved)->toBeFalse();

    // Delete review
    $this->actingAs($this->admin)->delete(route('admin.reviews.destroy', $review))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Review::where('id', $review->id)->exists())->toBeFalse();
});
