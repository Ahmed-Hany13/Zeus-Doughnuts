<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use App\Support\CustomBoxReturnUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        protected CartService $cartService
    ) {}

    /**
     * Display cart page.
     */
    public function index()
    {
        $cart = $this->cartService->getCart();
        $totals = $this->cartService->getTotals($cart);

        return view('cart.index', [
            'cart' => $cart,
            'totals' => $totals,
        ]);
    }

    /**
     * Add product to cart.
     */
    public function add(Request $request)
    {
        $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'selections' => ['nullable', 'array'],
            'return_to' => ['nullable', 'string', 'max:2048'],
        ]);

        $product = Product::findOrFail($request->product_id);
        $isCustomBox = $product->isCustomBox();
        $quantity = (int) ($request->quantity ?: 1);
        $selections = $request->input('selections', []);

        $result = $this->cartService->addItem($product, $quantity, is_array($selections) ? $selections : []);

        if (! $result['success']) {
            if ($request->expectsJson()) {
                return $this->jsonCartResponse($result);
            }

            if ($isCustomBox) {
                return redirect()->route('products.show', $product->slug)
                    ->withErrors(['selections' => $result['message']])
                    ->withInput();
            }

            return back()->with('error', $result['message']);
        }

        if ($isCustomBox) {
            $sessionKey = CustomBoxReturnUrl::sessionKey($product->slug);
            $postedReturnUrl = $request->input('return_to', $request->session()->get($sessionKey));
            $returnUrl = is_string($postedReturnUrl)
                ? CustomBoxReturnUrl::toRelativePath($postedReturnUrl, $request)
                : null;
            $redirectUrl = $returnUrl ?? route('menu');
            $message = __('Custom box added to your basket');

            $request->session()->forget($sessionKey);

            if ($request->expectsJson()) {
                $request->session()->flash('cart_success', $message);
                $result['message'] = $message;

                return $this->jsonCartResponse($result, ['redirect_url' => $redirectUrl]);
            }

            return redirect()->to($redirectUrl)->with('cart_success', $message);
        }

        if ($request->expectsJson()) {
            return $this->jsonCartResponse($result);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Update quantity of an item in cart.
     */
    public function update(Request $request, int $id)
    {
        $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $result = $this->cartService->updateItem($id, (int) $request->quantity);

        if ($request->expectsJson()) {
            return $this->jsonCartResponse($result);
        }

        if (! $result['success']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Remove item from cart.
     */
    public function remove(Request $request, int $id)
    {
        $result = $this->cartService->removeItem($id);

        if ($request->expectsJson()) {
            return $this->jsonCartResponse($result);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Apply coupon code.
     */
    public function applyCoupon(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        $result = $this->cartService->applyCoupon($request->code);

        if ($request->expectsJson()) {
            return $this->jsonCartResponse($result);
        }

        $redirect = $request->input('redirect_to') === 'checkout'
            ? redirect()->route('checkout.index')
            : back();

        if (! $result['success']) {
            return $redirect->with('error', $result['message']);
        }

        return $redirect->with('success', $result['message']);
    }

    /**
     * Remove applied coupon.
     */
    public function removeCoupon(Request $request)
    {
        $this->cartService->removeCoupon();

        $result = [
            'success' => true,
            'message' => 'Coupon removed.',
        ];

        if ($request->expectsJson()) {
            return $this->jsonCartResponse($result);
        }

        $redirect = $request->input('redirect_to') === 'checkout'
            ? redirect()->route('checkout.index')
            : back();

        return $redirect->with('success', $result['message']);
    }

    /**
     * Return JSON summary for header cart counter.
     */
    public function summary()
    {
        $totals = $this->cartService->getTotals();

        return response()->json([
            'item_count' => $totals['item_count'],
            'subtotal' => $totals['subtotal'],
            'formatted_subtotal' => 'E£'.number_format($totals['subtotal'], 2),
            'total' => $totals['total'],
            'formatted_total' => 'E£'.number_format($totals['total'], 2),
        ]);
    }

    /**
     * Build a JSON response with cart totals and refreshed HTML fragments.
     */
    protected function jsonCartResponse(array $result, array $additionalData = []): JsonResponse
    {
        $cart = $this->cartService->getCart();
        $totals = $this->cartService->getTotals($cart);

        $cartItems = [];
        foreach ($cart->items as $item) {
            $cartItems[(int) $item->product_id] = [
                'item_id' => (int) $item->id,
                'product_id' => (int) $item->product_id,
                'quantity' => (int) $item->quantity,
            ];
        }

        $payload = array_merge($result, [
            'cart_count' => $totals['item_count'],
            'subtotal' => $totals['subtotal'],
            'discount' => $totals['discount'],
            'total' => $totals['total'],
            'formatted_subtotal' => 'E£'.number_format($totals['subtotal'], 2),
            'formatted_discount' => 'E£'.number_format($totals['discount'], 2),
            'formatted_total' => 'E£'.number_format($totals['total'], 2),
            'totals' => $totals,
            'cart_items' => $cartItems,
            'drawer_html' => view('partials.cart-drawer', [
                'cart' => $cart,
                'cartTotals' => $totals,
                'totals' => $totals,
            ])->render(),
            'cart_page_html' => view('partials.cart-page', [
                'cart' => $cart,
                'cartTotals' => $totals,
                'totals' => $totals,
            ])->render(),
        ], $additionalData);

        return response()->json($payload, ($result['success'] ?? false) ? 200 : 422);
    }
}
