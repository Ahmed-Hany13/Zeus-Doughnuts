<x-admin-layout title="Customers" pretitle="User Management">
    <x-slot:actions>
        <span class="text-xs text-slate-500 font-medium">
            Total {{ $customers->total() }} registered {{ Str::plural('client', $customers->total()) }}
        </span>
    </x-slot:actions>

    <!-- Search Bar -->
    <x-admin.card noPadding="true">
        <form method="GET" action="{{ route('admin.customers.index') }}" class="p-3 md:p-4 flex flex-col sm:flex-row gap-2.5 sm:gap-3">
            <div class="flex-1 relative">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search customer by name, email, phone..."
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800 min-h-[44px] md:min-h-0 md:py-1.5"
                />
                <x-admin.icon name="search" class="w-4 h-4 text-slate-400 absolute left-2.5 top-3 md:top-2" />
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="admin-btn-primary flex-1 sm:flex-initial py-2 md:py-1.5 px-4 text-xs justify-center min-h-[44px] md:min-h-0">
                    Search
                </button>
                @if ($search)
                    <a href="{{ route('admin.customers.index') }}" class="admin-btn-secondary py-2 md:py-1.5 px-3 text-xs min-h-[44px] md:min-h-0 inline-flex items-center justify-center" title="Clear search">
                        <x-admin.icon name="refresh" class="w-3.5 h-3.5" />
                        <span class="sm:hidden ml-1">Clear</span>
                    </a>
                @endif
            </div>
        </form>
    </x-admin.card>

    <!-- Customers Table & Mobile Card List -->
    <x-admin.card noPadding="true">
        <div class="hidden md:block">
            <x-admin.table :headers="['Customer', 'Phone', ['label' => 'Registered', 'class' => 'hidden lg:table-cell'], 'Orders', 'Total Spent', 'Actions']">
                @forelse ($customers as $customer)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-rose-100 text-rose-700 font-bold flex items-center justify-center text-xs shrink-0">
                                    {{ strtoupper(substr($customer->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900">{{ $customer->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $customer->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-xs font-medium text-slate-600">
                            {{ $customer->phone ?? '—' }}
                        </td>
                        <td class="hidden lg:table-cell text-xs text-slate-500">
                            {{ $customer->created_at->format('M j, Y') }}
                        </td>
                        <td>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                {{ $customer->orders_count }} {{ Str::plural('order', $customer->orders_count) }}
                            </span>
                        </td>
                        <td class="font-bold text-slate-900">
                            {{ format_currency($customer->total_spent ?? 0) }}
                        </td>
                        <td>
                            <a
                                href="{{ route('admin.customers.show', $customer) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 rounded-lg border border-slate-200 transition-colors"
                            >
                                <x-admin.icon name="eye" class="w-3.5 h-3.5" />
                                <span>Details</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-slate-400 text-sm">
                            No client customers found.
                        </td>
                    </tr>
                @endforelse
            </x-admin.table>
        </div>

        <!-- Mobile Card List -->
        <div class="md:hidden p-3 flex flex-col gap-3">
            @forelse ($customers as $customer)
                <x-admin.mobile-card>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-700 font-bold flex items-center justify-center text-sm shrink-0">
                            {{ strtoupper(substr($customer->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-slate-900 truncate">{{ $customer->name }}</div>
                            <div class="text-xs text-slate-400 truncate">{{ $customer->email }}</div>
                            @if ($customer->phone)
                                <div class="text-xs text-slate-600 font-medium">{{ $customer->phone }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-100 text-xs">
                        <div>
                            <span class="text-slate-400">Orders: </span>
                            <span class="font-semibold text-slate-800">{{ $customer->orders_count }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400">Spent: </span>
                            <span class="font-bold text-emerald-600">{{ format_currency($customer->total_spent ?? 0) }}</span>
                        </div>
                    </div>

                    <x-slot:actions>
                        <a
                            href="{{ route('admin.customers.show', $customer) }}"
                            class="admin-btn-secondary w-full justify-center min-h-[44px] text-xs"
                        >
                            <x-admin.icon name="eye" class="w-4 h-4" />
                            <span>View</span>
                        </a>
                    </x-slot:actions>
                </x-admin.mobile-card>
            @empty
                <div class="py-10 text-center text-slate-400 text-sm">
                    No client customers found.
                </div>
            @endforelse
        </div>

        <!-- Mobile Pagination Footer -->
        <div class="md:hidden p-3 border-t border-slate-100">
            {{ $customers->links('vendor.pagination.admin-mobile', ['itemLabel' => 'customer']) }}
        </div>

        @if ($customers->hasPages())
            <div class="hidden md:block p-4 border-t border-slate-100">
                {{ $customers->links() }}
            </div>
        @endif
    </x-admin.card>
</x-admin-layout>
