@component('layouts.storefront')
    @slot('title')
        Checkout — Zeus Doughnuts
    @endslot

    <div class="px-4 sm:px-8 lg:px-14 py-10 max-w-7xl mx-auto space-y-8">

        <div class="border-b border-amber-200 pb-4">
            <span class="text-xs font-black uppercase text-zeus-pink">SAFE & FAST ORDERING</span>
            <h1 class="text-3xl sm:text-4xl font-display font-black text-zeus-chocolate">
                Complete Your Doughnut Order
            </h1>
        </div>

        @auth
            @unless (auth()->user()->hasVerifiedEmail())
                <div class="bg-amber-50 border-2 border-amber-300 rounded-3xl p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="space-y-1">
                        <p class="font-display font-black text-sm text-zeus-chocolate">
                            Please verify your email address before placing an order
                        </p>
                        <p class="text-xs text-gray-600 font-medium">
                            We sent a verification link to your inbox. Once verified, you can place orders right away.
                        </p>
                        @if (session('status') === 'verification-link-sent')
                            <p class="text-xs text-emerald-700 font-bold pt-1">
                                A new verification link has been sent to your email address.
                            </p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('verification.send') }}" class="shrink-0">
                        @csrf
                        <button type="submit"
                            class="py-2.5 px-5 bg-zeus-orange hover:bg-zeus-orange-hover text-white font-black text-xs uppercase tracking-wider rounded-2xl shadow-sm transition-all">
                            Resend Verification Email
                        </button>
                    </form>
                </div>
            @endunless
        @endauth

        @php
            $hasCheckoutOld = old('customer_name') !== null || old('fulfillment_type') !== null || $errors->isNotEmpty();
            $initialSelectedAddressId = $hasCheckoutOld
                ? (string) old('address_id', '')
                : ($defaultAddress ? (string) $defaultAddress->id : '');
        @endphp

        <form action="{{ route('checkout.store') }}" method="POST" x-data="{
            fulfillment: @js(old('fulfillment_type', 'delivery')),
            selectedAddressId: @js($initialSelectedAddressId),
            selectSavedAddress(id, address, notes) {
                this.selectedAddressId = String(id);
                this.$refs.addressInput.value = address || '';
                this.$refs.notesInput.value = notes || '';
            },
            selectNewAddress() {
                this.selectedAddressId = '';
                this.$refs.addressInput.value = '';
                this.$refs.notesInput.value = '';
                if (this.$refs.saveAddressInput) this.$refs.saveAddressInput.checked = true;
                this.$nextTick(() => this.$refs.addressInput && this.$refs.addressInput.focus());
            }
        }">
            @csrf
            <input type="hidden" name="address_id" :value="selectedAddressId">
            @error('address_id')
                <p class="text-red-500 text-xs font-semibold mb-2">{{ $message }}</p>
            @enderror

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- Left: Order Form -->
                <div class="lg:col-span-8 space-y-6">

                    <!-- 1. Customer Information -->
                    <div class="bg-white p-6 sm:p-8 rounded-3xl border border-amber-100 shadow-sm space-y-4">
                        <h3 class="font-display font-black text-lg text-zeus-chocolate flex items-center gap-2">
                            <span
                                class="w-6 h-6 rounded-full bg-zeus-orange text-white text-xs flex items-center justify-center font-bold">1</span>
                            Customer Contact Details
                        </h3>

                        @guest
                            <div
                                class="bg-amber-50 p-3 rounded-2xl text-xs text-gray-600 flex items-center justify-between border border-amber-100">
                                <span>Ordering as a guest. Want to track past orders?</span>
                                <a href="{{ route('login') }}" class="text-zeus-pink font-bold underline">Log in here</a>
                            </div>
                        @endguest

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1">Your Full Name *</label>
                                <input type="text" name="customer_name"
                                    value="{{ old('customer_name', $user->name ?? '') }}"
                                    placeholder="e.g. Elena Papadopoulos"
                                    class="w-full text-xs font-semibold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-3">
                                @error('customer_name')
                                    <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1">Phone Number (For Delivery
                                    Confirmation) *</label>
                                <input type="text" name="customer_phone"
                                    value="{{ old('customer_phone', $user->phone ?? '') }}"
                                    placeholder="e.g. +1 (555) 019-2834"
                                    class="w-full text-xs font-semibold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-3">
                                @error('customer_phone')
                                    <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-gray-600 mb-1">Email Address (Optional
                                    receipt)</label>
                                <input type="email" name="customer_email"
                                    value="{{ old('customer_email', $user->email ?? '') }}"
                                    placeholder="e.g. elena@example.com"
                                    class="w-full text-xs font-semibold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-3">
                                @error('customer_email')
                                    <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- 2. Fulfillment Type Selection -->
                    <div class="bg-white p-6 sm:p-8 rounded-3xl border border-amber-100 shadow-sm space-y-4">
                        <h3 class="font-display font-black text-lg text-zeus-chocolate flex items-center gap-2">
                            <span
                                class="w-6 h-6 rounded-full bg-zeus-orange text-white text-xs flex items-center justify-center font-bold">2</span>
                            Fulfillment Preference
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <label class="p-4 rounded-2xl border-2 cursor-pointer transition-all flex items-center gap-3"
                                :class="fulfillment === 'delivery' ? 'border-zeus-pink bg-zeus-pink-light/30' :
                                    'border-amber-100 hover:bg-amber-50/50'">
                                <input type="radio" name="fulfillment_type" value="delivery" x-model="fulfillment"
                                    class="text-zeus-pink focus:ring-0">
                                <div>
                                    <p class="font-display font-bold text-sm text-zeus-chocolate">🛵 Express Delivery</p>
                                    <p class="text-[11px] text-gray-500">Delivered warm to your door</p>
                                </div>
                            </label>

                            <label class="p-4 rounded-2xl border-2 cursor-pointer transition-all flex items-center gap-3"
                                :class="fulfillment === 'pickup' ? 'border-zeus-pink bg-zeus-pink-light/30' :
                                    'border-amber-100 hover:bg-amber-50/50'">
                                <input type="radio" name="fulfillment_type" value="pickup" x-model="fulfillment"
                                    class="text-zeus-pink focus:ring-0">
                                <div>
                                    <p class="font-display font-bold text-sm text-zeus-chocolate">🛍️ In-Store Pickup</p>
                                    <p class="text-[11px] text-gray-500">Ready in 15 mins at Bakery</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- 3. Delivery Address (Visible only if delivery) -->
                    <div x-show="fulfillment === 'delivery'" x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="bg-white p-6 sm:p-8 rounded-3xl border border-amber-100 shadow-sm space-y-4">
                        <h3 class="font-display font-black text-lg text-zeus-chocolate flex items-center gap-2">
                            <span
                                class="w-6 h-6 rounded-full bg-zeus-orange text-white text-xs flex items-center justify-center font-bold">3</span>
                            Delivery Location
                        </h3>

                        <!-- Saved Address Picker if Logged In -->
                        @auth
                            @if ($savedAddresses->isNotEmpty())
                                <div class="space-y-2 mb-4">
                                    <label class="block text-xs font-bold text-gray-600">Choose a Saved Address</label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        @foreach ($savedAddresses as $addr)
                                            <div role="button" tabindex="0"
                                                class="p-3 rounded-2xl border cursor-pointer text-xs transition-all"
                                                :class="selectedAddressId == '{{ $addr->id }}'
                                                    ? 'border-zeus-orange bg-amber-50/80 font-bold ring-1 ring-zeus-orange/30'
                                                    : 'border-gray-200 hover:border-amber-300 hover:bg-amber-50/40'"
                                                @click="selectSavedAddress('{{ $addr->id }}', @js($addr->address_line), @js($addr->notes ?? ''))"
                                                @keydown.enter.prevent="selectSavedAddress('{{ $addr->id }}', @js($addr->address_line), @js($addr->notes ?? ''))"
                                                @keydown.space.prevent="selectSavedAddress('{{ $addr->id }}', @js($addr->address_line), @js($addr->notes ?? ''))">
                                                <div class="flex items-center justify-between">
                                                    <span class="font-bold text-zeus-chocolate">{{ $addr->label }}</span>
                                                    @if ($addr->is_default)
                                                        <span
                                                            class="text-[9px] bg-zeus-orange text-white px-1.5 py-0.5 rounded font-black">DEFAULT</span>
                                                    @endif
                                                </div>
                                                <p class="text-gray-600 truncate mt-1">{{ $addr->address_line }},
                                                    {{ $addr->city }}</p>
                                            </div>
                                        @endforeach

                                        <div role="button" tabindex="0"
                                            class="p-3 rounded-2xl border-2 border-dashed cursor-pointer text-xs transition-all flex items-center justify-center gap-2 min-h-[72px]"
                                            :class="selectedAddressId === ''
                                                ? 'border-zeus-pink bg-zeus-pink-light/20 text-zeus-pink font-bold ring-1 ring-zeus-pink/20'
                                                : 'border-amber-300 text-gray-500 hover:border-zeus-pink hover:text-zeus-pink hover:bg-zeus-pink-light/10'"
                                            @click="selectNewAddress()"
                                            @keydown.enter.prevent="selectNewAddress()"
                                            @keydown.space.prevent="selectNewAddress()">
                                            <span class="w-6 h-6 rounded-full border-2 border-current flex items-center justify-center text-base leading-none font-black">+</span>
                                            <span>{{ __('Add new address') }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endauth

                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1">Address (street, building, apartment) *</label>
                                <input type="text" name="delivery_address" x-ref="addressInput"
                                    value="{{ old('delivery_address', $defaultAddress->address_line ?? '') }}"
                                    placeholder="e.g. 14 Olympian Way, Apt 3B"
                                    class="w-full text-xs font-semibold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-3">
                                @error('delivery_address')
                                    <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-600 mb-1">Delivery Notes / Gate Code
                                    (Optional)</label>
                                <input type="text" name="delivery_notes" x-ref="notesInput"
                                    value="{{ old('delivery_notes', $defaultAddress->notes ?? '') }}"
                                    placeholder="e.g. Ring buzzer 4, leave on porch table"
                                    class="w-full text-xs font-semibold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-3">
                            </div>

                            @auth
                                @php
                                    $saveAddressChecked = $initialSelectedAddressId === ''
                                        ? ($hasCheckoutOld ? old('save_address') : true)
                                        : false;
                                @endphp
                                <div class="sm:col-span-2 flex items-center gap-2 pt-1"
                                     x-show="selectedAddressId === ''"
                                     x-cloak>
                                    <input type="checkbox" name="save_address" value="1" id="save_address" x-ref="saveAddressInput"
                                        class="text-zeus-pink rounded focus:ring-0"
                                        @checked($saveAddressChecked)>
                                    <label for="save_address" class="text-xs text-gray-600 font-bold cursor-pointer">
                                        Save this address to my account
                                    </label>
                                </div>
                            @endauth
                        </div>
                    </div>

                    <!-- 4. Payment Method & Instructions -->
                    <div class="bg-white p-6 sm:p-8 rounded-3xl border border-amber-100 shadow-sm space-y-4">
                        <h3 class="font-display font-black text-lg text-zeus-chocolate flex items-center gap-2">
                            <span
                                class="w-6 h-6 rounded-full bg-zeus-orange text-white text-xs flex items-center justify-center font-bold">4</span>
                            Payment Method
                        </h3>

                        <div class="bg-amber-50/80 p-4 rounded-2xl border-2 border-zeus-orange/40 flex items-start gap-3">
                            <span class="text-3xl">💵</span>
                            <div class="space-y-1">
                                <p class="font-display font-bold text-sm text-zeus-chocolate">Cash on Delivery / Pickup
                                    Only</p>
                                <p class="text-xs text-gray-600 leading-relaxed font-medium">
                                    In accordance with our freshly baked store policy, orders are paid with cash upon
                                    arrival. Our courier will bring change.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Order Notes or Special
                                Request</label>
                            <textarea name="notes" rows="2" placeholder="e.g. Please include extra napkins or birthday candles!"
                                class="w-full text-xs font-semibold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-3">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                </div>

                <!-- Right: Order Summary Sticky Card -->
                <div
                    class="lg:col-span-4 bg-white rounded-3xl p-6 sm:p-8 border border-amber-100 shadow-lg space-y-6 sticky top-24">
                    <h3 class="font-display font-black text-xl text-zeus-chocolate border-b border-amber-100 pb-3">
                        Order Snapshot
                    </h3>

                    <!-- Mini items list -->
                    <div class="space-y-3 max-h-60 overflow-y-auto pr-1">
                        @foreach ($cart->items as $item)
                            <div class="space-y-1 text-xs">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="font-black text-zeus-pink shrink-0">{{ $item->quantity }}×</span>
                                        <span class="font-bold text-zeus-chocolate truncate">{{ $item->product->name }}</span>
                                    </div>
                                    <span class="font-black text-zeus-chocolate shrink-0">
                                        E£{{ number_format($item->product->price * $item->quantity, 2) }}
                                    </span>
                                </div>
                                @if ($item->selections->isNotEmpty())
                                    <p class="text-[11px] text-gray-500 pl-6">
                                        {{ $item->selections->map(fn ($s) => $s->quantity . '× ' . ($s->product?->name ?? 'Flavor'))->join(', ') }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <!-- Coupon -->
                    <div id="checkout-coupon-box" class="pt-4 border-t border-amber-100 space-y-2" data-has-checkout-old="{{ $hasCheckoutOld ? '1' : '0' }}">
                        <div id="checkout-coupon-applied" class="{{ !empty($totals['coupon']) ? '' : 'hidden' }}">
                            <div class="flex items-center justify-between gap-2 bg-emerald-50 text-emerald-800 px-3 py-2 rounded-full border border-emerald-200 text-xs font-bold">
                                <span id="checkout-coupon-pill" class="truncate">{{ !empty($totals['coupon']) ? $totals['coupon']->code . ' (-E£' . number_format($totals['discount'], 2) . ')' : '' }}</span>
                                <button type="button" data-checkout-coupon-action="remove" class="text-red-600 hover:underline font-bold shrink-0">Remove</button>
                            </div>
                        </div>
                        <div id="checkout-coupon-form-wrap" class="{{ empty($totals['coupon']) ? '' : 'hidden' }}">
                            <div class="flex gap-2">
                                <input type="text" id="checkout-coupon-code" placeholder="Coupon code" class="flex-1 min-w-0 text-xs uppercase font-bold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-2.5">
                                <button type="button" data-checkout-coupon-action="apply" class="bg-zeus-orange hover:bg-zeus-orange-hover text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm shrink-0">Apply</button>
                            </div>
                            <p id="checkout-coupon-message" class="text-[11px] mt-1 {{ session('error') ? 'text-red-500' : 'text-gray-400' }}">{{ session('error') ?? session('success') ?? '' }}</p>
                        </div>
                    </div>

                    <!-- Cost Totals -->
                    <div class="space-y-2 text-xs pt-4 border-t border-amber-100">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal</span>
                            <span id="checkout-subtotal" class="font-bold text-zeus-chocolate">E£{{ number_format($totals['subtotal'], 2) }}</span>
                        </div>

                        <div id="checkout-discount-line" class="flex justify-between text-emerald-600 font-bold {{ ($totals['discount'] ?? 0) > 0 ? '' : 'hidden' }}">
                            <span id="checkout-discount-label">Discount{{ !empty($totals['coupon']) ? ' (' . $totals['coupon']->code . ')' : '' }}</span>
                            <span id="checkout-discount-amount">-E£{{ number_format($totals['discount'] ?? 0, 2) }}</span>
                        </div>

                        <div class="border-t border-amber-200 pt-3 flex justify-between items-baseline font-black text-base">
                            <span class="text-zeus-chocolate">Total Cash Due</span>
                            <span id="checkout-total" class="text-2xl text-zeus-pink">E£{{ number_format($totals['total'], 2) }}</span>
                        </div>
                    </div>

                    <!-- Place Order Button -->
                    <button type="submit"
                        class="w-full py-4 text-center bg-zeus-pink hover:bg-zeus-pink-hover text-white font-black text-sm uppercase tracking-wider rounded-2xl shadow-xl transition-all transform active:scale-95">
                        Place Cash Order Now 🍩
                    </button>

                    <p class="text-[10px] text-gray-400 text-center font-semibold">
                        By placing this order you agree to pay the delivery courier in cash upon arrival.
                    </p>
                </div>

            </div>
        </form>

        <form id="checkout-coupon-apply-fallback" action="{{ route('cart.coupon.apply') }}" method="POST" class="hidden">
            @csrf
            <input type="hidden" name="redirect_to" value="checkout">
            <input type="hidden" name="code" id="checkout-coupon-apply-code">
        </form>
        <form id="checkout-coupon-remove-fallback" action="{{ route('cart.coupon.remove') }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
            <input type="hidden" name="redirect_to" value="checkout">
        </form>
    </div>

    <script>
        (function () {
            const storageKey = 'zeus_checkout_form_state';
            const mainForm = document.querySelector('form[action="{{ route('checkout.store') }}"]');
            const couponBox = document.getElementById('checkout-coupon-box');
            if (!mainForm || !couponBox) return;

            function saveCheckoutState() {
                try {
                    const data = {};
                    mainForm.querySelectorAll('input, textarea, select').forEach((el) => {
                        if (!el.name || el.disabled) return;
                        if (el.type === 'hidden' && el.name === '_token') return;
                        if (el.type === 'checkbox') data[el.name] = el.checked;
                        else if (el.type === 'radio') { if (el.checked) data[el.name] = el.value; }
                        else data[el.name] = el.value;
                    });
                    sessionStorage.setItem(storageKey, JSON.stringify(data));
                } catch (e) {}
            }

            function restoreCheckoutState() {
                if (couponBox.dataset.hasCheckoutOld === '1') return;
                try {
                    const raw = sessionStorage.getItem(storageKey);
                    if (!raw) return;
                    const data = JSON.parse(raw);
                    Object.keys(data || {}).forEach((name) => {
                        if (name === '_token' || name === 'address_id') return;
                        const els = mainForm.querySelectorAll('[name="' + CSS.escape(name) + '"]');
                        if (!els.length) return;
                        const el = els[0];
                        if (el.type === 'checkbox') el.checked = !!data[name];
                        else if (el.type === 'radio') { els.forEach(r => { r.checked = r.value === data[name]; if (r.checked) r.dispatchEvent(new Event('change', { bubbles: true })); }); }
                        else { if (el.value === '' || el.value == null) el.value = data[name]; }
                    });
                    if (data.fulfillment_type) {
                        try { if (mainForm.__x && mainForm.__x.$data) mainForm.__x.$data.fulfillment = data.fulfillment_type; } catch (e) {}
                    }
                } catch (e) {}
            }

            restoreCheckoutState();

            function setCouponState(applied, coupon, discount, formattedDiscount, formattedSubtotal, formattedTotal, message) {
                const appliedWrap = document.getElementById('checkout-coupon-applied');
                const formWrap = document.getElementById('checkout-coupon-form-wrap');
                const pill = document.getElementById('checkout-coupon-pill');
                const msg = document.getElementById('checkout-coupon-message');
                const discountLine = document.getElementById('checkout-discount-line');
                const discountLabel = document.getElementById('checkout-discount-label');
                const discountAmount = document.getElementById('checkout-discount-amount');
                const subtotal = document.getElementById('checkout-subtotal');
                const total = document.getElementById('checkout-total');
                const input = document.getElementById('checkout-coupon-code');

                if (formattedSubtotal && subtotal) subtotal.textContent = formattedSubtotal;
                if (formattedTotal && total) total.textContent = formattedTotal;

                if (applied && coupon) {
                    appliedWrap.classList.remove('hidden');
                    formWrap.classList.add('hidden');
                    if (pill) pill.textContent = coupon.code + ' (-' + (formattedDiscount || ('E£' + Number(discount || 0).toFixed(2))) + ')';
                    if (discountLine) discountLine.classList.remove('hidden');
                    if (discountLabel) discountLabel.textContent = 'Discount (' + coupon.code + ')';
                    if (discountAmount) discountAmount.textContent = '-' + (formattedDiscount || ('E£' + Number(discount || 0).toFixed(2)));
                    if (msg) { msg.textContent = ''; msg.className = 'text-[11px] mt-1 text-gray-400'; }
                    if (input) input.value = '';
                } else {
                    appliedWrap.classList.add('hidden');
                    formWrap.classList.remove('hidden');
                    if (discountLine) discountLine.classList.add('hidden');
                    if (msg) { msg.textContent = message || ''; msg.className = 'text-[11px] mt-1 ' + (message ? 'text-red-500' : 'text-gray-400'); }
                    if (input && !message) input.value = '';
                }
            }

            async function submitCoupon(action) {
                saveCheckoutState();
                const msg = document.getElementById('checkout-coupon-message');
                const input = document.getElementById('checkout-coupon-code');
                if (msg) { msg.textContent = 'Please wait...'; msg.className = 'text-[11px] mt-1 text-gray-400'; }

                const isApply = action === 'apply';
                const url = isApply ? @json(route('cart.coupon.apply')) : @json(route('cart.coupon.remove'));
                const body = new URLSearchParams();
                body.set('_token', '{{ csrf_token() }}');
                body.set('redirect_to', 'checkout');
                if (isApply) body.set('code', input ? input.value : '');
                else body.set('_method', 'DELETE');

                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: body.toString()
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.success) {
                        if (isApply) {
                            const coupon = (data.totals && data.totals.coupon) ? data.totals.coupon : null;
                            setCouponState(true, coupon, data.discount, data.formatted_discount, data.formatted_subtotal, data.formatted_total, '');
                        } else {
                            setCouponState(false, null, 0, data.formatted_discount, data.formatted_subtotal, data.formatted_total, '');
                        }
                    } else {
                        if (isApply) {
                            setCouponState(false, null, 0, data.formatted_discount, data.formatted_subtotal, data.formatted_total, data.message || 'Could not apply coupon.');
                        } else if (msg) {
                            msg.textContent = data.message || 'Could not remove coupon.';
                            msg.className = 'text-[11px] mt-1 text-red-500';
                        }
                    }
                } catch (err) {
                    if (isApply) {
                        const fb = document.getElementById('checkout-coupon-apply-fallback');
                        const fbCode = document.getElementById('checkout-coupon-apply-code');
                        if (fbCode && input) fbCode.value = input.value;
                        if (fb) fb.submit();
                    } else {
                        const fb = document.getElementById('checkout-coupon-remove-fallback');
                        if (fb) fb.submit();
                    }
                }
            }

            couponBox.addEventListener('click', function (e) {
                const btn = e.target.closest('[data-checkout-coupon-action]');
                if (!btn) return;
                e.preventDefault();
                submitCoupon(btn.dataset.checkoutCouponAction);
            });

            const codeInput = document.getElementById('checkout-coupon-code');
            if (codeInput) {
                codeInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        submitCoupon('apply');
                    }
                });
            }
        })();
    </script>
@endcomponent
