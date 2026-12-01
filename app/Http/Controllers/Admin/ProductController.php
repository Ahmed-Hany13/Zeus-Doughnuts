<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CashierProductUpdateRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Services\AdminAuditLogger;
use App\Support\ProductCategories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function __construct(private readonly AdminAuditLogger $auditLogger) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Product::class);

        $categories = ProductCategories::available();
        $rawCategory = $request->query('category');
        $selectedCategory = is_string($rawCategory)
            && ProductCategories::isValidSlug($rawCategory)
            && in_array($rawCategory, $categories, true)
            ? $rawCategory
            : null;

        $query = Product::query()->with(['items']);

        if ($selectedCategory !== null) {
            $query->where('category', $selectedCategory);
        }

        if ($status = $request->query('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $products = $query->latest()->paginate(10)->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $categories,
            'currentCategory' => $selectedCategory,
            'currentStatus' => $request->query('status'),
            'search' => $request->query('search'),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Product::class);

        $nonBoxProducts = Product::query()
            ->where('category', '!=', ProductCategories::BOXES)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.products.create', [
            'categories' => ProductCategories::availableNonBox(),
            'nonBoxProducts' => $nonBoxProducts,
        ]);
    }

    public function store(ProductRequest $request)
    {
        Gate::authorize('create', Product::class);

        $data = $request->safe()->except(['image_file', 'box_items', 'box_type', 'product_type']);

        // Handle Image upload
        if ($request->hasFile('image_file')) {
            $path = Storage::disk('public')->putFile('products', $request->file('image_file'));
            $data['image'] = 'storage/'.$path;
        } elseif (empty($data['image'])) {
            $data['image'] = 'images/products/traditional-glazed.svg';
        }

        $product = Product::create($data);

        // Sync box composition only for fixed boxes (custom boxes do not use box_items)
        if ($product->isFixedBox()) {
            $this->syncBoxItems($product, $request->validated('box_items') ?? []);
        }

        $this->auditLogger->log('created', $product, [], $product->toArray());

        return redirect()->route('admin.products.index')
            ->with('success', "Product '{$product->name}' created successfully.");
    }

    public function edit(Product $product)
    {
        Gate::authorize('update', $product);

        $product->load(['items']);

        $nonBoxProducts = Product::query()
            ->where('category', '!=', ProductCategories::BOXES)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => ProductCategories::availableNonBox(),
            'nonBoxProducts' => $nonBoxProducts,
        ]);
    }

    public function update(ProductRequest $request, Product $product)
    {
        Gate::authorize('update', $product);

        $data = $request->safe()->except(['image_file', 'box_items', 'box_type', 'product_type']);

        // Handle Image upload
        if ($request->hasFile('image_file')) {
            $path = Storage::disk('public')->putFile('products', $request->file('image_file'));
            $data['image'] = 'storage/'.$path;
        }

        $before = $product->getOriginal();

        $product->update($data);

        // If fixed box, sync items; otherwise detach items (custom box or non-box)
        if ($product->isFixedBox()) {
            $this->syncBoxItems($product, $request->validated('box_items') ?? []);
        } else {
            $product->items()->detach();
        }

        $this->auditLogger->log('updated', $product, $before, $product->fresh()->toArray());

        return redirect()->route('admin.products.index')
            ->with('success', "Product '{$product->name}' updated successfully.");
    }

    public function cashierUpdate(CashierProductUpdateRequest $request, Product $product)
    {
        Gate::authorize('updateCashierStock', $product);

        $validated = $request->validated();

        if ($product->isBox() && array_key_exists('stock', $validated) && $validated['stock'] !== null) {
            throw ValidationException::withMessages([
                'stock' => 'Box-type products derive availability from their components and cannot have direct stock.',
            ]);
        }

        $result = DB::transaction(function () use ($product, $validated) {
            $lockedProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

            $before = [
                'stock' => $lockedProduct->stock,
                'is_active' => (bool) $lockedProduct->is_active,
            ];

            $updates = [
                'is_active' => (bool) $validated['is_active'],
            ];

            if (! $lockedProduct->isBox() && array_key_exists('stock', $validated)) {
                $updates['stock'] = $validated['stock'];
            }

            $lockedProduct->update($updates);

            $after = [
                'stock' => $lockedProduct->stock,
                'is_active' => (bool) $lockedProduct->is_active,
            ];

            return [
                'product' => $lockedProduct,
                'before' => $before,
                'after' => $after,
            ];
        });

        $this->auditLogger->log(
            'cashier_updated',
            $result['product'],
            $result['before'],
            $result['after']
        );

        return redirect()->route('admin.products.index')
            ->with('success', "Product '{$result['product']->name}' stock/availability updated.");
    }

    public function destroy(Product $product)
    {
        Gate::authorize('delete', $product);
        // Prevent deleting a product that has order history (deactivate instead)
        if ($product->orderDetails()->exists()) {
            $before = ['is_active' => $product->is_active];
            $product->update(['is_active' => false]);
            $this->auditLogger->log('deactivated', $product, $before, ['is_active' => false]);

            return redirect()->route('admin.products.index')
                ->with('warning', "Product '{$product->name}' cannot be deleted because it exists in past customer orders. It has been deactivated instead.");
        }

        $before = $product->toArray();
        $productId = $product->id;
        $productName = $product->name;
        $product->items()->detach();
        $product->boxes()->detach();
        $product->delete();

        $this->auditLogger->log('deleted', Product::class, $before, [], $productId);

        return redirect()->route('admin.products.index')
            ->with('success', "Product '{$productName}' deleted successfully.");
    }

    /**
     * Helper to sync box constituent components.
     */
    protected function syncBoxItems(Product $box, array $boxItems): void
    {
        $syncData = [];

        foreach ($boxItems as $item) {
            $productId = $item['product_id'] ?? null;
            $quantity = (int) ($item['quantity'] ?? 0);

            if ($productId && $quantity > 0) {
                $syncData[$productId] = ['quantity' => $quantity];
            }
        }

        $box->items()->sync($syncData);
    }
}
