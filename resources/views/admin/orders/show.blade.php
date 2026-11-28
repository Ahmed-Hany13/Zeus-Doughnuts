<x-admin-layout :title="'Order #' . $order->order_number" pretitle="Order Details">
    <x-slot:actions>
        <a href="{{ route('admin.orders.index') }}" class="admin-btn-secondary text-xs">
            &larr; Back to Orders
        </a>
    </x-slot:actions>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Line Items and Totals (2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Order Items Card -->
            <x-admin.card title="Order Items" pretitle="{{ $order->details->sum('quantity') }} items in this order" noPadding="true">
                <x-admin.table :headers="['Product', 'Unit Price', 'Quantity', 'Line Total']">
                    @foreach ($order->details as $item)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    @if ($item->product)
                                        <img
                                            src="{{ asset($item->product->image) }}"
                                            alt="{{ $item->product_name }}"
                                            class="w-10 h-10 object-contain rounded-lg bg-slate-50 border border-slate-100 shrink-0"
                                        >
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400 shrink-0">
                                            <x-admin.icon name="donut" class="w-5 h-5" />
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-semibold text-slate-800">{{ $item->product_name }}</div>
                                        @if ($item->selections->isNotEmpty())
                                            <span class="inline-block mt-0.5 px-2 py-0.2 text-[10px] font-bold rounded bg-purple-50 text-purple-700 border border-purple-200">
                                                Custom Box ({{ $item->selections->sum('quantity') }} items)
                                            </span>
                                            <ul class="mt-1 space-y-0.5 text-[11px] text-slate-600">
                                                @foreach ($item->selections as $selection)
                                                    <li>&bull; {{ $selection->quantity }}&times; {{ $selection->product_name }}</li>
                                                @endforeach
                                            </ul>
                                        @elseif ($item->product && $item->product->isBox())
                                            <span class="inline-block mt-0.5 px-2 py-0.2 text-[10px] font-bold rounded bg-amber-50 text-amber-700 border border-amber-200">
                                                Curated Box ({{ $item->product->items->sum('pivot.quantity') }} doughnuts)
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-slate-600 font-medium">
                                {{ format_currency($item->unit_price) }}
                            </td>
                            <td class="font-bold text-slate-800">
                                &times; {{ $item->quantity }}
                            </td>
                            <td class="font-bold text-slate-900">
                                {{ format_currency($item->line_total) }}
                            </td>
                        </tr>
                    @endforeach
                </x-admin.table>

                <!-- Order Totals Summary -->
                <div class="p-5 bg-slate-50/60 border-t border-slate-100">
                    <div class="max-w-xs ml-auto space-y-2 text-xs">
                        <div class="flex justify-between text-slate-500 font-medium">
                            <span>Subtotal:</span>
                            <span class="text-slate-800 font-semibold">{{ format_currency($order->subtotal) }}</span>
                        </div>

                        @if ($order->discount_amount > 0)
                            <div class="flex justify-between text-rose-600 font-medium">
                                <span class="flex items-center gap-1">
                                    <span>Discount:</span>
                                    @if ($order->coupon)
                                        <span class="px-1.5 py-0.2 rounded bg-rose-100 text-[10px] font-bold uppercase">{{ $order->coupon->code }}</span>
                                    @endif
                                </span>
                                <span class="font-semibold">- {{ format_currency($order->discount_amount) }}</span>
                            </div>
                        @endif

                        <div class="pt-2 border-t border-slate-200 flex justify-between text-sm font-bold text-slate-900">
                            <span>Total Amount:</span>
                            <span class="text-rose-600 font-extrabold text-base">{{ format_currency($order->total) }}</span>
                        </div>
                    </div>
                </div>
            </x-admin.card>

            <!-- Customer Notes Card (if present) -->
            @if ($order->notes)
                <x-admin.card title="Customer Order Notes" pretitle="Instructions from buyer">
                    <div class="p-3 bg-amber-50/70 border border-amber-200/80 rounded-xl text-xs text-amber-900">
                        {{ $order->notes }}
                    </div>
                </x-admin.card>
            @endif
        </div>

        <!-- Right: Status Control & Customer/Fulfillment Details (1 col) -->
        <div class="space-y-6">
            <!-- Order Status Management Card -->
            <x-admin.card title="Order Status" pretitle="Workflow Management">
                @php
                    $statusColors = [
                        'pending' => 'warning',
                        'confirmed' => 'info',
                        'out_for_delivery' => 'purple',
                        'ready_for_pickup' => 'purple',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                    ];
                    $badgeColor = $statusColors[$order->status] ?? 'slate';
                @endphp

                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <span class="text-xs font-medium text-slate-500">Current Status:</span>
                    <x-admin.badge :color="$badgeColor" dot="true" size="lg">
                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                    </x-admin.badge>
                </div>

                @if (!empty($allowedNextStatuses))
                    <form method="POST" action="{{ route('admin.orders.update-status', $order) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')

                        <x-admin.select name="status" label="Transition To:" required="true">
                            <option value="">Select next status...</option>
                            @foreach ($allowedNextStatuses as $next)
                                <option value="{{ $next }}">
                                    {{ ucfirst(str_replace('_', ' ', $next)) }}
                                    @if ($next === 'cancelled') (Restores Inventory) @endif
                                </option>
                            @endforeach
                        </x-admin.select>

                        <button
                            type="submit"
                            class="w-full admin-btn-primary py-2 text-xs font-semibold"
                            onclick="if(this.form.status.value === 'cancelled') return confirm('Cancelling this order will restore deducted stock. Are you sure?');"
                        >
                            Update Status
                        </button>
                    </form>
                @else
                    <div class="mt-4 p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-500 text-center">
                        This order is in terminal state <strong class="text-slate-700 capitalize">{{ $order->status }}</strong>. No further status transitions allowed.
                    </div>
                @endif

                <!-- Payment Status Control -->
                <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-semibold text-slate-400 uppercase">Payment Status</div>
                        <div class="mt-0.5">
                            <x-admin.badge :color="$order->payment_status === 'paid' ? 'success' : 'danger'" dot="true">
                                {{ ucfirst($order->payment_status) }} ({{ strtoupper($order->payment_method) }})
                            </x-admin.badge>
                        </div>
                    </div>

                    @if ($order->payment_status !== 'paid')
                        <form method="POST" action="{{ route('admin.orders.mark-paid', $order) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="admin-btn-success py-1 px-3 text-xs font-semibold">
                                Mark as Paid
                            </button>
                        </form>
                    @endif
                </div>
            </x-admin.card>

            <!-- Customer & Contact Card -->
            <x-admin.card title="Customer Details" pretitle="Contact Information">
                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Name:</span>
                        <span class="font-bold text-slate-800 text-sm">{{ $order->customer_name }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block text-[11px]">Phone:</span>
                        <a href="tel:{{ $order->customer_phone }}" class="font-semibold text-rose-600 hover:underline">
                            {{ $order->customer_phone }}
                        </a>
                    </div>

                    @if (auth()->user()?->isAdmin())
                        <div>
                            <span class="text-slate-400 block text-[11px]">Email:</span>
                            <a href="mailto:{{ $order->customer_email }}" class="font-semibold text-slate-700 hover:underline">
                                {{ $order->customer_email }}
                            </a>
                        </div>

                        @if ($order->user)
                            <div class="pt-2 border-t border-slate-100">
                                <span class="text-slate-400 block text-[11px]">Registered Account:</span>
                                <a href="{{ route('admin.customers.show', $order->user) }}" class="inline-flex items-center gap-1 font-semibold text-rose-600 hover:underline mt-0.5">
                                    <span>{{ $order->user->name }}</span>
                                    <x-admin.icon name="external-link" class="w-3.5 h-3.5" />
                                </a>
                            </div>
                        @else
                            <div class="pt-2 border-t border-slate-100">
                                <span class="text-slate-400 block text-[11px]">Account Type:</span>
                                <span class="font-medium text-slate-500">Guest Order</span>
                            </div>
                        @endif
                    @endif
                </div>
            </x-admin.card>

            <!-- Fulfillment Details Card -->
            <x-admin.card title="Fulfillment Details" pretitle="{{ ucfirst($order->fulfillment_type) }}">
                <div class="space-y-3 text-xs">
                    <div class="flex items-center gap-2">
                        <x-admin.badge :color="$order->fulfillment_type === 'delivery' ? 'sky' : 'amber'">
                            <x-admin.icon :name="$order->fulfillment_type === 'delivery' ? 'truck' : 'shopping-bag'" class="w-3.5 h-3.5" />
                            {{ ucfirst($order->fulfillment_type) }}
                        </x-admin.badge>
                    </div>

                    @if ($order->fulfillment_type === 'delivery')
                        <div>
                            <span class="text-slate-400 block text-[11px]">Delivery City:</span>
                            <span class="font-semibold text-slate-800">{{ $order->delivery_city }}</span>
                        </div>

                        <div>
                            <span class="text-slate-400 block text-[11px]">Street Address:</span>
                            <span class="font-semibold text-slate-800">{{ $order->delivery_address }}</span>
                        </div>

                        @if ($order->delivery_notes)
                            <div>
                                <span class="text-slate-400 block text-[11px]">Delivery Notes:</span>
                                <span class="text-slate-600 italic">{{ $order->delivery_notes }}</span>
                            </div>
                        @endif
                    @else
                        <div class="p-3 bg-slate-50 rounded-lg text-slate-600 text-xs">
                            Customer will pick up at Zeus Donuts store counter.
                        </div>
                    @endif
                </div>
            </x-admin.card>
        </div>
    </div>
</x-admin-layout>
