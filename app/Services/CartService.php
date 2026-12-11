<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Support\ProductCategories;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CartService
{
    /**
     * Get or create the current active cart (User or Guest).
     */
    public function getCart(): Cart
    {
        if (Auth::check()) {
            $user = Auth::user();
            $cart = Cart::firstOrCreate(['user_id' => $user->id]);

            $guestToken = session('cart_token');
            if ($guestToken) {
                $guestCart = Cart::where('session_token', $guestToken)->with('items.selections')->first();
                if ($guestCart && $guestCart->id !== $cart->id) {
                    $this->mergeGuestCart($guestCart, $cart);
                }
                session()->forget('cart_token');
            }

            return $cart->load(['items.product.items', 'items.selections.product']);
        }


        $token = session('cart_token');
        if (! $token) {
            $token = Str::random(40);
            session(['cart_token' => $token]);
        }

        $cart = Cart::firstOrCreate(['session_token' => $token]);

        return $cart->load(['items.product.items', 'items.selections.product']);
    }

    /**
     * Read-only cart lookup for display purposes.
     * For guests without a cart_token or persisted cart, returns an unsaved empty Cart
     * without inserting a DB row or setting a session token.
     */
    public function peekCart(): Cart
    {
        if (Auth::check()) {
            return $this->getCart();
        }

        $token = session('cart_token');
        if ($token) {
            $cart = Cart::where('session_token', $token)
                ->with(['items.product.items', 'items.selections.product'])
                ->first();

            if ($cart) {
                return $cart;
            }
        }

        $emptyCart = new Cart;
        $emptyCart->setRelation('items', new Collection);

        return $emptyCart;
    }

    public function mergeGuestCart(Cart $guestCart, Cart $userCart): void
    {
        $guestCart->loadMissing('items.selections');

        foreach ($guestCart->items as $item) {
            $selectionHash = (string) ($item->selection_hash ?? '');
            $existing = $userCart->items()
                ->where('product_id', $item->product_id)
                ->where('selection_hash', $selectionHash)
                ->first();

            if ($existing) {
                $existing->increment('quantity', $item->quantity);
                $item->delete();
            } else {
                $item->update(['cart_id' => $userCart->id]);
            }
        }

        $guestCart->delete();
    }

    /**
     * Get current cart summary including subtotal, coupon discount, and total.
     */
    public function getTotals(?Cart $cart = null): array
    {
        $cart = $cart ?: $this->getCart();

        $subtotal = 0.0;
        $itemCount = 0;

        foreach ($cart->items as $item) {
            if ($item->product) {
                $subtotal += (float) ($item->product->price * $item->quantity);
                $itemCount += (int) $item->quantity;
            }
        }

        $discount = 0.0;
        $coupon = $this->getAppliedCoupon($subtotal);

        if ($coupon) {
            if ($coupon->type === 'percent') {
                $discount = round(($subtotal * (float) $coupon->value) / 100, 2);
            } else {
                $discount = min($subtotal, (float) $coupon->value);
            }
        }

        $total = max(0.0, round($subtotal - $discount, 2));

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'item_count' => $itemCount,
            'coupon' => $coupon,
        ];
    }

    public function addItem(Product $product, int $quantity = 1, array $selections = []): array
    {
        if ($quantity <= 0) {
            return ['success' => false, 'message' => 'Quantity must be at least 1.'];
        }

        if (! $product->is_active) {
            return ['success' => false, 'message' => 'Sorry, "'.$product->name.'" is currently unavailable.'];
        }

        if ($product->isCustomBox()) {
            return $this->addCustomBoxItem($product, $quantity, $selections);
        }

        $product->loadMissing('items');
        $available = $product->availableQuantity();
        if ($available <= 0) {
            return ['success' => false, 'message' => 'Sorry, "'.$product->name.'" is currently sold out.'];
        }

        $cart = $this->getCart();
        $item = $cart->items()
            ->where('product_id', $product->id)
            ->where('selection_hash', '')
            ->first();

        $currentQty = $item ? $item->quantity : 0;
        $newQty = $currentQty + $quantity;

        if ($newQty > $available) {
            $allowedAdd = max(0, $available - $currentQty);
            if ($allowedAdd <= 0) {
                return [
                    'success' => false,
                    'message' => 'You already have all available units ('.$available.') of "'.$product->name.'" in your cart.',
                ];
            }

            return [
                'success' => false,
                'message' => 'Only '.$available.' available in total. You can add at most '.$allowedAdd.' more.',
            ];
        }

        $cart->loadMissing('items.product');
        if ($cart->items->contains(fn (CartItem $cartItem) => $cartItem->product?->isCustomBox())) {
            $existingDemand = $this->getCartFlavorDemand($cart);
            $addedDemand = $this->getProductFlavorDemand($product, $quantity);
            if ($stockError = $this->validateFlavorDemand($existingDemand, $addedDemand)) {
                return ['success' => false, 'message' => $stockError];
            }
        }

        if ($item) {
            $item->update(['quantity' => $newQty]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'selection_hash' => '',
            ]);
        }

        return [
            'success' => true,
            'message' => '"'.$product->name.'" added to your basket!',
            'totals' => $this->getTotals(),
        ];
    }

    /**
     * Add a custom (Build-Your-Own) box to cart with validated flavor selections.
     */
    protected function addCustomBoxItem(Product $box, int $quantity, array $rawSelections): array
    {
        $boxSize = (int) ($box->box_size ?? 0);
        if ($boxSize < 1) {
            return ['success' => false, 'message' => 'This custom box is not configured properly.'];
        }

        $normalized = $this->normalizeSelections($rawSelections);
        $totalSelected = array_sum($normalized);

        if ($totalSelected !== $boxSize) {
            return [
                'success' => false,
                'message' => "Please select exactly {$boxSize} items for \"{$box->name}\" (currently {$totalSelected}).",
            ];
        }

        if (! $box->allow_duplicates) {
            foreach ($normalized as $qty) {
                if ($qty > 1) {
                    return [
                        'success' => false,
                        'message' => 'Duplicate flavors are not allowed in "'.$box->name.'".',
                    ];
                }
            }
        }

        $allowedCategories = array_values(array_diff(
            $box->allowed_categories ?? [],
            [ProductCategories::BOXES]
        ));

        $flavors = Product::whereIn('id', array_keys($normalized))->get()->keyBy('id');

        foreach ($normalized as $flavorId => $qty) {
            $flavor = $flavors->get($flavorId);
            if (! $flavor || ! $flavor->is_active) {
                return ['success' => false, 'message' => 'One or more selected flavors are no longer available.'];
            }

            if (! in_array($flavor->category, $allowedCategories, true)) {
                return [
                    'success' => false,
                    'message' => '"'.$flavor->name.'" is not allowed in "'.$box->name.'".',
                ];
            }

            if (! is_null($flavor->stock) && $flavor->stock <= 0) {
                return [
                    'success' => false,
                    'message' => 'Sorry, "'.$flavor->name.'" is currently out of stock.',
                ];
            }
        }

        $cart = $this->getCart();
        $existingDemand = $this->getCartFlavorDemand($cart);
        $addedDemand = [];
        foreach ($normalized as $flavorId => $perBoxQty) {
            $addedDemand[$flavorId] = $perBoxQty * $quantity;
        }

        if ($stockError = $this->validateFlavorDemand($existingDemand, $addedDemand)) {
            return ['success' => false, 'message' => $stockError];
        }

        $selectionHash = CartItem::computeSelectionHash($normalized);
        $existingItem = $cart->items()
            ->where('product_id', $box->id)
            ->where('selection_hash', $selectionHash)
            ->first();

        if ($existingItem) {
            $existingItem->increment('quantity', $quantity);
        } else {
            $cartItem = $cart->items()->create([
                'product_id' => $box->id,
                'quantity' => $quantity,
                'selection_hash' => $selectionHash,
            ]);

            foreach ($normalized as $flavorId => $perBoxQty) {
                $cartItem->selections()->create([
                    'product_id' => $flavorId,
                    'quantity' => $perBoxQty,
                ]);
            }
        }

        return [
            'success' => true,
            'message' => '"'.$box->name.'" added to your basket!',
            'totals' => $this->getTotals(),
        ];
    }

    /**
     * Update quantity of an item in cart.
     */
    public function updateItem(int $itemId, int $quantity): array
    {
        $cart = $this->getCart();
        $item = $cart->items()->where('id', $itemId)->with(['product.items', 'selections.product'])->first();

        if (! $item) {
            return ['success' => false, 'message' => 'Item not found in your basket.'];
        }

        if ($quantity <= 0) {
            $item->delete();

            return [
                'success' => true,
                'message' => 'Item removed from your basket.',
                'totals' => $this->getTotals(),
            ];
        }

        $existingDemand = $this->getCartFlavorDemand($cart, $item->id);
        $newDemand = $this->getCartItemFlavorDemand($item, $quantity);

        if ($stockError = $this->validateFlavorDemand($existingDemand, $newDemand)) {
            return [
                'success' => false,
                'message' => $stockError,
                'adjusted_quantity' => $item->quantity,
            ];
        }

        $item->update(['quantity' => $quantity]);

        return [
            'success' => true,
            'message' => 'Basket updated.',
            'totals' => $this->getTotals(),
        ];
    }

    /**
     * Normalize selection inputs into [product_id => quantity].
     */
    protected function normalizeSelections(array $rawSelections): array
    {
        $normalized = [];

        foreach ($rawSelections as $key => $value) {
            if (is_array($value)) {
                $productId = (int) ($value['product_id'] ?? 0);
                $qty = (int) ($value['quantity'] ?? 0);
            } else {
                $productId = (int) $key;
                $qty = (int) $value;
            }

            if ($productId > 0 && $qty > 0) {
                $normalized[$productId] = ($normalized[$productId] ?? 0) + $qty;
            }
        }

        ksort($normalized);

        return $normalized;
    }

    /**
     * Aggregate total demand per flavor product across all items in the cart.
     */
    public function getCartFlavorDemand(Cart $cart, ?int $excludeCartItemId = null): array
    {
        $cart->loadMissing(['items.product.items', 'items.selections']);
        $demand = [];

        foreach ($cart->items as $cartItem) {
            if ($excludeCartItemId !== null && $cartItem->id === $excludeCartItemId) {
                continue;
            }

            foreach ($this->getCartItemFlavorDemand($cartItem, (int) $cartItem->quantity) as $flavorId => $qty) {
                $demand[$flavorId] = ($demand[$flavorId] ?? 0) + $qty;
            }
        }

        return $demand;
    }

    protected function getCartItemFlavorDemand(CartItem $item, int $boxQuantity): array
    {
        $product = $item->product;
        if (! $product || $boxQuantity <= 0) {
            return [];
        }

        if ($product->isCustomBox()) {
            $demand = [];
            foreach ($item->selections as $selection) {
                $demand[$selection->product_id] = ($demand[$selection->product_id] ?? 0) + ((int) $selection->quantity * $boxQuantity);
            }

            return $demand;
        }

        return $this->getProductFlavorDemand($product, $boxQuantity);
    }

    protected function getProductFlavorDemand(Product $product, int $quantity): array
    {
        if ($quantity <= 0) {
            return [];
        }

        if ($product->isFixedBox()) {
            $product->loadMissing('items');
            $demand = [];
            foreach ($product->items as $component) {
                $compQty = (int) ($component->pivot->quantity ?? 1);
                $demand[$component->id] = ($demand[$component->id] ?? 0) + ($compQty * $quantity);
            }

            return $demand;
        }

        if (! $product->isBox()) {
            return [$product->id => $quantity];
        }

        return [];
    }

    protected function validateFlavorDemand(array $existingDemand, array $addedDemand): ?string
    {
        if (empty($addedDemand)) {
            return null;
        }

        $products = Product::whereIn('id', array_keys($addedDemand))->get()->keyBy('id');

        foreach ($addedDemand as $productId => $addQty) {
            $flavor = $products->get($productId);
            if (! $flavor || ! $flavor->is_active) {
                return 'One of the selected items is no longer available.';
            }

            if (is_null($flavor->stock)) {
                continue;
            }

            $totalNeeded = ($existingDemand[$productId] ?? 0) + $addQty;
            if ($totalNeeded > $flavor->stock) {
                $remaining = max(0, $flavor->stock - ($existingDemand[$productId] ?? 0));

                return "Not enough stock for \"{$flavor->name}\" (only {$remaining} more available).";
            }
        }

        return null;
    }

    /**
     * Remove item from cart.
     */
    public function removeItem(int $itemId): array
    {
        $cart = $this->getCart();
        $item = $cart->items()->where('id', $itemId)->first();

        if ($item) {
            $item->delete();
        }

        return [
            'success' => true,
            'message' => 'Item removed.',
            'totals' => $this->getTotals(),
        ];
    }

    /**
     * Apply coupon code.
     */
    public function applyCoupon(string $code): array
    {
        $cart = $this->getCart();
        $subtotal = 0.0;
        foreach ($cart->items as $item) {
            $subtotal += (float) ($item->product->price * $item->quantity);
        }

        $code = trim(strtoupper($code));
        $coupon = Coupon::where('code', $code)->first();

        if (! $coupon) {
            return ['success' => false, 'message' => 'Invalid promo code.'];
        }

        if (! $coupon->is_active) {
            return ['success' => false, 'message' => 'This promo code is no longer active.'];
        }

        if ($coupon->starts_at && now()->lt($coupon->starts_at)) {
            return ['success' => false, 'message' => 'This promo code has not started yet.'];
        }

        if ($coupon->expires_at && now()->gt($coupon->expires_at)) {
            return ['success' => false, 'message' => 'This promo code has expired.'];
        }

        if ($coupon->max_uses && $coupon->used_count >= $coupon->max_uses) {
            return ['success' => false, 'message' => 'This promo code has reached its usage limit.'];
        }

        if ($subtotal < (float) $coupon->min_order_amount) {
            return [
                'success' => false,
                'message' => 'Minimum order amount for this coupon is $'.number_format($coupon->min_order_amount, 2).'.',
            ];
        }

        session(['applied_coupon_id' => $coupon->id]);

        return [
            'success' => true,
            'message' => 'Coupon "'.$coupon->code.'" applied successfully!',
            'totals' => $this->getTotals(),
        ];
    }

    /**
     * Remove applied coupon.
     */
    public function removeCoupon(): void
    {
        session()->forget('applied_coupon_id');
    }

    /**
     * Clear all cart items and coupon.
     */
    public function clear(): void
    {
        $cart = $this->getCart();
        $cart->items()->delete();
        $this->removeCoupon();
    }

    /**
     * Retrieve and validate the applied coupon against current subtotal.
     */
    public function getAppliedCoupon(float $subtotal): ?Coupon
    {
        $couponId = session('applied_coupon_id');
        if (! $couponId) {
            return null;
        }

        $coupon = Coupon::find($couponId);
        if (! $coupon || ! $coupon->is_active) {
            session()->forget('applied_coupon_id');

            return null;
        }

        if ($coupon->starts_at && now()->lt($coupon->starts_at)) {
            session()->forget('applied_coupon_id');

            return null;
        }

        if ($coupon->expires_at && now()->gt($coupon->expires_at)) {
            session()->forget('applied_coupon_id');

            return null;
        }

        if ($coupon->max_uses && $coupon->used_count >= $coupon->max_uses) {
            session()->forget('applied_coupon_id');

            return null;
        }

        if ($subtotal < (float) $coupon->min_order_amount) {
            // Do not delete right away if cart is temporarily empty, but don't apply discount
            return null;
        }

        return $coupon;
    }
}
