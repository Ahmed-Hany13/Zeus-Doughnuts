@component('layouts.storefront')
    @slot('title')
        {{ $product->name }} — Zeus Doughnuts
    @endslot

    @php
        $isPhoto = in_array(
            strtolower(pathinfo($product->image ?? '', PATHINFO_EXTENSION)),
            ['jpg', 'jpeg', 'png', 'webp'],
            true,
        );
    @endphp

    <div class="px-4 sm:px-8 lg:px-14 py-10 max-w-7xl mx-auto space-y-12">

        <!-- Breadcrumb Navigation -->
        <nav class="flex items-center gap-2 text-xs font-semibold text-gray-500">
            <a href="{{ route('home') }}" class="hover:text-zeus-pink">Home</a>
            <span>/</span>
            <a href="{{ route('home', ['category' => $product->category]) }}" class="hover:text-zeus-pink">
                {{ \App\Support\ProductCategories::label($product->category) }}
            </a>
            <span>/</span>
            <span class="text-zeus-chocolate font-bold truncate">{{ $product->name }}</span>
        </nav>

        <!-- Product Hero Grid -->
        <div
            class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 bg-white p-6 sm:p-10 rounded-3xl border border-amber-100 shadow-sm">

            <!-- Product Image Column -->
            <div
                class="lg:col-span-6 flex flex-col items-center justify-center {{ $isPhoto ? 'product-photo-stage overflow-hidden p-0' : 'p-8 bg-[#FFFDF9]' }} rounded-3xl border border-amber-100/70 relative">
                @if ($product->is_featured)
                    <span
                        class="absolute top-4 left-4 bg-zeus-yellow text-zeus-chocolate text-xs font-black px-3 py-1 rounded-full uppercase tracking-wide shadow-sm">
                        ★ Signature Item
                    </span>
                @endif
                <img src="{{ asset($product->image ?: 'images/donut.webp') }}" alt="{{ $product->name }}"
                    class="{{ $isPhoto ? 'w-full aspect-square product-photo object-cover' : 'w-full max-w-md aspect-square object-contain drop-shadow-2xl hover:scale-105' }} transition-transform duration-300">
            </div>

            <!-- Product Specs & Ordering Column -->
            <div class="lg:col-span-6 flex flex-col justify-between space-y-6">
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <span
                            class="text-xs font-black uppercase px-3 py-1 rounded-full {{ $product->isBox() ? 'bg-purple-100 text-purple-800' : 'bg-amber-100 text-amber-800' }}">
                            @if ($product->isCustomBox())
                                📦 Build-Your-Own Box ({{ $product->box_size }} items)
                            @elseif ($product->isBox())
                                📦 Curated Doughnut Box
                            @else
                                {{ \App\Support\ProductCategories::label($product->category) }}
                            @endif
                        </span>

                        <!-- Review Count -->
                        <div class="flex items-center gap-1 text-zeus-yellow text-sm font-bold">
                            <span>★</span>
                            <span
                                class="text-zeus-chocolate text-xs">{{ $averageRating !== null ? number_format($averageRating, 1) : '5.0' }}</span>
                            <span class="text-gray-400 text-xs">({{ $reviewCount }} reviews)</span>
                        </div>
                    </div>

                    <h1 class="font-display font-black text-3xl sm:text-4xl text-zeus-chocolate">
                        {{ $product->name }}
                    </h1>

                    <div class="flex items-baseline gap-3">
                        <span class="text-3xl font-black text-zeus-pink">
                            E£{{ number_format($product->price, 2) }}
                        </span>

                    </div>

                    <p class="text-sm text-gray-600 leading-relaxed font-medium">
                        {{ $product->description }}
                    </p>

                    <!-- If Fixed Box, show detailed composition -->
                    @if ($product->isFixedBox() && $product->items->isNotEmpty())
                        <div class="bg-amber-50/70 p-4 rounded-2xl border border-amber-200/70 space-y-3">
                            <div class="flex items-center justify-between text-xs font-black uppercase text-zeus-chocolate">
                                <span>Curated Box Contents (Fixed Recipe)</span>
                                <span class="text-zeus-pink">{{ $product->items->sum('pivot.quantity') }} Total
                                    Doughnuts</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach ($product->items as $comp)
                                    <div
                                        class="flex items-center gap-2.5 bg-white p-2 rounded-xl border border-amber-100 text-xs">
                                        <img src="{{ asset($comp->image ?: 'images/donut.webp') }}"
                                            class="w-8 h-8 object-contain">
                                        <div class="flex-1 truncate">
                                            <p class="font-bold text-zeus-chocolate truncate">{{ $comp->name }}</p>
                                            <p class="text-[10px] text-gray-500">Stock: {{ $comp->stock }}</p>
                                        </div>
                                        <span class="font-black text-zeus-pink px-2">×{{ $comp->pivot->quantity }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <p class="text-[11px] text-gray-500 italic">
                                Note: This box is pre-assembled by our head baker to ensure maximum flavor balance. Contents
                                cannot be customized by customers.
                            </p>
                        </div>
                    @endif

                    <!-- Inventory & Live Preparation Availability -->
                    @php
                        $available = $product->availableQuantity();
                    @endphp
                    <div class="flex items-center gap-2 text-xs font-bold">
                        <span>Availability:</span>
                        @if ($available > 0)
                            <span class="text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                                @if ($product->isCustomBox())
                                    ✓ Available to Customize ({{ $product->box_size }} items)
                                @elseif ($product->isBox())
                                    ✓ {{ $available }} Boxes can be freshly assembled
                                @else
                                    ✓ In Stock ({{ $available }} available)
                                @endif
                            </span>
                        @else
                            <span class="text-red-700 bg-red-50 px-3 py-1 rounded-full border border-red-200">
                                ✗ Currently Sold Out
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Add to Cart / Custom Box Picker / Quantity Stepper -->
                @if ($product->isCustomBox())
                    @php
                        $flavorOptions = ($eligibleFlavors ?? collect())->map(fn ($f) => [
                            'id' => $f->id,
                            'name' => $f->name,
                            'category' => \App\Support\ProductCategories::label($f->category),
                            'image' => asset($f->image ?: 'images/donut.webp'),
                            'stock' => $f->stock,
                        ])->values();
                    @endphp
                    <div class="pt-4 border-t border-amber-100 space-y-4" x-data="{
                        boxSize: {{ (int) ($product->box_size ?? 0) }},
                        allowDuplicates: {{ $product->allow_duplicates ? 'true' : 'false' }},
                        flavors: @js($flavorOptions),
                        selected: {},
                        get totalSelected() {
                            return Object.values(this.selected).reduce((sum, q) => sum + Number(q || 0), 0);
                        },
                        get selectedEntries() {
                            return Object.entries(this.selected)
                                .filter(([, qty]) => Number(qty) > 0)
                                .map(([id, qty]) => ({ id: Number(id), qty: Number(qty) }));
                        },
                        qtyFor(id) {
                            return Number(this.selected[id] || 0);
                        },
                        canIncrement(flavor) {
                            if (this.totalSelected >= this.boxSize) return false;
                            const current = this.qtyFor(flavor.id);
                            if (!this.allowDuplicates && current >= 1) return false;
                            if (flavor.stock !== null && current >= Number(flavor.stock)) return false;
                            return true;
                        },
                        toggleFlavor(flavor) {
                            if (this.allowDuplicates) return;
                            const current = this.qtyFor(flavor.id);
                            if (current > 0) {
                                delete this.selected[flavor.id];
                            } else if (this.totalSelected < this.boxSize) {
                                this.selected[flavor.id] = 1;
                            }
                        },
                        incrementFlavor(flavor) {
                            if (!this.canIncrement(flavor)) return;
                            this.selected[flavor.id] = this.qtyFor(flavor.id) + 1;
                        },
                        decrementFlavor(flavor) {
                            const current = this.qtyFor(flavor.id);
                            if (current <= 1) {
                                delete this.selected[flavor.id];
                            } else {
                                this.selected[flavor.id] = current - 1;
                            }
                        }
                    }">
                        <div class="flex items-center justify-between bg-amber-50/80 px-4 py-3 rounded-2xl border border-amber-200/80">
                            <div>
                                <p class="text-xs font-black uppercase text-zeus-chocolate">Choose Your Flavors</p>
                                <p class="text-[11px] text-gray-500 font-medium">
                                    {{ $product->allow_duplicates ? 'Duplicates allowed' : 'Pick ' . $product->box_size . ' different flavors' }}
                                </p>
                            </div>
                            <span class="text-xs font-black px-3 py-1.5 rounded-full"
                                :class="totalSelected === boxSize ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-white text-zeus-pink border border-amber-200'">
                                <span x-text="`${totalSelected} of ${boxSize} selected`">0 of {{ $product->box_size }} selected</span>
                            </span>
                        </div>

                        @if ($available <= 0 || $flavorOptions->isEmpty())
                            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700">
                                Not enough eligible flavors are currently in stock to build this box.
                            </div>
                            <button type="button" disabled
                                class="w-full py-3.5 px-6 rounded-2xl font-black text-sm uppercase tracking-wider flex items-center justify-center gap-2 shadow-lg bg-gray-200 text-gray-400 cursor-not-allowed">
                                <span>Out of Stock</span>
                            </button>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-80 overflow-y-auto pr-1">
                                <template x-for="flavor in flavors" :key="flavor.id">
                                    <div
                                        @click="!allowDuplicates && toggleFlavor(flavor)"
                                        class="flex items-center gap-3 p-2.5 rounded-2xl border-2 transition-all"
                                        :class="[
                                            qtyFor(flavor.id) > 0 ? 'border-zeus-pink bg-zeus-pink-light/20' : 'border-amber-100 bg-white hover:border-amber-300',
                                            !allowDuplicates ? 'cursor-pointer' : ''
                                        ]"
                                    >
                                        <img :src="flavor.image" :alt="flavor.name" class="w-10 h-10 object-contain rounded-xl bg-amber-50/40 p-1 shrink-0">
                                        <div class="flex-1 min-w-0">
                                            <p class="font-bold text-xs text-zeus-chocolate truncate" x-text="flavor.name"></p>
                                            <p class="text-[10px] text-gray-500" x-text="flavor.stock !== null ? `${flavor.category} • ${flavor.stock} left` : flavor.category"></p>
                                        </div>

                                        <template x-if="!allowDuplicates">
                                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-black shrink-0"
                                                :class="qtyFor(flavor.id) > 0 ? 'bg-zeus-pink text-white' : 'bg-amber-100 text-zeus-chocolate'">
                                                <span x-text="qtyFor(flavor.id) > 0 ? '✓' : '+'"></span>
                                            </span>
                                        </template>

                                        <template x-if="allowDuplicates">
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button type="button" @click.stop="decrementFlavor(flavor)" :disabled="qtyFor(flavor.id) <= 0"
                                                    class="w-7 h-7 rounded-lg bg-amber-100 text-zeus-chocolate font-black text-sm flex items-center justify-center hover:bg-zeus-pink hover:text-white disabled:opacity-40 disabled:cursor-not-allowed">−</button>
                                                <span class="w-5 text-center text-xs font-black text-zeus-chocolate" x-text="qtyFor(flavor.id)">0</span>
                                                <button type="button" @click.stop="incrementFlavor(flavor)" :disabled="!canIncrement(flavor)"
                                                    class="w-7 h-7 rounded-lg bg-zeus-pink text-white font-black text-sm flex items-center justify-center hover:bg-zeus-pink-hover disabled:opacity-40 disabled:cursor-not-allowed">+</button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            @if ($errors->has('selections'))
                                <p class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" role="alert">
                                    {{ $errors->first('selections') }}
                                </p>
                            @endif

                            <form action="{{ route('cart.add') }}" method="POST" data-cart-form="add">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="return_to" value="{{ old('return_to', $boxReturnUrl) }}">
                                <template x-for="entry in selectedEntries" :key="entry.id">
                                    <input type="hidden" :name="`selections[${entry.id}]`" :value="entry.qty">
                                </template>

                                <button type="submit" :disabled="totalSelected !== boxSize || boxSize <= 0"
                                    class="w-full py-3.5 px-6 rounded-2xl font-black text-sm uppercase tracking-wider flex items-center justify-center gap-2 shadow-lg transition-all active:scale-95 bg-zeus-pink hover:bg-zeus-pink-hover text-white disabled:bg-gray-200 disabled:text-gray-400 disabled:shadow-none disabled:cursor-not-allowed">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                    </svg>
                                    <span x-text="totalSelected === boxSize ? 'Add Custom Box to Basket' : `Select ${boxSize - totalSelected} More`">Add to Basket</span>
                                </button>
                            </form>
                        @endif
                    </div>
                @else
                    @php
                        $cartItem = $cart?->items?->firstWhere('product_id', $product->id);
                        $inCartQty = (int) ($cartItem->quantity ?? 0);
                        $cartItemId = $cartItem->id ?? null;
                    @endphp

                    <div class="pt-4 border-t border-amber-100" x-data="productCartControl({
                        productId: {{ $product->id }},
                        itemId: {{ $cartItemId ? (int) $cartItemId : 'null' }},
                        quantity: {{ $inCartQty }},
                        max: {{ (int) $available }},
                        addUrl: '{{ route('cart.add') }}',
                        updateUrlTemplate: '{{ route('cart.update', '__ID__') }}',
                        removeUrlTemplate: '{{ route('cart.remove', '__ID__') }}'
                    })">

                        @if ($available <= 0)
                            <button type="button" disabled
                                class="w-full py-3.5 px-6 rounded-2xl font-black text-sm uppercase tracking-wider flex items-center justify-center gap-2 shadow-lg bg-gray-200 text-gray-400 cursor-not-allowed">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                                <span>Out of Stock</span>
                            </button>
                        @else
                            <form action="{{ route('cart.add') }}" method="POST" data-cart-form="add" x-show="quantity <= 0"
                                style="{{ $inCartQty > 0 ? 'display:none;' : '' }}" @submit.prevent="addToBasket()">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" :disabled="loading || max <= 0"
                                    class="w-full py-3.5 px-6 rounded-2xl font-black text-sm uppercase tracking-wider flex items-center justify-center gap-2 shadow-lg transition-all active:scale-95 bg-zeus-pink hover:bg-zeus-pink-hover text-white disabled:opacity-60 disabled:cursor-not-allowed">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                    </svg>
                                    <span x-text="loading ? 'Adding...' : 'Add to Basket'">Add to Basket</span>
                                </button>
                            </form>

                            <div x-show="quantity > 0" style="{{ $inCartQty > 0 ? '' : 'display:none;' }}"
                                class="w-full py-2.5 px-3 rounded-2xl border-2 border-zeus-pink/30 bg-white flex items-center justify-between gap-3 shadow-sm">
                                <button type="button" @click="decrement()" :disabled="loading || quantity <= 0"
                                    class="w-10 h-10 rounded-xl bg-zeus-pink/10 text-zeus-pink font-black text-xl leading-none flex items-center justify-center hover:bg-zeus-pink hover:text-white transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                    aria-label="Decrease quantity">−</button>
                                <span class="min-w-[2rem] text-center font-black text-lg text-zeus-chocolate"
                                    x-text="quantity">{{ $inCartQty }}</span>
                                <button type="button" @click="increment()" :disabled="loading || quantity >= max"
                                    class="w-10 h-10 rounded-xl bg-zeus-pink text-white font-black text-xl leading-none flex items-center justify-center hover:bg-zeus-pink-hover transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                    aria-label="Increase quantity">+</button>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </div>

        <!-- CUSTOMER REVIEWS SECTION -->
        <div class="bg-white p-6 sm:p-10 rounded-3xl border border-amber-100 shadow-sm space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-amber-100 pb-6">
                <div>
                    <h3 class="font-display font-black text-2xl text-zeus-chocolate">
                        Customer Reviews ({{ $reviewCount }})
                    </h3>
                    <p class="text-xs text-gray-500 font-medium">Real opinions from verified sweet tooth customers</p>
                </div>
            </div>

            <!-- Reviews List -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse($product->reviews as $review)
                    <div class="bg-zeus-cream-surface p-5 rounded-2xl border border-amber-200/50 space-y-2">
                        <div class="flex items-center justify-between">
                            <span
                                class="font-bold text-sm text-zeus-chocolate">{{ $review->user->name ?? 'Doughnut Enthusiast' }}</span>
                            <div class="flex text-zeus-yellow text-xs">
                                @for ($i = 0; $i < $review->rating; $i++)
                                    ★
                                @endfor
                            </div>
                        </div>
                        <p class="text-xs text-gray-600 leading-relaxed font-medium">
                            "{{ $review->comment }}"
                        </p>
                        <p class="text-[10px] text-gray-400 font-semibold">{{ $review->created_at->format('M d, Y') }}</p>
                    </div>
                @empty
                    <div class="col-span-2 py-8 text-center text-gray-400 text-xs font-semibold">
                        No reviews for this flavor yet. Be the first to share your thoughts below!
                    </div>
                @endforelse
            </div>

            <!-- Leave a Review Form -->
            <div class="bg-amber-50/60 p-6 rounded-2xl border border-amber-200/70 space-y-4 max-w-xl">
                <h4 class="font-display font-bold text-base text-zeus-chocolate">Write a Review for {{ $product->name }}
                </h4>

                @if (session('success'))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-700">
                        {{ session('success') }}
                    </div>
                @endif

                @auth
                    @if ($errors->any())
                        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700 space-y-1">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('reviews.store', $product->slug) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Your Rating</label>
                            <select name="rating"
                                class="text-xs font-bold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink">
                                <option value="5" @selected(old('rating', 5) == 5)>★★★★★ — Absolutely Divine (5/5)</option>
                                <option value="4" @selected(old('rating') == 4)>★★★★☆ — Really Delicious (4/5)</option>
                                <option value="3" @selected(old('rating') == 3)>★★★☆☆ — Good (3/5)</option>
                                <option value="2" @selected(old('rating') == 2)>★★☆☆☆ — Fair (2/5)</option>
                                <option value="1" @selected(old('rating') == 1)>★☆☆☆☆ — Not for me (1/5)</option>
                            </select>
                            @error('rating')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Your Comments</label>
                            <textarea name="comment" rows="3" placeholder="Tell us what you loved about this doughnut..."
                                class="w-full text-xs rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-3">{{ old('comment') }}</textarea>
                            @error('comment')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                            class="bg-zeus-orange hover:bg-zeus-orange-hover text-white text-xs font-black py-2.5 px-6 rounded-xl shadow-sm transition-all active:scale-95">
                            Submit Review
                        </button>
                    </form>
                @else
                    <p class="text-sm font-medium text-gray-700">
                        <a href="{{ route('login') }}" class="text-zeus-pink font-bold hover:underline">Log in to write a review</a>.
                    </p>
                @endauth
            </div>
        </div>

        <!-- Related Flavors -->
        @if ($relatedProducts->isNotEmpty())
            <div class="space-y-6">
                <h3 class="font-display font-black text-2xl text-zeus-chocolate uppercase">You Might Also Love</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach ($relatedProducts as $rel)
                        <div
                            class="bg-white rounded-3xl p-4 border border-amber-100 shadow-sm hover:shadow-md transition-all text-center flex flex-col justify-between">
                            <a href="{{ route('products.show', $rel->slug) }}">
                                <img src="{{ asset($rel->image ?: 'images/donut.webp') }}" alt="{{ $rel->name }}"
                                    class="w-24 h-24 mx-auto object-contain mb-3 drop-shadow-md">
                                <h4
                                    class="font-display font-bold text-xs text-zeus-chocolate hover:text-zeus-pink truncate">
                                    {{ $rel->name }}</h4>
                            </a>
                            <span
                                class="text-xs font-black text-zeus-pink mt-1">E£{{ number_format($rel->price, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>
@endcomponent
