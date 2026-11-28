<x-admin.card noPadding="true">
    <div class="hidden md:block">
        <x-admin.table :headers="['Order #', 'Customer', 'Fulfillment', 'Payment', 'Total', 'Status', ['label' => 'Date', 'class' => 'hidden lg:table-cell'], 'Action']">
            @forelse ($orders as $order)
                <tr>
                    <td class="font-bold text-slate-900">
                        <a href="{{ route('admin.orders.show', $order) }}" class="hover:text-rose-600 transition-colors">
                            #{{ $order->order_number }}
                        </a>
                        <div class="text-[11px] text-slate-400 font-normal">
                            {{ $order->details->sum('quantity') }} items
                        </div>
                    </td>
                    <td>
                        <div class="font-semibold text-slate-800">{{ $order->customer_name }}</div>
                        <div class="text-xs text-slate-400">{{ $order->customer_phone }}</div>
                    </td>
                    <td>
                        <x-admin.badge :color="$order->fulfillment_type === 'delivery' ? 'sky' : 'amber'">
                            <x-admin.icon :name="$order->fulfillment_type === 'delivery' ? 'truck' : 'shopping-bag'" class="w-3 h-3" />
                            {{ ucfirst($order->fulfillment_type) }}
                        </x-admin.badge>
                    </td>
                    <td>
                        <x-admin.badge :color="$order->payment_status === 'paid' ? 'success' : 'danger'" dot="true">
                            {{ ucfirst($order->payment_status) }}
                        </x-admin.badge>
                    </td>
                    <td class="font-bold text-slate-900">
                        {{ format_currency($order->total) }}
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
                    <td class="hidden lg:table-cell text-xs text-slate-500">
                        <div>{{ $order->created_at->format('M j, Y') }}</div>
                        <div class="text-[11px] text-slate-400">{{ $order->created_at->format('H:i') }}</div>
                    </td>
                    <td>
                        <a
                            href="{{ route('admin.orders.show', $order) }}"
                            class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 rounded-md border border-slate-200 transition-colors"
                        >
                            <x-admin.icon name="eye" class="w-3.5 h-3.5" />
                            <span>View</span>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-5 py-12 text-center text-slate-400 text-sm">
                        No orders matching your criteria were found.
                    </td>
                </tr>
            @endforelse
        </x-admin.table>
    </div>

    <div class="md:hidden p-3 flex flex-col gap-3">
        @forelse ($orders as $order)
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
            <x-admin.mobile-card>
                <x-slot:header>
                    <div class="min-w-0">
                        <a href="{{ route('admin.orders.show', $order) }}" class="text-sm font-bold text-slate-900 hover:text-rose-600">
                            #{{ $order->order_number }}
                        </a>
                        <div class="text-[11px] text-slate-400">{{ $order->details->sum('quantity') }} items</div>
                    </div>
                    <x-admin.badge :color="$color" dot="true">
                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                    </x-admin.badge>
                </x-slot:header>

                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-semibold text-slate-800 break-words">{{ $order->customer_name }}</div>
                        <div class="text-slate-400">{{ $order->customer_phone }}</div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-slate-900">{{ format_currency($order->total) }}</div>
                        <div class="text-[11px] text-slate-400">{{ $order->created_at->format('M j, Y H:i') }}</div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <x-admin.badge :color="$order->payment_status === 'paid' ? 'success' : 'danger'" dot="true">
                        {{ ucfirst($order->payment_status) }}
                    </x-admin.badge>
                    <x-admin.badge :color="$order->fulfillment_type === 'delivery' ? 'sky' : 'amber'">
                        <x-admin.icon :name="$order->fulfillment_type === 'delivery' ? 'truck' : 'shopping-bag'" class="w-3 h-3" />
                        {{ ucfirst($order->fulfillment_type) }}
                    </x-admin.badge>
                </div>

                <x-slot:actions>
                    <a
                        href="{{ route('admin.orders.show', $order) }}"
                        class="admin-btn-secondary w-full justify-center min-h-[44px] text-xs"
                    >
                        <x-admin.icon name="eye" class="w-4 h-4" />
                        <span>View</span>
                    </a>
                </x-slot:actions>
            </x-admin.mobile-card>
        @empty
            <div class="py-10 text-center text-slate-400 text-sm">
                No orders matching your criteria were found.
            </div>
        @endforelse
    </div>

    <div class="md:hidden p-3 border-t border-slate-100">
        {{ $orders->links('vendor.pagination.admin-mobile', ['itemLabel' => 'order']) }}
    </div>

    @if ($orders->hasPages())
        <div class="hidden md:block p-4 border-t border-slate-100">
            {{ $orders->links() }}
        </div>
    @endif
</x-admin.card>
