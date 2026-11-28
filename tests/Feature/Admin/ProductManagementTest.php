<?php

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
});

test('admin can create product with auto-generated unique slug', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
        'name' => 'Zeus Golden Honey Doughnut',
        'slug' => '',
        'description' => 'Delicious Greek honey glaze',
        'category' => 'classic',
        'price' => 4.50,
        'stock' => 25,
        'is_active' => true,
        'is_featured' => true,
    ]);

    $response->assertRedirect(route('admin.products.index'));

    $product = Product::where('name', 'Zeus Golden Honey Doughnut')->first();
    expect($product)->not->toBeNull();
    expect($product->slug)->toBe('zeus-golden-honey-doughnut');
    expect($product->stock)->toBe(25);
    expect($product->is_active)->toBeTrue();
});

test('admin can create box product with component recipe', function () {
    $comp1 = Product::factory()->create(['category' => 'classic']);
    $comp2 = Product::factory()->create(['category' => 'filled']);

    $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
        'name' => 'Mount Olympus Special Box',
        'category' => 'boxes',
        'price' => 19.99,
        'stock' => null,
        'is_active' => true,
        'box_items' => [
            ['product_id' => $comp1->id, 'quantity' => 2],
            ['product_id' => $comp2->id, 'quantity' => 4],
        ],
    ]);

    $response->assertRedirect(route('admin.products.index'));

    $box = Product::where('name', 'Mount Olympus Special Box')->first();
    expect($box)->not->toBeNull();
    expect($box->items->count())->toBe(2);
    expect($box->items->firstWhere('id', $comp1->id)->pivot->quantity)->toBe(2);
    expect($box->items->firstWhere('id', $comp2->id)->pivot->quantity)->toBe(4);
});

test('deleting a product with order history deactivates it instead of deleting', function () {
    $product = Product::factory()->create(['name' => 'Immortal Doughnut', 'is_active' => true]);
    $order = Order::factory()->create();

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'unit_price' => 3.50,
        'quantity' => 1,
        'line_total' => 3.50,
    ]);

    $response = $this->actingAs($this->admin)
        ->delete(route('admin.products.destroy', $product));

    $response->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('warning');

    $product->refresh();
    expect($product->exists)->toBeTrue();
    expect($product->is_active)->toBeFalse();
});

test('deleting a product without order history deletes it permanently', function () {
    $product = Product::factory()->create(['name' => 'Temporary Doughnut']);

    $response = $this->actingAs($this->admin)
        ->delete(route('admin.products.destroy', $product));

    $response->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('success');

    expect(Product::where('id', $product->id)->exists())->toBeFalse();
});

test('creating a classic product with no box items succeeds', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
        'name' => 'Classic Plain',
        'category' => 'classic',
        'price' => 3.50,
        'stock' => 10,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('admin.products.index'));
    $response->assertSessionHasNoErrors();

    $product = Product::where('name', 'Classic Plain')->first();
    expect($product)->not->toBeNull()
        ->and($product->category->value)->toBe('classic')
        ->and($product->items()->count())->toBe(0);
});

test('creating a classic product with a stray blank box items row still succeeds', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
        'name' => 'Classic Stray Row',
        'category' => 'classic',
        'price' => 3.75,
        'stock' => 12,
        'is_active' => true,
        'box_items' => [
            ['product_id' => '', 'quantity' => 1],
        ],
    ]);

    $response->assertRedirect(route('admin.products.index'));
    $response->assertSessionHasNoErrors();

    $product = Product::where('name', 'Classic Stray Row')->first();
    expect($product)->not->toBeNull()
        ->and($product->category->value)->toBe('classic')
        ->and($product->items()->count())->toBe(0);
});

test('creating a boxes product with valid components saves pivot rows', function () {
    $comp1 = Product::factory()->create(['category' => 'classic']);
    $comp2 = Product::factory()->create(['category' => 'filled']);

    $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
        'name' => 'Valid Admin Box',
        'category' => 'boxes',
        'price' => 22.00,
        'stock' => null,
        'is_active' => true,
        'box_items' => [
            ['product_id' => $comp1->id, 'quantity' => 2],
            ['product_id' => $comp2->id, 'quantity' => 1],
        ],
    ]);

    $response->assertRedirect(route('admin.products.index'));
    $response->assertSessionHasNoErrors();

    $box = Product::where('name', 'Valid Admin Box')->first();
    expect($box)->not->toBeNull()
        ->and($box->category->value)->toBe('boxes')
        ->and($box->items()->count())->toBe(2)
        ->and($box->items->firstWhere('id', $comp1->id)->pivot->quantity)->toBe(2)
        ->and($box->items->firstWhere('id', $comp2->id)->pivot->quantity)->toBe(1);
});

test('creating a boxes product with no components fails validation', function () {
    $response = $this->actingAs($this->admin)->from(route('admin.products.create'))->post(route('admin.products.store'), [
        'name' => 'Empty Box',
        'category' => 'boxes',
        'price' => 18.00,
        'stock' => null,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('admin.products.create'));
    $response->assertSessionHasErrors('box_items');
    expect(Product::where('name', 'Empty Box')->exists())->toBeFalse();
});

test('changing a box to classic removes its composition', function () {
    $comp1 = Product::factory()->create(['category' => 'classic']);
    $comp2 = Product::factory()->create(['category' => 'filled']);

    $box = Product::factory()->create([
        'name' => 'Convertible Box',
        'category' => 'boxes',
        'price' => 20.00,
        'stock' => null,
        'is_active' => true,
    ]);
    $box->items()->sync([
        $comp1->id => ['quantity' => 1],
        $comp2->id => ['quantity' => 2],
    ]);

    $response = $this->actingAs($this->admin)->put(route('admin.products.update', $box), [
        'name' => 'Converted Classic',
        'slug' => $box->slug,
        'description' => $box->description,
        'category' => 'classic',
        'price' => 20.00,
        'stock' => 15,
        'is_active' => true,
        'is_featured' => false,
        'image' => $box->image,
    ]);

    $response->assertRedirect(route('admin.products.index'));
    $response->assertSessionHasNoErrors();

    $box->refresh();
    expect($box->name)->toBe('Converted Classic')
        ->and($box->category->value)->toBe('classic')
        ->and($box->items()->count())->toBe(0);
});
