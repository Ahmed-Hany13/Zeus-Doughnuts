<?php

use App\Models\Product;
use App\Models\User;
use App\Support\ProductCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeDynamicCategoryAdmin(): User
{
    return User::factory()->create([
        'role' => 'admin',
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('admin can create a product with a new category and filter by it on storefront and ajax', function () {
    $admin = makeDynamicCategoryAdmin();
    Product::factory()->create(['name' => 'Classic Donut', 'category' => 'classic', 'is_active' => true]);

    $response = $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'Iced Matcha Latte',
        'product_type' => 'standard',
        'category' => '  Cold   Drinks  ',
        'price' => 55.00,
        'stock' => 20,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('admin.products.index'));
    $response->assertSessionHasNoErrors();

    $drink = Product::where('name', 'Iced Matcha Latte')->firstOrFail();
    expect($drink->category)->toBe('cold-drinks')
        ->and(ProductCategories::label($drink->category))->toBe('Cold Drinks');

    // Storefront menu shows the new tab and filters normally
    $this->get('/')
        ->assertOk()
        ->assertSee('COLD DRINKS');

    $filtered = $this->get('/?category=cold-drinks');
    $filtered->assertOk()
        ->assertSee('Iced Matcha Latte');
    expect($filtered->viewData('products')->pluck('name')->all())
        ->toBe(['Iced Matcha Latte']);

    // AJAX filter returns only that category's products
    $ajax = $this->withHeaders([
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ])->get('/?category=cold-drinks');

    $ajax->assertOk()
        ->assertJsonPath('category', 'cold-drinks')
        ->assertJsonPath('count', 1);
    expect($ajax->json('html'))->toContain('Iced Matcha Latte')
        ->and($ajax->json('html'))->not->toContain('Classic Donut');
});

test('typing the same category with different case and spacing reuses the same category', function () {
    $admin = makeDynamicCategoryAdmin();

    $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'Espresso',
        'product_type' => 'standard',
        'category' => 'Drinks',
        'price' => 30.00,
        'stock' => 10,
        'is_active' => true,
    ])->assertRedirect(route('admin.products.index'));

    $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'Americano',
        'product_type' => 'standard',
        'category' => '  DRINKS  ',
        'price' => 35.00,
        'stock' => 10,
        'is_active' => true,
    ])->assertRedirect(route('admin.products.index'));

    $categories = ProductCategories::available();
    expect(array_count_values($categories)['drinks'] ?? 0)->toBe(1)
        ->and(Product::where('category', 'drinks')->count())->toBe(2);
});

test('reserved slugs, invalid characters, empty, and over-long categories are rejected', function (string $badCategory) {
    $admin = makeDynamicCategoryAdmin();

    $this->actingAs($admin)
        ->from(route('admin.products.create'))
        ->post(route('admin.products.store'), [
            'name' => 'Test Item',
            'product_type' => 'standard',
            'category' => $badCategory,
            'price' => 15.00,
            'stock' => 5,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.products.create'))
        ->assertSessionHasErrors('category');
})->with([
    'empty' => '',
    'whitespace only' => '   ',
    'punctuation only' => '!#$%^&*()',
    'over-long' => str_repeat('a', 41),
    'reserved boxes' => 'boxes',
    'reserved boxes uppercase' => '  BOXES ',
    'reserved all' => 'all',
    'reserved custom' => 'custom',
    'reserved custom-boxes' => 'custom-boxes',
    'reserved admin' => 'admin',
    'reserved menu' => 'menu',
    'reserved search' => 'search',
]);

test('box-type products always get boxes category automatically even if another category is sent', function () {
    $admin = makeDynamicCategoryAdmin();
    $donut = Product::factory()->create(['category' => 'classic', 'is_active' => true]);

    $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'Forced Box',
        'product_type' => 'box',
        'box_type' => 'fixed',
        'category' => 'drinks',
        'price' => 99.00,
        'is_active' => true,
        'box_items' => [
            ['product_id' => $donut->id, 'quantity' => 2],
        ],
    ])->assertRedirect(route('admin.products.index'));

    $box = Product::where('name', 'Forced Box')->firstOrFail();
    expect($box->category)->toBe('boxes')
        ->and($box->isFixedBox())->toBeTrue();
});

test('category with no active products does not appear in storefront tabs until activated', function () {
    $admin = makeDynamicCategoryAdmin();
    Product::factory()->create(['category' => 'classic', 'is_active' => true]);
    $drink = Product::factory()->create(['name' => 'Inactive Drink', 'category' => 'drinks', 'is_active' => false]);

    $this->get('/')
        ->assertOk()
        ->assertSee('CLASSIC')
        ->assertDontSee('DRINKS');

    // Admin list still shows it in filter options
    $this->actingAs($admin)->get(route('admin.products.index'))
        ->assertOk()
        ->assertSee('Drinks');

    // Activating the product makes the storefront tab appear
    $this->actingAs($admin)->put(route('admin.products.update', $drink), [
        'name' => $drink->name,
        'slug' => $drink->slug,
        'product_type' => 'standard',
        'category' => 'drinks',
        'price' => $drink->price,
        'stock' => $drink->stock,
        'is_active' => '1',
    ])->assertRedirect(route('admin.products.index'));

    $this->get('/')
        ->assertOk()
        ->assertSee('DRINKS');
});

