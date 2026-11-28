<?php

namespace App\Listeners;

use App\Models\Cart;
use App\Services\CartService;
use Illuminate\Auth\Events\Login;

class MergeGuestCart
{
    public function __construct(
        protected CartService $cartService
    ) {}

    /**
     * Handle the event.
     */
    public function handle(Login $event): void
    {
        $token = session('cart_token');

        if (! $token) {
            return;
        }

        $guestCart = Cart::where('session_token', $token)->with('items.selections')->first();

        if (! $guestCart) {
            return;
        }

        $userCart = Cart::firstOrCreate(['user_id' => $event->user->id]);

        $this->cartService->mergeGuestCart($guestCart, $userCart);

        session()->forget('cart_token');
    }
}
