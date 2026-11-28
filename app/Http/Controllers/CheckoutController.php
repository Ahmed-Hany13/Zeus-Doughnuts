<?php

namespace App\Http\Controllers;

use App\Enums\ProductCategory;
use App\Events\OrderPlaced;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderDetailSelection;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cartService
    ) {}

    /**
     * Display checkout screen.
     */
    public function index()
    {
        $cart = $this->cartService->getCart();

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('info', 'Your basket is currently empty. Add some delicious doughnuts first!');
        }

        $totals = $this->cartService->getTotals($cart);
        $user = Auth::user();
        $savedAddresses = $user ? $user->addresses()->latest()->get() : collect();
        $defaultAddress = $savedAddresses->firstWhere('is_default', true) ?: $savedAddresses->first();

        return view('checkout.index', [
            'cart' => $cart,
            'totals' => $totals,
            'user' => $user,
            'savedAddresses' => $savedAddresses,
            'defaultAddress' => $defaultAddress,
        ]);
    }

    /**
     * Process order placement.
     */
    public function store(Request $request)
    {
        $cart = $this->cartService->getCart();

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your basket is empty.');
        }

        // Logged-in users must verify their email before placing an order
        if (Auth::check() && ! Auth::user()->hasVerifiedEmail()) {
            return back()->with('error', 'Please verify your email address before placing an order. Check your inbox or use the resend link.');
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'fulfillment_type' => ['required', 'in:delivery,pickup'],
            'address_id' => ['nullable', 'integer'],
            'delivery_address' => ['nullable', 'required_if:fulfillment_type,delivery', 'string', 'max:255'],
            'delivery_notes' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'save_address' => ['nullable', 'boolean'],
            'address_label' => ['nullable', 'string', 'max:50'],
        ]);

        $addressId = $validated['address_id'] ?? null;
        $isNewDeliveryAddress = $validated['fulfillment_type'] === 'delivery' && empty($addressId);

        if (! empty($addressId)) {
            if (! Auth::check()) {
                return back()->withErrors(['address_id' => 'Invalid selected address.'])->withInput();
            }

            $ownsAddress = Auth::user()->addresses()->where('id', $addressId)->exists();
            if (! $ownsAddress) {
                return back()->withErrors(['address_id' => 'Invalid selected address.'])->withInput();
            }
        }

        $cart->loadMissing('items.product.items', 'items.selections.product');

        // Pre-validate product availability; stock is authoritatively rechecked under lock in the transaction.
        foreach ($cart->items as $item) {
            $product = $item->product;
            if (! $product || ! $product->is_active) {
                return back()->with('error', 'Product "'.($product?->name ?? 'Unknown').'" is no longer available.');
            }
        }

        $totals = $this->cartService->getTotals($cart);
        $coupon = $totals['coupon'];
        $appliedCouponId = session('applied_coupon_id');

        try {
            $order = DB::transaction(function () use ($cart, $validated, $totals, $coupon, $appliedCouponId, $isNewDeliveryAddress) {
                $cart->loadMissing('items.product.items', 'items.selections.product');
                $subtotal = (float) ($totals['subtotal'] ?? 0);

                if ($appliedCouponId) {
                    $lockedCoupon = Coupon::where('id', $appliedCouponId)->lockForUpdate()->first();
                    $invalidReason = null;
                    if (! $lockedCoupon || ! $lockedCoupon->is_active) {
                        $invalidReason = 'The applied coupon is no longer valid.';
                    } elseif ($lockedCoupon->starts_at && now()->lt($lockedCoupon->starts_at)) {
                        $invalidReason = 'The applied coupon is not active yet.';
                    } elseif ($lockedCoupon->expires_at && now()->gt($lockedCoupon->expires_at)) {
                        $invalidReason = 'The applied coupon has expired.';
                    } elseif ($lockedCoupon->max_uses && $lockedCoupon->used_count >= $lockedCoupon->max_uses) {
                        $invalidReason = 'The applied coupon has reached its usage limit.';
                    } elseif ($subtotal < (float) $lockedCoupon->min_order_amount) {
                        $invalidReason = 'Your order no longer meets the minimum amount for this coupon.';
                    }

                    if ($invalidReason) {
                        session()->forget('applied_coupon_id');
                        throw ValidationException::withMessages(['coupon' => $invalidReason]);
                    }

                    $coupon = $lockedCoupon;
                    $discount = $coupon->type === 'percent'
                        ? round(($subtotal * (float) $coupon->value) / 100, 2)
                        : min($subtotal, (float) $coupon->value);
                    $totals = [
                        'subtotal' => $subtotal,
                        'discount' => $discount,
                        'total' => max(0.0, round($subtotal - $discount, 2)),
                        'coupon' => $coupon,
                    ];
                } else {
                    $coupon = null;
                }

                $requiredQuantities = [];
                foreach ($cart->items as $item) {
                    $product = $item->product;
                    if (! $product) {
                        continue;
                    }

                    if ($product->isCustomBox()) {
                        $boxSize = (int) ($product->box_size ?? 0);
                        $selectedTotal = (int) $item->selections->sum('quantity');
                        if ($boxSize < 1 || $selectedTotal !== $boxSize) {
                            throw ValidationException::withMessages([
                                'stock' => "Custom box \"{$product->name}\" must contain exactly {$boxSize} items.",
                            ]);
                        }

                        if (! $product->allow_duplicates && $item->selections->contains(fn ($sel) => (int) $sel->quantity > 1)) {
                            throw ValidationException::withMessages([
                                'stock' => "Duplicate flavors are not allowed in \"{$product->name}\".",
                            ]);
                        }

                        foreach ($item->selections as $selection) {
                            $requiredQuantities[$selection->product_id] = ($requiredQuantities[$selection->product_id] ?? 0)
                                + ((int) $selection->quantity * (int) $item->quantity);
                        }
                    } elseif ($product->isBox()) {
                        foreach ($product->items as $componentDonut) {
                            $componentQty = (int) ($componentDonut->pivot->quantity ?? 1);
                            $requiredQuantities[$componentDonut->id] = ($requiredQuantities[$componentDonut->id] ?? 0)
                                + ($componentQty * (int) $item->quantity);
                        }
                    } else {
                        $requiredQuantities[$product->id] = ($requiredQuantities[$product->id] ?? 0) + (int) $item->quantity;
                    }
                }

                $productIds = array_keys($requiredQuantities);
                sort($productIds);

                $lockedProducts = empty($productIds)
                    ? collect()
                    : Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                foreach ($cart->items as $item) {
                    $product = $item->product;
                    if (! $product || ! $product->isCustomBox()) {
                        continue;
                    }

                    $allowedCategories = array_values(array_diff(
                        $product->allowed_categories ?? [],
                        [ProductCategory::Boxes->value]
                    ));

                    foreach ($item->selections as $selection) {
                        $lockedFlavor = $lockedProducts->get($selection->product_id);
                        if (! $lockedFlavor || ! $lockedFlavor->is_active) {
                            $flavorName = $lockedFlavor?->name ?? $selection->product?->name ?? 'Selected flavor';
                            throw ValidationException::withMessages([
                                'stock' => "Sorry, {$flavorName} is no longer available.",
                            ]);
                        }

                        if (! in_array($lockedFlavor->category->value, $allowedCategories, true)) {
                            throw ValidationException::withMessages([
                                'stock' => "{$lockedFlavor->name} is not allowed in \"{$product->name}\".",
                            ]);
                        }
                    }
                }

                foreach ($requiredQuantities as $productId => $neededQuantity) {
                    $lockedProduct = $lockedProducts->get($productId);
                    if (! $lockedProduct) {
                        throw ValidationException::withMessages([
                            'stock' => 'Sorry, this item just sold out or doesn\'t have enough stock.',
                        ]);
                    }

                    if (! is_null($lockedProduct->stock) && $lockedProduct->stock < $neededQuantity) {
                        throw ValidationException::withMessages([
                            'stock' => 'Sorry, '.$lockedProduct->name.' just sold out or doesn\'t have enough stock.',
                        ]);
                    }
                }

                // Generate unique order number (e.g. ZD-A7F-8392)
                $orderNumber = 'ZD-'.strtoupper(Str::random(3)).'-'.rand(1000, 9999);
                while (Order::where('order_number', $orderNumber)->exists()) {
                    $orderNumber = 'ZD-'.strtoupper(Str::random(3)).'-'.rand(1000, 9999);
                }

                $order = Order::create([
                    'order_number' => $orderNumber,
                    'user_id' => Auth::id(),
                    'coupon_id' => $coupon?->id,
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'customer_email' => ($validated['customer_email'] ?? null) ?: (Auth::user()?->email),
                    'fulfillment_type' => $validated['fulfillment_type'],
                    'delivery_city' => $validated['fulfillment_type'] === 'delivery' ? config('shop.delivery_city') : null,
                    'delivery_address' => $validated['fulfillment_type'] === 'delivery' ? ($validated['delivery_address'] ?? null) : null,
                    'delivery_notes' => $validated['delivery_notes'] ?? null,
                    'status' => 'pending',
                    'payment_method' => 'cash',
                    'payment_status' => 'unpaid',
                    'subtotal' => $totals['subtotal'],
                    'discount_amount' => $totals['discount'],
                    'total' => $totals['total'],
                    'notes' => $validated['notes'] ?? null,
                ]);

                // Create Order Details and decrement inventory
                foreach ($cart->items as $item) {
                    $product = $item->product;

                    $orderDetail = OrderDetail::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'unit_price' => $product->price,
                        'quantity' => $item->quantity,
                        'line_total' => round($product->price * $item->quantity, 2),
                    ]);

                    if ($product->isCustomBox()) {
                        foreach ($item->selections as $selection) {
                            $lockedFlavor = $lockedProducts->get($selection->product_id);
                            OrderDetailSelection::create([
                                'order_detail_id' => $orderDetail->id,
                                'product_id' => $selection->product_id,
                                'product_name' => $lockedFlavor?->name ?? $selection->product?->name ?? 'Flavor',
                                'quantity' => $selection->quantity,
                            ]);

                            $totalDeduct = (int) $selection->quantity * (int) $item->quantity;
                            if ($lockedFlavor && ! is_null($lockedFlavor->stock)) {
                                $lockedFlavor->decrement('stock', $totalDeduct);
                            }
                        }
                    } elseif ($product->isBox()) {
                        // Box inventory deduction: decrement stock of each underlying doughnut.
                        foreach ($product->items as $componentDonut) {
                            $componentQty = (int) ($componentDonut->pivot->quantity ?? 1);
                            $totalDeduct = $componentQty * (int) $item->quantity;
                            $lockedComponent = $lockedProducts->get($componentDonut->id);
                            if ($lockedComponent && ! is_null($lockedComponent->stock)) {
                                $lockedComponent->decrement('stock', $totalDeduct);
                            }
                        }
                    } else {
                        // Regular doughnut / drink: decrement directly
                        $lockedItemProduct = $lockedProducts->get($product->id);
                        if ($lockedItemProduct && ! is_null($lockedItemProduct->stock)) {
                            $lockedItemProduct->decrement('stock', (int) $item->quantity);
                        }
                    }
                }

                // Increment coupon used count
                if ($coupon) {
                    $coupon->increment('used_count');
                }

                // Optionally save a new address for authenticated user
                if (Auth::check() && $isNewDeliveryAddress && ! empty($validated['save_address'])) {
                    $city = (string) config('shop.delivery_city');
                    $street = trim((string) ($validated['delivery_address'] ?? ''));

                    $duplicateExists = Auth::user()->addresses()
                        ->whereRaw('LOWER(TRIM(address_line)) = ?', [mb_strtolower($street)])
                        ->exists();

                    if (! $duplicateExists) {
                        $isFirstAddress = ! Auth::user()->addresses()->exists();
                        $label = trim((string) ($validated['address_label'] ?? ''));
                        if ($label === '') {
                            $label = Auth::user()->addresses()->where('label', 'Home')->exists()
                                ? (trim(Str::before($street, ',')) ?: 'Home')
                                : 'Home';
                        }

                        Address::create([
                            'user_id' => Auth::id(),
                            'label' => $label,
                            'recipient_name' => $validated['customer_name'],
                            'phone' => $validated['customer_phone'],
                            'city' => $city,
                            'address_line' => $street,
                            'notes' => $validated['delivery_notes'] ?? null,
                            'is_default' => $isFirstAddress,
                        ]);
                    }
                }

                // Clear cart & session coupon
                $this->cartService->clear();

                return $order;
            });

            try {
                OrderPlaced::dispatch($order);
            } catch (\Throwable $e) {
                Log::error('Failed to dispatch new order notification.', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'exception' => $e->getMessage(),
                ]);
            }

            if ($order->user_id === null) {
                $guestOrders = session('guest_order_numbers', []);
                if (! is_array($guestOrders)) {
                    $guestOrders = [];
                }
                $guestOrders[] = $order->order_number;
                session(['guest_order_numbers' => array_values(array_unique($guestOrders))]);
            }

            return redirect()->route('orders.show', $order->order_number)
                ->with('success', 'Your order has been placed successfully. Fresh doughnuts are on their way!');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $couponMessage = $errors['coupon'][0] ?? null;
            if ($couponMessage) {
                return redirect()->route('checkout.index')->with('error', $couponMessage);
            }

            $message = collect($errors)->flatten()->first()
                ?? 'Sorry, an item in your basket just sold out or doesn\'t have enough stock.';

            return redirect()->route('cart.index')->with('error', $message);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'We encountered an error placing your order. Please try again or call our store.');
        }
    }
}
