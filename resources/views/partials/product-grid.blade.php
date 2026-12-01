            <!-- Products Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 md:gap-6">
                @forelse($products as $product)
                    @php
                        $isPhoto = in_array(
                            strtolower(pathinfo($product->image ?? '', PATHINFO_EXTENSION)),
                            ['jpg', 'jpeg', 'png', 'webp'],
                            true,
                        );
                        $availableQty = $product->availableQuantity();
                        $cartItem = isset($cart) ? $cart->items->firstWhere('product_id', $product->id) : null;
                        $initialQty = (int) ($cartItem?->quantity ?? 0);
                        $cartItemId = $cartItem?->id;
                        $updateUrl = $cartItemId
                            ? route('cart.update', $cartItemId)
                            : route('cart.update', '__ID__');
                    @endphp
                    <div
                        class="bg-white rounded-2xl md:rounded-3xl p-3 md:p-5 border border-amber-100/80 shadow-xs md:shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between group relative">

                        <!-- Doughnut Image & Overlaid Badges on Mobile -->
                        <div class="relative mb-2 md:mb-3">
                            <!-- Badges: overlaid on image corners on mobile, flex row above image on md+ -->
                            <div class="absolute top-1.5 inset-x-1.5 md:static md:inset-auto flex items-center justify-between gap-1 z-10 pointer-events-none md:pointer-events-auto md:mb-3">
                                <span
                                    class="text-[9px] md:text-[10px] font-black uppercase px-1.5 md:px-2.5 py-0.5 rounded-full shadow-xs md:shadow-none {{ $product->isBox() ? 'bg-purple-100/95 text-purple-800' : 'bg-amber-100/95 text-amber-800' }}">
                                    {{ $product->isCustomBox() ? 'CUSTOM BOX' : ($product->isBox() ? 'PRESET BOX' : strtoupper(\App\Support\ProductCategories::label($product->category))) }}
                                </span>

                                @if ($product->is_featured)
                                    <span
                                        class="text-[9px] md:text-[10px] font-black uppercase px-1.5 md:px-2 py-0.5 rounded-full bg-zeus-yellow/95 md:bg-zeus-yellow text-zeus-chocolate shadow-xs md:shadow-none">
                                        FEATURED
                                    </span>
                                @endif
                            </div>

                            <!-- Doughnut Image -->
                            <a href="{{ route('products.show', $product->slug) }}"
                                class="relative block w-full aspect-square overflow-hidden rounded-xl md:rounded-2xl {{ $isPhoto ? 'product-photo-stage' : 'p-2 md:p-3 bg-[#FFFDF9] group-hover:bg-amber-50/50' }} transition-colors">
                                <img src="{{ asset($product->image ?: 'images/donut.webp') }}" alt="{{ $product->name }}"
                                    class="w-full h-full object-cover {{ $isPhoto ? 'product-photo' : 'drop-shadow-md group-hover:scale-110' }} transition-transform duration-300 {{ $availableQty <= 0 ? 'opacity-40 grayscale-[50%]' : '' }}">
                            </a>
                        </div>

                        <!-- Product Details -->
                        <div class="space-y-1.5 md:space-y-2 flex-1 flex flex-col justify-between">
                            <div>
                                <a href="{{ route('products.show', $product->slug) }}"
                                    class="font-display font-bold text-xs sm:text-sm md:text-base text-zeus-chocolate hover:text-zeus-pink transition-colors line-clamp-1">
                                    {{ $product->name }}
                                </a>
                                <p class="hidden md:block text-xs text-gray-500 line-clamp-2 mt-1 font-medium">
                                    {{ $product->description }}
                                </p>
                            </div>

                            <!-- If Box, show preview of fixed contents (desktop only) -->
                            @if ($product->isBox() && $product->items->isNotEmpty())
                                <div
                                    class="hidden md:block bg-amber-50/70 p-2.5 rounded-xl text-[11px] text-gray-600 border border-amber-100/70 my-2">
                                    <p class="font-bold text-zeus-chocolate mb-1">Fixed Box Contents:</p>
                                    <ul class="space-y-0.5">
                                        @foreach ($product->items->take(3) as $boxItem)
                                            <li class="flex items-center justify-between text-[10px]">
                                                <span>{{ $boxItem->name }}</span>
                                                <span
                                                    class="font-black text-zeus-pink">{{ $boxItem->pivot->quantity }}</span>
                                            </li>
                                        @endforeach
                                        @if ($product->items->count() > 3)
                                            <li class="text-[9px] text-gray-400 font-semibold">
                                                +{{ $product->items->count() - 3 }} more flavors</li>
                                        @endif
                                    </ul>
                                </div>
                            @endif

                            <!-- Stock & Availability Indicator and Price -->
                            <div class="pt-1 md:pt-2 flex items-center justify-between text-[11px] md:text-xs">
                                <div>
                                    @if ($availableQty > 0)
                                        <span class="inline-flex items-center gap-1 md:gap-1.5 text-emerald-600 font-bold text-[10px] md:text-xs">
                                            <span class="w-1.5 h-1.5 md:w-2 md:h-2 rounded-full bg-emerald-500"></span>
                                            <span class="hidden sm:inline">{{ $product->isBox() ? "{$availableQty} Boxes Fresh" : "In Stock ({$availableQty})" }}</span>
                                            <span class="sm:hidden">{{ $product->isBox() ? "{$availableQty} Left" : "In Stock" }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 md:gap-1.5 text-red-500 font-bold text-[10px] md:text-xs">
                                            <span class="w-1.5 h-1.5 md:w-2 md:h-2 rounded-full bg-red-500"></span>
                                            Sold Out
                                        </span>
                                    @endif
                                </div>
                                <span class="font-black text-xs sm:text-sm md:text-lg text-zeus-pink">
                                    E£{{ number_format($product->price, 2) }}
                                </span>
                            </div>

                            @if ($availableQty <= 0)
                                <div class="pt-1.5 md:pt-2">
                                    <button type="button" disabled
                                        class="w-full font-bold text-[11px] md:text-xs py-2 md:py-2.5 rounded-xl md:rounded-2xl flex items-center justify-center gap-1 md:gap-2 transition-all shadow-xs bg-gray-200 text-gray-400 cursor-not-allowed">
                                        <span>Sold Out</span>
                                    </button>
                                </div>
                            @elseif ($product->isCustomBox())
                                <div class="pt-1.5 md:pt-2">
                                    <a href="{{ route('products.show', $product->slug) }}"
                                        class="w-full font-bold text-[11px] md:text-xs py-2 md:py-2.5 rounded-xl md:rounded-2xl flex items-center justify-center gap-1 md:gap-2 transition-all shadow-xs active:scale-95 bg-zeus-pink hover:bg-zeus-orange-hover text-white">
                                        <span>Customize Box ({{ $product->box_size }})</span>
                                    </a>
                                </div>
                            @else
                                <div class="pt-1.5 md:pt-2" x-data="productCartControl({
                                    productId: {{ $product->id }},
                                    itemId: {{ $cartItemId ? (int) $cartItemId : 'null' }},
                                    quantity: {{ $initialQty }},
                                    max: {{ (int) $availableQty }},
                                    addUrl: '{{ route('cart.add') }}',
                                    updateUrlTemplate: '{{ route('cart.update', '__ID__') }}',
                                    removeUrlTemplate: '{{ route('cart.remove', '__ID__') }}'
                                })">
                                    <form action="{{ route('cart.add') }}" method="POST" class="w-full"
                                        data-cart-form="add" x-show="quantity <= 0"
                                        @if ($initialQty > 0) style="display:none" @endif>
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" :disabled="loading"
                                            class="w-full font-bold text-[11px] md:text-xs py-2 md:py-2.5 rounded-xl md:rounded-2xl flex items-center justify-center gap-1 md:gap-2 transition-all shadow-xs active:scale-95 bg-zeus-pink hover:bg-zeus-orange-hover text-white disabled:opacity-60 disabled:cursor-not-allowed">
                                            <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 4v16m8-8H4" />
                                            </svg>
                                            <span>Add</span>
                                        </button>
                                    </form>

                                    <div class="w-full" x-show="quantity > 0" @if ($initialQty <= 0) style="display:none" @endif>
                                        <div
                                            class="w-full h-[36px] md:h-[42px] bg-zeus-pink text-white rounded-xl md:rounded-2xl flex items-center justify-between px-1.5 md:px-2 shadow-xs">
                                            <form method="POST" :action="updateUrlTemplate.replace('__ID__', itemId)"
                                                action="{{ $updateUrl }}" data-cart-form="update" data-cart-silent-success="1"
                                                class="shrink-0">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="quantity" :value="Math.max(0, quantity - 1)"
                                                    value="{{ max(0, $initialQty - 1) }}">
                                                <button type="submit" :disabled="loading || !itemId"
                                                    class="w-7 h-7 md:w-8 md:h-8 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center font-black text-base md:text-lg leading-none disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                                    aria-label="Decrease quantity">−</button>
                                            </form>

                                            <span class="min-w-[1.5rem] md:min-w-[2rem] text-center text-xs font-black tabular-nums"
                                                x-text="quantity">{{ $initialQty }}</span>

                                            <form method="POST" :action="updateUrlTemplate.replace('__ID__', itemId)"
                                                action="{{ $updateUrl }}" data-cart-form="update" data-cart-silent-success="1"
                                                class="shrink-0">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="quantity" :value="quantity + 1"
                                                    value="{{ $initialQty + 1 }}">
                                                <button type="submit" :disabled="loading || !itemId || quantity >= max"
                                                    class="w-7 h-7 md:w-8 md:h-8 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center font-black text-base md:text-lg leading-none disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                                    aria-label="Increase quantity">+</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                    </div>
                @empty
        <div class="col-span-full py-16 text-center space-y-3 bg-white rounded-3xl p-8 border border-amber-100">
            <span class="text-4xl">🍩</span>
            <h3 class="font-display font-bold text-lg text-zeus-chocolate">No donuts found</h3>
            <p class="text-xs text-gray-500">Try selecting another category or clear your search query.</p>
            <a href="{{ route('menu') }}" data-filter-category=""
                class="inline-block px-5 py-2  text-white rounded-full text-xs font-bold shadow-md">View All
                Menu</a>
        </div>
        @endforelse
        </div>
