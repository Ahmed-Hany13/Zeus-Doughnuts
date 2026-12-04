@component('layouts.storefront')
    @slot('title')
        Zeus Doughnuts — Divine Taste from Mount Olympus | Fresh Artisanal Doughnuts
    @endslot

    <!-- HERO SECTION (MATCHING REFERENCE SCREENSHOT) -->
    <section class="pt-8 md:pt-14 pb-12 overflow-hidden relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-8 lg:px-14">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">

                <!-- Left Hero Column -->
                <div class="lg:col-span-5 space-y-6">
                    <!-- Brand Pill -->
                    <div
                        class="inline-flex items-center gap-2 bg-zeus-pink-light border border-zeus-pink/30 px-3.5 py-1.5 rounded-full text-xs font-black text-zeus-pink tracking-wide">
                        <span>MADE WITH LOVE</span>
                    </div>

                    <!-- Big Headline (Inspired by reference screenshot) -->
                    <div class="space-y-1">
                        <h1
                            class="text-4xl sm:text-5xl md:text-6xl font-black font-display tracking-tight text-zeus-orange uppercase leading-none">
                            SO GOOD EVEN
                        </h1>
                        <h1
                            class="text-4xl sm:text-5xl md:text-6xl font-black font-display tracking-tight text-zeus-pink uppercase leading-none">
                            ZEUS COULD CRAVE ONE
                        </h1>
                    </div>

                    <!-- Playful Description -->
                    <p class="text-sm sm:text-base text-gray-600 max-w-lg leading-relaxed font-medium">
                        Who loves doughnuts? Or perhaps it would be easier to ask, <em
                            class="font-bold text-zeus-chocolate">Who doesn't love doughnuts?</em> So, what are you waiting
                        for, order our freshly glazed, divine doughnuts now!
                    </p>

                    <!-- Search Input Pill (Matching screenshot) -->
                    <div class="max-w-md pt-1">
                        <form action="{{ route('menu') }}" method="GET" data-storefront-search-form
                            class="relative flex items-center shadow-md rounded-full bg-white border border-amber-200/80 p-1.5 focus-within:ring-2 focus-within:ring-zeus-pink/50">
                            <input type="text" name="search" value="{{ request('search') }}"
                                data-storefront-search-input
                                placeholder="Find your favorite flavor..."
                                class="w-full pl-5 pr-12 py-2 text-sm bg-transparent border-0 focus:ring-0 focus:outline-none placeholder:text-gray-400 font-medium">
                            <button type="submit"
                                class="w-10 h-10 rounded-full bg-zeus-pink hover:bg-zeus-pink-hover text-white flex items-center justify-center shrink-0 shadow-sm transition-all transform active:scale-95">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                        </form>
                    </div>

                </div>

                <!-- Right Hero Column: Showcase Carousel Cards -->
                <div class="lg:col-span-7 relative">
                    <div class="flex md:grid md:grid-cols-3 overflow-x-auto md:overflow-visible snap-x snap-mandatory [scrollbar-width:none] [&::-webkit-scrollbar]:hidden gap-4 lg:gap-5 items-stretch md:items-center max-w-none mx-auto pb-4 md:pb-0 -mx-4 px-4 sm:mx-0 sm:px-0">

                        <!-- Card 1: Special Left -->
                        @php $leftSlot = $heroSlots['special_left'] ?? null; $leftProduct = $leftSlot?->product; @endphp
                        @if ($leftProduct)
                        <div
                            class="order-2 md:order-1 w-[78%] shrink-0 snap-center md:w-full md:shrink md:snap-align-none bg-white rounded-3xl p-5 border border-amber-100/80 shadow-md hover:shadow-lg transition-all text-center flex flex-col items-center justify-between relative h-auto md:h-full">
                            <div class="w-full flex justify-end h-5 mb-2">
                                @if (!empty($leftSlot->badge_text))
                                    <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded-full shadow-2xs">
                                        {{ $leftSlot->badge_text }}
                                    </span>
                                @endif
                            </div>
                            <a href="{{ route('products.show', $leftProduct->slug) }}" class="group block my-1">
                                <div class="w-32 h-32 rounded-full overflow-hidden border-4 border-white shadow-md mx-auto aspect-square flex-shrink-0 bg-white">
                                    <img src="{{ asset($leftProduct->image ?: 'images/donut.webp') }}" alt="{{ $leftProduct->name }}"
                                        class="w-full h-full object-cover rounded-full group-hover:scale-105 transition-transform duration-300">
                                </div>
                            </a>

                            <div class="mt-2 mb-1 flex-1 flex flex-col justify-center">
                                <a href="{{ route('products.show', $leftProduct->slug) }}" class="hover:underline">
                                    <h4 class="font-display font-bold text-xs uppercase tracking-wider text-zeus-orange line-clamp-2">
                                        {{ $leftProduct->name }}
                                    </h4>
                                </a>
                                <span class="text-xs font-black text-zeus-chocolate mt-1">E£{{ number_format($leftProduct->price, 2) }}</span>
                            </div>
                        </div>
                        @endif

                        <!-- Card 2: Center Best Seller (ACTIVE HERO HIGHLIGHT CARD IN CRIMSON GRADIENT) -->
                        @php $centerSlot = $heroSlots['best_seller'] ?? null; $centerProduct = $centerSlot?->product; @endphp
                        @if ($centerProduct)
                        <div
                            class="order-1 md:order-2 w-[80%] shrink-0 snap-center md:w-full md:shrink md:snap-align-none bg-gradient-to-b from-zeus-pink to-zeus-pink-dark text-white rounded-3xl p-5 md:p-6 shadow-xl sm:shadow-2xl relative overflow-hidden border-4 border-white/60 transform md:-translate-y-3 z-10 flex flex-col items-center text-center">
                            <!-- Blurred decorative circles behind photo -->
                            <div class="absolute -top-8 -right-8 w-36 h-36 bg-zeus-pink-soft/20 rounded-full blur-2xl pointer-events-none"></div>
                            <div class="absolute top-1/4 -left-10 w-32 h-32 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
                            <div class="absolute -bottom-6 right-1/4 w-28 h-28 bg-zeus-pink-light/15 rounded-full blur-xl pointer-events-none"></div>

                            <!-- Top badge pill -->
                            <div class="h-6 mb-2 flex items-center justify-center relative z-10">
                                @if (!empty($centerSlot->badge_text))
                                    <span
                                        class="bg-white/20 backdrop-blur-md text-white text-[10px] uppercase font-black px-3 py-1 rounded-full tracking-wider shadow-xs border border-white/30 inline-block">
                                        {{ $centerSlot->badge_text }}
                                    </span>
                                @endif
                            </div>

                            <!-- Circular Doughnut Image with white ring and shadow -->
                            <a href="{{ route('products.show', $centerProduct->slug) }}" class="relative my-2 block group z-10">
                                <div class="w-32 h-32 sm:w-36 sm:h-36 md:w-44 md:h-44 lg:w-48 lg:h-48 rounded-full overflow-hidden border-4 sm:border-[5px] border-white shadow-lg mx-auto aspect-square flex-shrink-0 bg-white">
                                    <img src="{{ asset($centerProduct->image ?: 'images/donut.webp') }}" alt="{{ $centerProduct->name }}"
                                        class="w-full h-full object-cover rounded-full group-hover:scale-105 transition-transform duration-300">
                                </div>
                            </a>

                            <!-- Title and Price -->
                            <div class="relative z-10 mt-2 mb-3">
                                <a href="{{ route('products.show', $centerProduct->slug) }}" class="hover:underline">
                                    <h3 class="font-display font-black text-lg md:text-xl uppercase tracking-wider text-white line-clamp-2">
                                        {{ $centerProduct->name }}
                                    </h3>
                                </a>
                                <span class="text-xs sm:text-sm font-semibold text-white/90 mt-1 block">
                                    E£{{ number_format($centerProduct->price, 2) }}
                                </span>
                            </div>

                            <!-- Add to Basket CTA -->
                            <form action="{{ route('cart.add') }}" method="POST" class="w-full mt-auto relative z-10" data-cart-form="add">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $centerProduct->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit"
                                    class="w-full bg-white hover:bg-amber-50 text-zeus-pink font-black text-xs py-3 rounded-full shadow-sm hover:shadow transition-all transform active:scale-95 uppercase tracking-wider">
                                    Add to basket
                                </button>
                            </form>
                        </div>
                        @endif

                        <!-- Card 3: Special Right -->
                        @php $rightSlot = $heroSlots['special_right'] ?? null; $rightProduct = $rightSlot?->product; @endphp
                        @if ($rightProduct)
                        <div
                            class="order-3 md:order-3 w-[78%] shrink-0 snap-center md:w-full md:shrink md:snap-align-none bg-white rounded-3xl p-5 border border-amber-100/80 shadow-md hover:shadow-lg transition-all text-center flex flex-col items-center justify-between relative h-auto md:h-full">
                            <div class="w-full flex justify-end h-5 mb-2">
                                @if (!empty($rightSlot->badge_text))
                                    <span
                                        class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded-full shadow-2xs">
                                        {{ $rightSlot->badge_text }}
                                    </span>
                                @endif
                            </div>
                            <a href="{{ route('products.show', $rightProduct->slug) }}" class="group block my-1">
                                <div class="w-32 h-32 rounded-full overflow-hidden border-4 border-white shadow-md mx-auto aspect-square flex-shrink-0 bg-white">
                                    <img src="{{ asset($rightProduct->image ?: 'images/donut.webp') }}" alt="{{ $rightProduct->name }}"
                                        class="w-full h-full object-cover rounded-full group-hover:scale-105 transition-transform duration-300">
                                </div>
                            </a>

                            <div class="mt-2 mb-1 flex-1 flex flex-col justify-center">
                                <a href="{{ route('products.show', $rightProduct->slug) }}" class="hover:underline">
                                    <h4 class="font-display font-bold text-xs uppercase tracking-wider text-zeus-orange line-clamp-2">
                                        {{ $rightProduct->name }}
                                    </h4>
                                </a>
                                <span class="text-xs font-black text-zeus-chocolate mt-1">E£{{ number_format($rightProduct->price, 2) }}</span>
                            </div>
                        </div>
                        @endif

                    </div>
                </div>

            </div>
        </div>
    </section>




    <!-- CATEGORY FILTER TABS & MAIN CATALOG -->
    <section id="menu" class="px-4 sm:px-8 lg:px-14 py-12">
        <div class="max-w-7xl mx-auto space-y-8" x-data="storefrontFilter('menu', @js([
            'menuUrl' => route('menu'),
            'homeUrl' => route('home'),
            'category' => $currentCategory ?? '',
            'search' => $search ?? '',
            'count' => $products->count(),
        ]))" x-init="init()">

            <!-- Section Header & Filter Pills -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 md:gap-6 border-b border-amber-200/70 pb-4 md:pb-6">
                <div>
                    <span class="text-xs font-black uppercase tracking-wider text-zeus-pink">EXPLORE FLAVORS</span>
                    <h2 class="text-2xl sm:text-3xl md:text-4xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
                        Our Bakery Menu
                    </h2>
                </div>

                <!-- Category Tabs (Sticky on mobile below header) -->
                <div class="sticky top-14 md:static z-30 bg-zeus-cream-surface/95 backdrop-blur-sm md:bg-transparent shadow-xs md:shadow-none py-2 md:py-0 -mx-4 px-4 sm:mx-0 sm:px-0">
                    <div class="flex items-center gap-2 overflow-x-auto snap-x snap-mandatory [scrollbar-width:none] [&::-webkit-scrollbar]:hidden pb-1" data-menu-category-tabs>
                        <a href="{{ route('home') }}#menu"
                            data-filter-category=""
                            data-filter-source="menu"
                            @click.prevent="selectCategory('', { scroll: false })"
                            :class="categoryClass('')"
                            class="snap-start shrink-0 px-4 py-2 rounded-full text-xs font-black tracking-wide whitespace-nowrap transition-all {{ empty($currentCategory) ? 'bg-zeus-pink text-white shadow-md' : 'bg-white hover:bg-amber-100/80 text-zeus-chocolate border border-amber-200' }}">
                            ALL FLAVORS (<span data-menu-all-count x-text="count">{{ $products->count() }}</span>)
                        </a>

                        @foreach ($categories as $cat)
                            <a href="{{ route('home', ['category' => $cat]) }}#menu"
                                data-filter-category="{{ $cat }}"
                                data-filter-source="menu"
                                @click.prevent="selectCategory(@js($cat), { scroll: false })"
                                :class="categoryClass(@js($cat))"
                                class="snap-start shrink-0 px-4 py-2 rounded-full text-xs font-black tracking-wide whitespace-nowrap transition-all {{ $currentCategory === $cat ? 'bg-zeus-pink text-white shadow-md' : 'bg-white hover:bg-amber-100/80 text-zeus-chocolate border border-amber-200' }}">
                                {{ strtoupper(\App\Support\ProductCategories::label($cat)) }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Active Search Query Indicator -->
            <div data-search-indicator
                class="bg-amber-100/60 p-3 rounded-2xl flex items-center justify-between text-xs font-bold text-zeus-chocolate {{ filled($search) ? '' : 'hidden' }}"
                :class="{ 'hidden': !search }">
                <span>Showing search results for: <span class="text-zeus-pink font-black" data-search-indicator-text x-text='search ? "\"" + search + "\"" : ""'>"{{ $search }}"</span></span>
                <a href="{{ route('home') }}#menu" data-clear-search @click.prevent="clearSearch()"
                    class="text-zeus-orange underline hover:text-zeus-pink">Clear Search</a>
            </div>

            <!-- Products Grid -->
            <div id="product-grid-container" data-product-grid-container class="relative transition-opacity duration-200" :class="loading ? 'opacity-50 pointer-events-none' : ''">
                @include('partials.product-grid')
            </div>

        </div>

        </div>
    </section>

    @include('partials.custom-boxes-section', ['customBoxes' => $customBoxes])

    <!-- PRE-SET BOXES SHOWCASE SECTION -->
    {{-- <section id="special-boxes"
        class="px-4 sm:px-8 lg:px-14 py-14 bg-gradient-to-b from-amber-50/70 to-zeus-cream-surface border-t border-amber-200/50">
        <div class="max-w-7xl mx-auto space-y-8">
            <div class="text-center max-w-2xl mx-auto space-y-2">
                <span class="text-xs font-black uppercase tracking-wider text-zeus-orange">CURATED PRESETS FOR PARTIES &
                    GIFTS</span>
                <h2 class="text-3xl sm:text-4xl font-display font-black text-zeus-chocolate uppercase">
                    Chef-Curated Doughnut Boxes
                </h2>
                <p class="text-xs sm:text-sm text-gray-600 font-medium">
                    Hand-selected combinations crafted for pure harmony. Box availability is updated in real time based on
                    our freshly baked single doughnuts.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
                @foreach ($boxes as $box)
                    @php
                        $boxAvailable = $box->availableQuantity();
                    @endphp
                    <div
                        class="bg-white rounded-2xl md:rounded-3xl p-4 md:p-6 border-2 border-amber-200/80 shadow-sm md:shadow-md hover:shadow-xl transition-all flex flex-col justify-between">

                        <div>
                            <div class="flex items-center justify-between mb-3 md:mb-4">
                                <span
                                    class="bg-zeus-pink-light text-zeus-pink text-[11px] md:text-xs font-black px-2.5 md:px-3 py-1 rounded-full uppercase">
                                    {{ $box->items->sum('pivot.quantity') }} DOUGHNUT PACK
                                </span>
                                <span
                                    class="text-lg md:text-xl font-black text-zeus-chocolate">E£{{ number_format($box->price, 2) }}</span>
                            </div>

                            <a href="{{ route('products.show', $box->slug) }}"
                                class="block w-full h-[140px] md:h-auto md:aspect-[4/3] p-2 md:p-4 bg-amber-50/40 rounded-xl md:rounded-2xl mb-3 md:mb-4 hover:bg-amber-100/40 transition-colors">
                                <img src="{{ asset($box->image ?: 'images/products/box-signature-6.svg') }}"
                                    alt="{{ $box->name }}" class="w-full h-full object-contain drop-shadow-md">
                            </a>

                            <h3 class="font-display font-bold text-base md:text-lg text-zeus-chocolate mb-1">
                                <a href="{{ route('products.show', $box->slug) }}"
                                    class="hover:text-zeus-pink transition-colors">
                                    {{ $box->name }}
                                </a>
                            </h3>
                            <p class="text-xs text-gray-500 mb-3 md:mb-4 font-medium line-clamp-2 md:line-clamp-none">{{ $box->description }}</p>

                            <!-- Component Doughnuts -->
                            <div class="bg-amber-50/70 p-2.5 md:p-3 rounded-xl md:rounded-2xl space-y-1.5 md:space-y-2 text-[10px] md:text-xs border border-amber-100 mb-3 md:mb-4">
                                <p class="font-black text-zeus-chocolate text-[10px] md:text-[11px] uppercase tracking-wide">Included in
                                    this Box:</p>
                                <div class="space-y-1 md:space-y-1.5">
                                    @foreach ($box->items as $comp)
                                        <div class="flex items-center justify-between text-gray-700">
                                            <span class="flex items-center gap-1.5">
                                                <span class="w-1.5 h-1.5 rounded-full bg-zeus-orange"></span>
                                                {{ $comp->name }}
                                            </span>
                                            <span class="font-black text-zeus-pink">{{ $comp->pivot->quantity }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Availability & Add Box Form -->
                        @php
                            $boxCartItem = isset($cart) ? $cart->items->firstWhere('product_id', $box->id) : null;
                            $boxInitialQty = (int) ($boxCartItem?->quantity ?? 0);
                            $boxCartItemId = $boxCartItem?->id;
                            $boxUpdateUrl = $boxCartItemId
                                ? route('cart.update', $boxCartItemId)
                                : route('cart.update', '__ID__');
                        @endphp
                        <div class="pt-2 border-t border-amber-100 space-y-2 md:space-y-3">
                            <div class="flex items-center justify-between text-[11px] md:text-xs font-bold">
                                <span>Fresh Preparation:</span>
                                @if ($boxAvailable > 0)
                                    <span class="text-emerald-600 font-extrabold"> {{ $boxAvailable }} Boxes Can Be
                                        Made</span>
                                @else
                                    <span class="text-red-500 font-extrabold">Out of Component Stock</span>
                                @endif
                            </div>

                            @if ($boxAvailable <= 0)
                                <button type="button" disabled
                                    class="w-full py-2.5 md:py-3 font-black text-xs uppercase tracking-wider rounded-xl md:rounded-2xl flex items-center justify-center gap-2 transition-all shadow-sm bg-gray-200 text-gray-400 cursor-not-allowed">
                                    <span>Temporarily Unavailable</span>
                                </button>
                            @else
                                <div x-data="productCartControl({
                                    productId: {{ $box->id }},
                                    itemId: {{ $boxCartItemId ? (int) $boxCartItemId : 'null' }},
                                    quantity: {{ $boxInitialQty }},
                                    max: {{ (int) $boxAvailable }},
                                    addUrl: '{{ route('cart.add') }}',
                                    updateUrlTemplate: '{{ route('cart.update', '__ID__') }}',
                                    removeUrlTemplate: '{{ route('cart.remove', '__ID__') }}'
                                })">
                                    <form action="{{ route('cart.add') }}" method="POST" data-cart-form="add"
                                        class="w-full" x-show="quantity <= 0"
                                        @if ($boxInitialQty > 0) style="display:none" @endif>
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $box->id }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" :disabled="loading"
                                            class="w-full py-2.5 md:py-3 font-black text-xs uppercase tracking-wider rounded-xl md:rounded-2xl flex items-center justify-center gap-2 transition-all shadow-md active:scale-95 bg-zeus-pink hover:bg-zeus-pink-hover text-white disabled:opacity-60 disabled:cursor-not-allowed">
                                            <span>Add Box to Basket</span>
                                        </button>
                                    </form>

                                    <div class="w-full" x-show="quantity > 0" @if ($boxInitialQty <= 0)
                                        style="display:none"
                            @endif>
                            <div
                                class="w-full h-[42px] md:h-[48px] bg-zeus-pink text-white rounded-xl md:rounded-2xl flex items-center justify-between px-3 shadow-md">
                                <form method="POST" :action="updateUrlTemplate.replace('__ID__', itemId)"
                                    action="{{ $boxUpdateUrl }}" data-cart-form="update" data-cart-silent-success="1"
                                    class="shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="quantity" :value="Math.max(0, quantity - 1)"
                                        value="{{ max(0, $boxInitialQty - 1) }}">
                                    <button type="submit" :disabled="loading || !itemId"
                                        class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center font-black text-lg leading-none disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                        aria-label="Decrease quantity">−</button>
                                </form>

                                <span class="min-w-[2rem] text-center text-xs font-black tabular-nums"
                                    x-text="quantity">{{ $boxInitialQty }}</span>

                                <form method="POST" :action="updateUrlTemplate.replace('__ID__', itemId)"
                                    action="{{ $boxUpdateUrl }}" data-cart-form="update" data-cart-silent-success="1"
                                    class="shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="quantity" :value="quantity + 1"
                                        value="{{ $boxInitialQty + 1 }}">
                                    <button type="submit" :disabled="loading || !itemId || quantity >= max"
                                        class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center font-black text-lg leading-none disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                        aria-label="Increase quantity">+</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

        </div>
        @endforeach
        </div>
        </div>
    </section> --}}

    <!-- CUSTOMER REVIEWS & TESTIMONIALS -->
    <section id="reviews" class="px-4 sm:px-8 lg:px-14 py-16 bg-zeus-cream/60 border-t border-amber-200/60">
        <div class="max-w-7xl mx-auto space-y-10">
            <div class="text-center max-w-xl mx-auto space-y-2">
                <span class="text-xs font-black uppercase tracking-wider text-zeus-pink">COMMUNITY LOVE</span>
                <h2 class="text-3xl sm:text-4xl font-display font-black text-zeus-chocolate uppercase">
                    LEGENDARY FLAVORS, REAL LOVE
                </h2>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Real reviews from our doughnut fans and daily
                    regulars.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @forelse($testimonials as $review)
                    <div class="bg-zeus-cream-light p-6 rounded-3xl border border-amber-200/60 shadow-sm space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="flex text-zeus-yellow text-sm">
                                @for ($i = 0; $i < $review->rating; $i++)
                                    ★
                                @endfor
                            </div>
                            <span
                                class="text-[10px] font-bold text-gray-400">{{ $review->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs sm:text-sm text-gray-700 italic leading-relaxed font-medium">
                            "{{ $review->comment }}"
                        </p>
                        <div class="pt-2 border-t border-amber-200/40 flex items-center justify-between text-xs">
                            <span
                                class="font-bold text-zeus-chocolate">{{ $review->user->name ?? 'Verified Doughnut Lover' }}</span>
                            <span
                                class="text-zeus-pink font-semibold">{{ $review->product->name ?? 'Zeus Specialty' }}</span>
                        </div>
                    </div>
                @empty
                    <div class="col-span-3 text-center py-8 text-gray-500 text-sm">
                        No reviews yet. Be the first to try and review our delicious creations!
                    </div>
                @endforelse
            </div>
        </div>
    </section>

@endcomponent