test('storefront tabs are ordered classic, filled, cookies first then alphabetically', function () {
    Product::factory()->create(['category' => 'zebra-treats', 'is_active' => true]);
    Product::factory()->create(['category' => 'cookies', 'is_active' => true]);
    Product::factory()->create(['category' => 'drinks', 'is_active' => true]);
    Product::factory()->create(['category' => 'filled', 'is_active' => true]);
    Product::factory()->create(['category' => 'classic', 'is_active' => true]);
    Product::factory()->create(['category' => 'bakery', 'is_active' => true]);

    $response = $this->get('/');
    $response->assertOk();

    expect($response->viewData('categories'))->toBe([
        'classic',
        'filled',
        'cookies',
        'bakery',
        'drinks',
        'zebra-treats',
    ]);
});

test('invalid or unknown storefront category filter parameter is ignored without errors', function (string $badFilter) {
    $donut = Product::factory()->create(['name' => 'Visible Classic', 'category' => 'classic', 'is_active' => true]);

    $this->get('/?category='.urlencode($badFilter))
        ->assertOk()
        ->assertSee($donut->name);

    $this->withHeaders([
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ])->get('/?category='.urlencode($badFilter))
        ->assertOk()
        ->assertJsonPath('category', null)
        ->assertJsonPath('count', 1);
})->with([
    'unknown' => 'does-not-exist',
    'uppercase' => 'CLASSIC',
    'special chars' => '<script>alert(1)</script>',
    'over-long' => str_repeat('x', 50),
]);

test('custom box allowed categories accept only existing non-box categories', function () {
    $admin = makeDynamicCategoryAdmin();
    Product::factory()->create(['category' => 'classic', 'is_active' => true]);
    Product::factory()->create(['category' => 'drinks', 'is_active' => true]);

    // Existing non-box category 'drinks' is accepted
    $this->actingAs($admin)->post(route('admin.products.store'), [
        'name' => 'Drink & Donut Box',
        'product_type' => 'box',
        'box_type' => 'custom',
        'price' => 120,
        'box_size' => 2,
        'allowed_categories' => ['classic', 'drinks'],
        'is_active' => '1',
    ])->assertRedirect(route('admin.products.index'))
        ->assertSessionHasNoErrors();

    // Non-existent category is rejected
    $this->actingAs($admin)->from(route('admin.products.create'))->post(route('admin.products.store'), [
        'name' => 'Invalid Category Box',
        'product_type' => 'box',
        'box_type' => 'custom',
        'price' => 120,
        'box_size' => 2,
        'allowed_categories' => ['nonexistent-cat'],
        'is_active' => '1',
    ])->assertRedirect(route('admin.products.create'))
        ->assertSessionHasErrors('allowed_categories.0');
});

test('cashier and client cannot change a product category and cashier endpoint ignores submitted category', function () {
    $product = Product::factory()->create(['category' => 'classic', 'stock' => 10, 'is_active' => true]);
    $cashier = User::factory()->create(['role' => 'cashier', 'is_active' => true, 'email_verified_at' => now()]);
    $client = User::factory()->create(['role' => 'client', 'is_active' => true, 'email_verified_at' => now()]);

    $this->actingAs($cashier)->put(route('admin.products.update', $product), [
        'name' => $product->name,
        'slug' => $product->slug,
        'category' => 'drinks',
        'price' => $product->price,
    ])->assertForbidden();

    $this->actingAs($client)->put(route('admin.products.update', $product), [
        'name' => $product->name,
        'slug' => $product->slug,
        'category' => 'drinks',
        'price' => $product->price,
    ])->assertForbidden();

    $this->actingAs($cashier)->patch(route('admin.products.cashier-update', $product), [
        'stock' => 15,
        'is_active' => true,
        'category' => 'drinks',
    ])->assertRedirect();

    $product->refresh();
    expect($product->stock)->toBe(15)
        ->and($product->category)->toBe('classic');
});

test('category names containing html are escaped in storefront tabs, cards, and admin list', function () {
    $admin = makeDynamicCategoryAdmin();
    $xssPayload = '<script>alert(1)</script>';
    Product::factory()->create([
        'name' => 'XSS Category Donut',
        'category' => $xssPayload,
        'is_active' => true,
    ]);

    $storefront = $this->get('/')->assertOk();
    $storefront->assertDontSee($xssPayload, false);

    $adminList = $this->actingAs($admin)->get(route('admin.products.index'))->assertOk();
    $adminList->assertDontSee($xssPayload, false);
});
