<x-admin-layout title="Create Coupon" pretitle="Promotions & Discounts">
    <x-slot:actions>
        <a href="{{ route('admin.coupons.index') }}" class="admin-btn-secondary text-xs">
            &larr; Back to Coupons
        </a>
    </x-slot:actions>

    <div class="max-w-2xl mx-auto">
        <form
            method="POST"
            action="{{ route('admin.coupons.store') }}"
            x-data="{ type: '{{ old('type', 'percent') }}' }"
            class="space-y-6"
        >
            @csrf

            <x-admin.card title="Coupon Details" pretitle="Discount Configuration">
                <div class="space-y-4">
                    <!-- Code -->
                    <x-admin.input
                        name="code"
                        label="Coupon Code"
                        placeholder="e.g. ZEUS25"
                        required="true"
                        hint="Letters and numbers only. Automatically capitalized."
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
                                <option value="percent">Percentage (%)</option>
                                <option value="fixed">Fixed Amount (EGP)</option>
                            </x-admin.select>
                        </div>

                        <div>
                            <x-admin.input
                                name="value"
                                type="number"
                                step="0.01"
                                label="Discount Value"
                                placeholder="e.g. 15"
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
                            placeholder="0.00"
                            hint="Minimum cart subtotal required to apply"
                        />

                        <x-admin.input
                            name="max_uses"
                            type="number"
                            label="Usage Limit (Max Uses)"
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
                            hint="Leave blank to activate immediately"
                        />

                        <x-admin.input
                            name="expires_at"
                            type="datetime-local"
                            label="Valid Until"
                            hint="Leave blank if it never expires"
                        />
                    </div>

                    <!-- Active Toggle -->
                    <div class="pt-3 border-t border-slate-100">
                        <x-admin.checkbox
                            name="is_active"
                            label="Active (Customers can apply this coupon)"
                            :checked="true"
                        />
                    </div>
                </div>
            </x-admin.card>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.coupons.index') }}" class="admin-btn-secondary">
                    Cancel
                </a>
                <button type="submit" class="admin-btn-primary">
                    Create Coupon
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
