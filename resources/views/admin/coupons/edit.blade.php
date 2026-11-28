<x-admin-layout :title="'Edit Coupon: ' . $coupon->code" pretitle="Promotions & Discounts">
    <x-slot:actions>
        <a href="{{ route('admin.coupons.index') }}" class="admin-btn-secondary text-xs">
            &larr; Back to Coupons
        </a>
    </x-slot:actions>

    <div class="max-w-2xl mx-auto">
        <form
            method="POST"
            action="{{ route('admin.coupons.update', $coupon) }}"
            x-data="{ type: '{{ old('type', $coupon->type) }}' }"
            class="space-y-6"
        >
            @csrf
            @method('PUT')

            <x-admin.card title="Coupon Details" pretitle="Discount Configuration">
                <div class="space-y-4">
                    <!-- Code -->
                    <x-admin.input
                        name="code"
                        label="Coupon Code"
                        :value="$coupon->code"
                        required="true"
                    />

                    <!-- Type and Value -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-admin.select
                                name="type"
                                label="Discount Type"
                                required="true"
                                x-model="type"
                            >
                                <option value="percent" {{ $coupon->type === 'percent' ? 'selected' : '' }}>Percentage (%)</option>
                                <option value="fixed" {{ $coupon->type === 'fixed' ? 'selected' : '' }}>Fixed Amount (EGP)</option>
                            </x-admin.select>
                        </div>

                        <div>
                            <x-admin.input
                                name="value"
                                type="number"
                                step="0.01"
                                label="Discount Value"
                                :value="$coupon->value"
                                required="true"
                                hint="For percent: max 100. For fixed: discount in EGP."
                            />
                        </div>
                    </div>

                    <!-- Min Order & Max Uses -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-admin.input
                            name="min_order_amount"
                            type="number"
                            step="0.01"
                            label="Minimum Order Subtotal (EGP)"
                            :value="$coupon->min_order_amount"
                            hint="Minimum cart subtotal required to apply"
                        />

                        <x-admin.input
                            name="max_uses"
                            type="number"
                            label="Usage Limit (Max Uses)"
                            :value="$coupon->max_uses"
                            placeholder="Leave blank for unlimited"
                            hint="Maximum number of times this coupon can be used across all orders"
                        />
                    </div>

                    <!-- Date Window -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-admin.input
                            name="starts_at"
                            type="datetime-local"
                            label="Valid From"
                            :value="$coupon->starts_at?->format('Y-m-d\TH:i')"
                            hint="Leave blank to activate immediately"
                        />

                        <x-admin.input
                            name="expires_at"
                            type="datetime-local"
                            label="Valid Until"
                            :value="$coupon->expires_at?->format('Y-m-d\TH:i')"
                            hint="Leave blank if it never expires"
                        />
                    </div>

                    <!-- Usage Stats info -->
                    <div class="p-3 bg-slate-50 rounded-xl text-xs text-slate-600">
                        Total times redeemed: <strong class="text-slate-900">{{ $coupon->used_count }}</strong>
                    </div>

                    <!-- Active Toggle -->
                    <div class="pt-3 border-t border-slate-100">
                        <x-admin.checkbox
                            name="is_active"
                            label="Active (Customers can apply this coupon)"
                            :checked="$coupon->is_active"
                        />
                    </div>
                </div>
            </x-admin.card>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.coupons.index') }}" class="admin-btn-secondary">
                    Cancel
                </a>
                <button type="submit" class="admin-btn-primary">
                    Update Coupon
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
