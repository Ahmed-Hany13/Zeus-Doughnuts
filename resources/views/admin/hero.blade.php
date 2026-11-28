<x-admin-layout title="Homepage Hero Showcase" pretitle="Storefront Management">
    <div class="max-w-4xl mx-auto">
        <form method="POST" action="{{ route('admin.hero.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Special Left Card -->
            <x-admin.card title="Left Card (Special Offer)" pretitle="Hero Slot 1">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="slot_special_left_product" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Product
                        </label>
                        <select
                            name="slots[special_left][product_id]"
                            id="slot_special_left_product"
                            class="block w-full rounded-lg text-sm text-slate-800 shadow-xs transition-colors border border-slate-300 focus:border-rose-500 focus:ring-rose-500 bg-white"
                        >
                            <option value="">None (Use fallback)</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected(old('slots.special_left.product_id', $slots['special_left']->product_id ?? null) == $product->id)>
                                    {{ $product->name }} (E£{{ number_format($product->price, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <x-admin.input
                        name="slots[special_left][badge_text]"
                        label="Badge Text"
                        :value="old('slots.special_left.badge_text', $slots['special_left']->badge_text ?? '')"
                        hint="Optional (max 20 characters)"
                        maxlength="20"
                    />
                </div>
            </x-admin.card>

            <!-- Best Seller (Center) Card -->
            <x-admin.card
                title="Center Card (Best Seller)"
                pretitle="Hero Slot 2"
                x-data="{ isAuto: {{ old('slots.best_seller.is_auto', $slots['best_seller']->is_auto ?? false) ? 'true' : 'false' }} }"
            >
                <div class="space-y-4">
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/80">
                        <label class="relative flex items-start cursor-pointer">
                            <div class="flex h-6 items-center">
                                <input
                                    type="checkbox"
                                    name="slots[best_seller][is_auto]"
                                    value="1"
                                    x-model="isAuto"
                                    class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                                >
                            </div>
                            <div class="ml-3 text-sm">
                                <span class="font-semibold text-slate-800">Auto (most ordered product)</span>
                                <p class="text-xs text-slate-500">Automatically selects the active non-box product with the highest total quantity ordered.</p>
                            </div>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="slot_best_seller_product" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Product
                            </label>
                            <select
                                name="slots[best_seller][product_id]"
                                id="slot_best_seller_product"
                                :disabled="isAuto"
                                :class="isAuto ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-white'"
                                class="block w-full rounded-lg text-sm text-slate-800 shadow-xs transition-colors border border-slate-300 focus:border-rose-500 focus:ring-rose-500"
                            >
                                <option value="">None (Use fallback)</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" @selected(old('slots.best_seller.product_id', $slots['best_seller']->product_id ?? null) == $product->id)>
                                        {{ $product->name }} (E£{{ number_format($product->price, 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <x-admin.input
                            name="slots[best_seller][badge_text]"
                            label="Badge Text"
                            :value="old('slots.best_seller.badge_text', $slots['best_seller']->badge_text ?? 'HOT SELLER')"
                            hint="Optional (max 20 characters)"
                            maxlength="20"
                        />
                    </div>
                </div>
            </x-admin.card>

            <!-- Special Right Card -->
            <x-admin.card title="Right Card (Special Offer)" pretitle="Hero Slot 3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="slot_special_right_product" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Product
                        </label>
                        <select
                            name="slots[special_right][product_id]"
                            id="slot_special_right_product"
                            class="block w-full rounded-lg text-sm text-slate-800 shadow-xs transition-colors border border-slate-300 focus:border-rose-500 focus:ring-rose-500 bg-white"
                        >
                            <option value="">None (Use fallback)</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected(old('slots.special_right.product_id', $slots['special_right']->product_id ?? null) == $product->id)>
                                    {{ $product->name }} (E£{{ number_format($product->price, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <x-admin.input
                        name="slots[special_right][badge_text]"
                        label="Badge Text"
                        :value="old('slots.special_right.badge_text', $slots['special_right']->badge_text ?? 'NEW')"
                        hint="Optional (max 20 characters)"
                        maxlength="20"
                    />
                </div>
            </x-admin.card>

            <!-- Actions Bar -->
            <div class="flex items-center justify-end gap-3 pt-4">
                <button type="submit" class="admin-btn-primary">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
