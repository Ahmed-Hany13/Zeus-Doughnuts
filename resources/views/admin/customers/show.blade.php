<x-admin-layout :title="$customer->name" pretitle="Customer Profile">
    <x-slot:actions>
        <a href="{{ route('admin.customers.index') }}" class="admin-btn-secondary text-xs">
            &larr; Back to Customers
        </a>
    </x-slot:actions>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Customer Info Sidebar Card -->
        <div class="space-y-6">
            <x-admin.card>
                <div class="text-center pb-4 border-b border-slate-100">
                    <div class="w-16 h-16 rounded-full bg-rose-100 text-rose-700 font-extrabold flex items-center justify-center text-xl mx-auto mb-3 shadow-xs">
                        {{ strtoupper(substr($customer->name, 0, 1)) }}
                    </div>
                    <h3 class="text-base font-bold text-slate-800">{{ $customer->name }}</h3>
                    <p class="text-xs text-slate-400 mt-0.5">{{ $customer->email }}</p>
                    <div class="mt-2">
                        <x-admin.badge color="success">
                            Active Customer
                        </x-admin.badge>
                    </div>
                </div>

                <div class="py-4 space-y-3 text-xs border-b border-slate-100">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Phone:</span>
                        <span class="font-semibold text-slate-800">{{ $customer->phone ?? 'Not provided' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block text-[11px]">Member Since:</span>
                        <span class="font-semibold text-slate-800">{{ $customer->created_at->format('F j, Y') }}</span>
                    </div>
                </div>

                <!-- Customer KPI Stats -->
                <div class="pt-4 grid grid-cols-2 gap-3 text-center">
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <div class="text-[11px] font-semibold text-slate-400 uppercase">Total Orders</div>
                        <div class="text-lg font-bold text-slate-800 mt-0.5">{{ $customer->orders->count() }}</div>
                    </div>

                    <div class="p-3 bg-slate-50 rounded-xl">
                        <div class="text-[11px] font-semibold text-slate-400 uppercase">Total Spent</div>
                        <div class="text-lg font-bold text-emerald-600 mt-0.5">{{ format_currency($totalSpent) }}</div>
                    </div>
                </div>
            </x-admin.card>

            <!-- Saved Addresses Card -->
            <x-admin.card title="Saved Addresses" pretitle="{{ $customer->addresses->count() }} on file" noPadding="true">
                <div class="divide-y divide-slate-100">
                    @forelse ($customer->addresses as $address)
                        <div class="p-4 text-xs">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-bold text-slate-800">{{ $address->label }}</span>
                                @if ($address->is_default)
                                    <span class="px-2 py-0.2 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        Default
                                    </span>
                                @endif
                            </div>
                            <div class="text-slate-600 font-medium">{{ $address->recipient_name }} ({{ $address->phone }})</div>
                            <div class="text-slate-500 mt-0.5">{{ $address->address_line }}, {{ $address->city }}</div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">
                            No saved addresses on file.
                        </div>
                    @endforelse
                </div>
            </x-admin.card>
        </div>

        <!-- Order History (2 cols) -->
        <div class="lg:col-span-2">
            <x-admin.card title="Order History" pretitle="All past orders" noPadding="true">
                <x-admin.table :headers="['Order #', 'Date', 'Items', 'Total', 'Payment', 'Status', 'Action']">
                    @forelse ($customer->orders as $order)
                        <tr>
                            <td class="font-bold text-slate-900">
                                <a href="{{ route('admin.orders.show', $order) }}" class="hover:text-rose-600">
                                    #{{ $order->order_number }}
                                </a>
                            </td>
                            <td class="text-xs text-slate-500">
                                {{ $order->created_at->format('M j, Y') }}
                            </td>
                            <td class="text-xs font-medium text-slate-700">
                                {{ $order->details->sum('quantity') }} items
                            </td>
                            <td class="font-bold text-slate-900">
                                {{ format_currency($order->total) }}
                            </td>
                            <td>
                                <x-admin.badge :color="$order->payment_status === 'paid' ? 'success' : 'danger'" dot="true">
                                    {{ ucfirst($order->payment_status) }}
                                </x-admin.badge>
                            </td>
                            <td>
                                @php
                                    $statusColors = [
                                        'pending' => 'warning',
                                        'confirmed' => 'info',
                                        'out_for_delivery' => 'purple',
                                        'ready_for_pickup' => 'purple',
                                        'completed' => 'success',
                                        'cancelled' => 'danger',
                                    ];
                                    $color = $statusColors[$order->status] ?? 'slate';
                                @endphp
                                <x-admin.badge :color="$color" dot="true">
                                    {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                </x-admin.badge>
                            </td>
                            <td>
                                <a
                                    href="{{ route('admin.orders.show', $order) }}"
                                    class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg inline-flex items-center transition-colors"
                                    title="View order"
                                >
                                    <x-admin.icon name="eye" class="w-4 h-4" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400 text-xs">
                                This customer has not placed any orders yet.
                            </td>
                        </tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>
        </div>
    </div>
</x-admin-layout>
