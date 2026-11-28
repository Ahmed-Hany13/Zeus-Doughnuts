                <!-- Items List -->
                <div class="flex-1 overflow-y-auto p-6 space-y-4" data-cart-items>
                    @if (isset($cart) && $cart->items->isNotEmpty())
                        @foreach ($cart->items as $item)
                            <div
                                class="flex items-center gap-4 bg-amber-50/50 p-3 rounded-2xl border border-amber-100/70">
                                <img src="{{ asset($item->product->image ?: 'images/donut.webp') }}"
                                    alt="{{ $item->product->name }}"
                                    class="w-16 h-16 object-contain rounded-xl bg-white p-1 border border-amber-100 shrink-0">

                                <div class="flex-1 min-w-0">
                                    <h4 class="font-bold text-sm text-zeus-chocolate truncate">
                                        {{ $item->product->name }}</h4>
                                    <p class="text-xs text-zeus-pink font-semibold">
                                        E£{{ number_format($item->product->price, 2) }} each</p>
                                    @if ($item->selections->isNotEmpty())
                                        <ul class="mt-1 space-y-0.5 text-[11px] text-gray-600">
                                            @foreach ($item->selections as $selection)
                                                <li class="truncate">• {{ $selection->quantity }}× {{ $selection->product?->name ?? 'Flavor' }}</li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    <!-- Qty Control -->
                                    <div class="flex items-center gap-2 mt-2">
                                        <form action="{{ route('cart.update', $item->id) }}" method="POST"
                                            class="inline" data-cart-form="update">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="quantity" value="{{ $item->quantity - 1 }}">
                                            <button type="submit"
                                                class="w-6 h-6 rounded-full bg-white border border-gray-300 flex items-center justify-center font-bold text-gray-600 hover:bg-gray-100 active:scale-95 text-xs">-</button>
                                        </form>

                                        <span class="text-xs font-black px-1.5">{{ $item->quantity }}</span>

                                        <form action="{{ route('cart.update', $item->id) }}" method="POST"
                                            class="inline" data-cart-form="update">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="quantity" value="{{ $item->quantity + 1 }}">
                                            <button type="submit"
                                                class="w-6 h-6 rounded-full bg-white border border-gray-300 flex items-center justify-center font-bold text-gray-600 hover:bg-gray-100 active:scale-95 text-xs">+</button>
                                        </form>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <p class="font-black text-sm text-zeus-chocolate">
                                        E£{{ number_format($item->product->price * $item->quantity, 2) }}
                                    </p>
                                    <form action="{{ route('cart.remove', $item->id) }}" method="POST"
                                        class="mt-2" data-cart-form="remove">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-gray-400 hover:text-red-500 text-xs">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center py-16 space-y-4">
                            <div
                                class="w-20 h-20 rounded-full bg-amber-50 mx-auto flex items-center justify-center text-3xl">
                                0</div>
                            <h3 class="font-display font-bold text-lg text-zeus-chocolate">Your basket is empty!</h3>
                            <p class="text-xs text-gray-500 max-w-xs mx-auto">Fill it with our freshly glazed artisanal
                                doughnuts, boxes, and divine cold brews.</p>
                            <a href="{{ route('home') }}" @click="cartOpen = false"
                                class="inline-block bg-zeus-orange text-white text-xs font-bold px-5 py-2.5 rounded-full shadow-md hover:bg-zeus-orange-hover">
                                Explore Doughnuts
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Drawer Footer & Checkout CTA -->
                @php($__drawerTotals = $cartTotals ?? $totals ?? ['subtotal' => 0, 'discount' => 0, 'total' => 0, 'coupon' => null])
                @if (isset($cart) && $cart->items->isNotEmpty())
                    <div class="p-6 bg-zeus-cream-surface border-t border-amber-100 space-y-4" data-cart-footer>

                        <!-- Applied Coupon if exists -->
                        @if (!empty($__drawerTotals['coupon']))
                            <div
                                class="flex items-center justify-between text-xs bg-emerald-50 text-emerald-800 p-2.5 rounded-xl border border-emerald-200">
                                <div class="flex items-center gap-1.5 font-bold">
                                    <span>??? Promo: {{ $__drawerTotals['coupon']->code }}</span>
                                    <span>(-E£{{ number_format($__drawerTotals['discount'], 2) }})</span>
                                </div>
                                <form action="{{ route('cart.coupon.remove') }}" method="POST" data-cart-form="coupon-remove">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="text-emerald-700 hover:text-red-600 font-bold">Remove</button>
                                </form>
                            </div>
                        @endif

                        <div class="space-y-1.5 text-sm">
                            <div class="flex justify-between text-gray-600">
                                <span>Subtotal</span>
                                <span
                                    class="font-bold text-zeus-chocolate">E£{{ number_format($__drawerTotals['subtotal'] ?? 0, 2) }}</span>
                            </div>
                            @if (($__drawerTotals['discount'] ?? 0) > 0)
                                <div class="flex justify-between text-emerald-600 font-bold">
                                    <span>Promo Discount</span>
                                    <span>-E£{{ number_format($__drawerTotals['discount'], 2) }}</span>
                                </div>
                            @endif

                            <div
                                class="border-t border-amber-200/60 pt-2 flex justify-between text-base font-black text-zeus-chocolate">
                                <span>Total (Cash Payment)</span>
                                <span
                                    class="text-zeus-pink text-lg">E£{{ number_format($__drawerTotals['total'] ?? 0, 2) }}</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <a href="{{ route('cart.index') }}"
                                class="text-center py-3 bg-white hover:bg-amber-50 text-zeus-chocolate font-bold text-xs rounded-xl border border-amber-200 transition-colors">
                                View Full Cart
                            </a>
                            <a href="{{ route('checkout.index') }}"
                                class="text-center py-3 bg-zeus-pink hover:bg-zeus-pink-hover text-white font-black text-xs rounded-xl shadow-md transition-all">
                                Checkout Now
                            </a>
                        </div>
                    </div>
                @endif
