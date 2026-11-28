@php($__totals = $totals ?? $cartTotals ?? ['subtotal' => 0, 'discount' => 0, 'total' => 0, 'item_count' => 0, 'coupon' => null])
@if($cart->items->isNotEmpty())
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- Left: Items Table / List -->
        <div class="lg:col-span-8 bg-white rounded-3xl p-6 sm:p-8 border border-amber-100 shadow-sm space-y-6">
            <div class="space-y-4">
                @foreach($cart->items as $item)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-2xl bg-amber-50/40 border border-amber-100/70">

                        <div class="flex items-center gap-4">
                            <img src="{{ asset($item->product->image ?: 'images/donut.webp') }}"
                                 alt="{{ $item->product->name }}"
                                 class="w-16 h-16 object-contain rounded-xl bg-white p-1 border border-amber-100 shrink-0">
                            <div>
                                <a href="{{ route('products.show', $item->product->slug) }}" class="font-display font-bold text-base text-zeus-chocolate hover:text-zeus-pink">
                                    {{ $item->product->name }}
                                </a>
                                <p class="text-xs text-gray-500 font-medium">E£{{ number_format($item->product->price, 2) }} each</p>
                                @if ($item->selections->isNotEmpty())
                                    <ul class="mt-1.5 flex flex-wrap gap-1.5">
                                        @foreach ($item->selections as $selection)
                                            <li class="text-[11px] font-semibold bg-white text-zeus-chocolate px-2 py-0.5 rounded-full border border-amber-200">
                                                {{ $selection->quantity }}× {{ $selection->product?->name ?? 'Flavor' }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-6">
                            <!-- Qty Control -->
                            <div class="flex items-center gap-2 bg-white px-3 py-1.5 rounded-full border border-amber-200">
                                <form action="{{ route('cart.update', $item->id) }}" method="POST" data-cart-form="update">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="quantity" value="{{ $item->quantity - 1 }}">
                                    <button type="submit" class="text-gray-500 hover:text-zeus-pink font-bold px-1">-</button>
                                </form>

                                <span class="text-xs font-black px-2">{{ $item->quantity }}</span>

                                <form action="{{ route('cart.update', $item->id) }}" method="POST" data-cart-form="update">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="quantity" value="{{ $item->quantity + 1 }}">
                                    <button type="submit" class="text-gray-500 hover:text-zeus-pink font-bold px-1">+</button>
                                </form>
                            </div>

                            <!-- Line Total -->
                            <span class="font-black text-base text-zeus-chocolate w-20 text-right">
                                E£{{ number_format($item->product->price * $item->quantity, 2) }}
                            </span>

                            <!-- Delete Button -->
                            <form action="{{ route('cart.remove', $item->id) }}" method="POST" data-cart-form="remove">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-red-500 p-1">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>

                    </div>
                @endforeach
            </div>


        </div>

        <!-- Right: Order Summary & Coupon -->
        <div class="lg:col-span-4 bg-white rounded-3xl p-6 sm:p-8 border border-amber-100 shadow-sm space-y-6">
            <h3 class="font-display font-black text-xl text-zeus-chocolate border-b border-amber-100 pb-3">
                Order Summary
            </h3>

            <!-- Coupon Code Form -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-500 uppercase">Have a Promo Code?</label>
                @if(!empty($__totals['coupon']))
                    <div class="flex items-center justify-between bg-emerald-50 text-emerald-800 p-3 rounded-2xl border border-emerald-200 text-xs font-bold">
                        <div>
                            <p>??? Code: {{ $__totals['coupon']->code }}</p>
                            <p class="text-[11px] text-emerald-600 font-medium">Applied (-E£{{ number_format($__totals['discount'], 2) }})</p>
                        </div>
                        <form action="{{ route('cart.coupon.remove') }}" method="POST" data-cart-form="coupon-remove">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-500 font-bold hover:underline">Remove</button>
                        </form>
                    </div>
                @else
                    <form action="{{ route('cart.coupon.apply') }}" method="POST" class="flex gap-2" data-cart-form="coupon-apply">
                        @csrf
                        <input type="text" name="code" placeholder="e.g. ZEUS10" required
                               class="flex-1 text-xs uppercase font-bold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink">
                        <button type="submit" class="bg-zeus-orange hover:bg-zeus-orange-hover text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-sm">
                            Apply
                        </button>
                    </form>
                    <p class="text-[10px] text-gray-400">Try <strong class="text-zeus-pink font-bold">ZEUS10</strong> for 10% off!</p>
                @endif
            </div>

            <!-- Cost Breakdown -->
            <div class="space-y-3 text-sm pt-2 border-t border-amber-100">
                <div class="flex justify-between text-gray-600">
                    <span>Subtotal ({{ $__totals['item_count'] ?? 0 }} items)</span>
                    <span class="font-bold text-zeus-chocolate">E£{{ number_format($__totals['subtotal'] ?? 0, 2) }}</span>
                </div>

                @if(($__totals['discount'] ?? 0) > 0)
                    <div class="flex justify-between text-emerald-600 font-bold">
                        <span>Discount</span>
                        <span>-E£{{ number_format($__totals['discount'], 2) }}</span>
                    </div>
                @endif

                <div class="border-t border-amber-200 pt-3 flex justify-between items-baseline font-black">
                    <span class="text-base text-zeus-chocolate">Total</span>
                    <span class="text-2xl text-zeus-pink">E£{{ number_format($__totals['total'] ?? 0, 2) }}</span>
                </div>
            </div>

            <!-- Payment Reminder -->
            <div class="bg-amber-50 p-3 rounded-2xl text-[11px] text-gray-600 font-medium border border-amber-100 space-y-1">
                <p class="font-bold text-zeus-chocolate">?? Cash Payment Only</p>
                <p>Payment is collected in cash when your fresh delivery arrives or when you pick it up.</p>
            </div>

            <!-- Checkout CTA -->
            <a href="{{ route('checkout.index') }}"
               class="block w-full py-4 text-center bg-zeus-pink hover:bg-zeus-pink-hover text-white font-black text-sm uppercase tracking-wider rounded-2xl shadow-lg hover:shadow-xl transition-all transform active:scale-95">
                Proceed to Checkout 
            </a>
        </div>

    </div>
@else
    <div class="bg-white rounded-3xl p-16 text-center space-y-4 border border-amber-100 shadow-sm max-w-lg mx-auto">
        <span class="text-6xl"></span>
        <h2 class="font-display font-black text-2xl text-zeus-chocolate">Your basket is feeling empty</h2>
        <p class="text-xs text-gray-500 font-medium">Nothing brings a smile like our warm artisanal doughnuts. Let's fix that right away!</p>
        <a href="{{ route('home') }}" class="inline-block mt-2 bg-zeus-pink hover:bg-zeus-pink-hover text-white text-xs font-black uppercase px-6 py-3 rounded-full shadow-md">
            Explore Today's Fresh Menu
        </a>
    </div>
@endif
