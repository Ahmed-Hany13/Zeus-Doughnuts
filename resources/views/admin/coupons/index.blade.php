<x-admin-layout title="Coupons" pretitle="Promotions & Discounts">
    <x-slot:actions>
        <a href="{{ route('admin.coupons.create') }}" class="admin-btn-primary text-xs">
            <x-admin.icon name="plus" class="w-4 h-4" />
            <span>Add New Coupon</span>
        </a>
    </x-slot:actions>

    <!-- Filter Bar -->
    @php
        $activeCouponFilters = collect([$currentType, $currentStatus])->filter()->count();
    @endphp
    <x-admin.card noPadding="true">
        <!-- Mobile Collapsible Filters -->
        <form
            method="GET"
            action="{{ route('admin.coupons.index') }}"
            x-data="{ filtersOpen: {{ $activeCouponFilters > 0 ? 'true' : 'false' }} }"
            class="md:hidden p-3 space-y-3"
        >
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search promo code..."
                        class="w-full min-h-[44px] pl-9 pr-3 py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800 uppercase"
                    />
                    <x-admin.icon name="search" class="w-4 h-4 text-slate-400 absolute left-2.5 top-3.5" />
                </div>
                <button
                    type="button"
                    @click="filtersOpen = !filtersOpen"
                    class="admin-btn-secondary min-h-[44px] px-3 text-xs shrink-0 gap-1.5"
                >
                    <span>Filters</span>
                    @if ($activeCouponFilters > 0)
                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-rose-600 text-white">
                            {{ $activeCouponFilters }}
                        </span>
                    @endif
                </button>
            </div>

            <div x-show="filtersOpen" x-cloak class="space-y-3 pt-1">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Discount Type</label>
                        <select name="type" class="w-full min-h-[44px] py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                            <option value="">All Types</option>
                            <option value="percent" {{ $currentType === 'percent' ? 'selected' : '' }}>Percentage (%)</option>
                            <option value="fixed" {{ $currentType === 'fixed' ? 'selected' : '' }}>Fixed Amount (EGP)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Status</label>
                        <select name="status" class="w-full min-h-[44px] py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                            <option value="">All Statuses</option>
                            <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="w-full admin-btn-primary min-h-[44px] justify-center text-xs">
                    Filter
                </button>

                @if ($search || $activeCouponFilters > 0)
                    <a href="{{ route('admin.coupons.index') }}" class="block text-center text-xs font-semibold text-slate-500 hover:text-rose-600 py-2">
                        Clear
                    </a>
                @endif
            </div>
        </form>

        <!-- Desktop & Tablet Filter Form -->
        <form method="GET" action="{{ route('admin.coupons.index') }}" class="hidden md:grid p-4 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Search Code</label>
                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search promo code..."
                        class="w-full pl-9 pr-3 py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800 uppercase"
                    />
                    <x-admin.icon name="search" class="w-4 h-4 text-slate-400 absolute left-2.5 top-2" />
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Discount Type</label>
                <select name="type" class="w-full py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                    <option value="">All Types</option>
                    <option value="percent" {{ $currentType === 'percent' ? 'selected' : '' }}>Percentage (%)</option>
                    <option value="fixed" {{ $currentType === 'fixed' ? 'selected' : '' }}>Fixed Amount (EGP)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                    <option value="">All Statuses</option>
                    <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="admin-btn-primary py-1.5 px-4 text-xs">
                    Filter
                </button>
                @if ($search || $currentType || $currentStatus)
                    <a href="{{ route('admin.coupons.index') }}" class="admin-btn-secondary py-1.5 px-2.5 text-xs" title="Reset filters">
                        <x-admin.icon name="refresh" class="w-3.5 h-3.5" />
                    </a>
                @endif
            </div>
        </form>
    </x-admin.card>

    <!-- Coupons Table -->
    <x-admin.card noPadding="true">
        <div class="hidden md:block">
            <x-admin.table :headers="['Code', 'Type', 'Discount Value', ['label' => 'Min Order', 'class' => 'hidden lg:table-cell'], 'Usage Limit', ['label' => 'Validity Window', 'class' => 'hidden lg:table-cell'], 'Status', 'Actions']">
                @forelse ($coupons as $coupon)
                    <tr>
                        <td class="font-bold text-slate-900">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-rose-50 text-rose-700 border border-rose-200 font-mono text-xs font-bold">
                                <x-admin.icon name="ticket" class="w-3.5 h-3.5 text-rose-500" />
                                {{ $coupon->code }}
                            </div>
                        </td>
                        <td>
                            <x-admin.badge :color="$coupon->type === 'percent' ? 'purple' : 'sky'">
                                {{ $coupon->type === 'percent' ? 'Percentage' : 'Fixed Amount' }}
                            </x-admin.badge>
                        </td>
                        <td class="font-bold text-slate-900">
                            @if ($coupon->type === 'percent')
                                {{ (float) $coupon->value }}%
                            @else
                                {{ format_currency($coupon->value) }}
                            @endif
                        </td>
                        <td class="hidden lg:table-cell text-xs font-medium text-slate-700">
                            @if ($coupon->min_order_amount > 0)
                                {{ format_currency($coupon->min_order_amount) }}
                            @else
                                <span class="text-slate-400">None</span>
                            @endif
                        </td>
                        <td class="text-xs text-slate-700">
                            <span class="font-bold text-slate-900">{{ $coupon->used_count }}</span>
                            @if ($coupon->max_uses)
                                <span class="text-slate-400">/ {{ $coupon->max_uses }} max</span>
                            @else
                                <span class="text-slate-400">/ &infin;</span>
                            @endif
                        </td>
                        <td class="hidden lg:table-cell text-xs text-slate-600">
                            @if ($coupon->starts_at || $coupon->expires_at)
                                <div>{{ $coupon->starts_at ? $coupon->starts_at->format('M j, Y') : 'Start' }} &rarr; {{ $coupon->expires_at ? $coupon->expires_at->format('M j, Y') : 'No expiry' }}</div>
                            @else
                                <span class="text-slate-400">Always valid</span>
                            @endif
                        </td>
                        <td>
                            <x-admin.badge :color="$coupon->is_active ? 'success' : 'slate'" dot="true">
                                {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                            </x-admin.badge>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <a
                                    href="{{ route('admin.coupons.edit', $coupon) }}"
                                    class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors"
                                    title="Edit coupon"
                                >
                                    <x-admin.icon name="edit" class="w-4 h-4" />
                                </a>

                                <form
                                    method="POST"
                                    action="{{ route('admin.coupons.destroy', $coupon) }}"
                                    onsubmit="return confirm('Delete coupon \'{{ $coupon->code }}\'?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors"
                                        title="Delete coupon"
                                    >
                                        <x-admin.icon name="trash" class="w-4 h-4" />
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-12 text-center text-slate-400 text-sm">
                            No coupons found matching your criteria.
                        </td>
                    </tr>
                @endforelse
            </x-admin.table>
        </div>

        <!-- Mobile Card List -->
        <div class="md:hidden p-3 flex flex-col gap-3">
            @forelse ($coupons as $coupon)
                <x-admin.mobile-card>
                    <x-slot:header>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-rose-50 text-rose-700 border border-rose-200 font-mono text-xs font-bold">
                            <x-admin.icon name="ticket" class="w-3.5 h-3.5 text-rose-500" />
                            {{ $coupon->code }}
                        </div>
                        <x-admin.badge :color="$coupon->is_active ? 'success' : 'slate'" dot="true">
                            {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                        </x-admin.badge>
                    </x-slot:header>

                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <x-admin.badge :color="$coupon->type === 'percent' ? 'purple' : 'sky'">
                                {{ $coupon->type === 'percent' ? 'Percentage' : 'Fixed Amount' }}
                            </x-admin.badge>
                            <span class="font-bold text-sm text-slate-900">
                                @if ($coupon->type === 'percent')
                                    {{ (float) $coupon->value }}%
                                @else
                                    {{ format_currency($coupon->value) }}
                                @endif
                            </span>
                        </div>
                        <div class="text-right text-xs text-slate-500">
                            Used: <span class="font-bold text-slate-900">{{ $coupon->used_count }}</span>
                            @if ($coupon->max_uses)
                                <span class="text-slate-400">/ {{ $coupon->max_uses }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                        <div>
                            <span>Min Order: </span>
                            <span class="font-semibold text-slate-700">
                                {{ $coupon->min_order_amount > 0 ? format_currency($coupon->min_order_amount) : 'None' }}
                            </span>
                        </div>
                        <div>
                            @if ($coupon->starts_at || $coupon->expires_at)
                                <span>{{ $coupon->expires_at ? 'Exp: ' . $coupon->expires_at->format('M j, Y') : 'No expiry' }}</span>
                            @endif
                        </div>
                    </div>

                    <x-slot:actions>
                        <a
                            href="{{ route('admin.coupons.edit', $coupon) }}"
                            class="admin-btn-secondary flex-1 justify-center min-h-[44px] text-xs"
                        >
                            <x-admin.icon name="edit" class="w-4 h-4" />
                            <span>Edit</span>
                        </a>

                        <form
                            method="POST"
                            action="{{ route('admin.coupons.destroy', $coupon) }}"
                            onsubmit="return confirm('Delete coupon \'{{ $coupon->code }}\'?');"
                            class="flex-1"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="w-full min-h-[44px] inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg border border-rose-200 transition-colors"
                            >
                                <x-admin.icon name="trash" class="w-4 h-4" />
                                <span>Delete</span>
                            </button>
                        </form>
                    </x-slot:actions>
                </x-admin.mobile-card>
            @empty
                <div class="py-10 text-center text-slate-400 text-sm">
                    No coupons found matching your criteria.
                </div>
            @endforelse
        </div>

        <!-- Mobile Pagination Footer -->
        <div class="md:hidden p-3 border-t border-slate-100">
            {{ $coupons->links('vendor.pagination.admin-mobile', ['itemLabel' => 'coupon']) }}
        </div>

        @if ($coupons->hasPages())
            <div class="hidden md:block p-4 border-t border-slate-100">
                {{ $coupons->links() }}
            </div>
        @endif
    </x-admin.card>
</x-admin-layout>
