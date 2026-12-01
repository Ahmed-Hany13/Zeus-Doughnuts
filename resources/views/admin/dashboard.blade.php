<x-admin-layout title="Dashboard" pretitle="Overview">
    <x-slot:actions>
        <div class="flex md:inline-flex w-full md:w-auto rounded-lg border border-slate-200 bg-white p-1 text-xs shadow-xs">
            <a
                href="{{ route('admin.dashboard', ['days' => 7]) }}"
                class="flex-1 md:flex-initial text-center px-3 py-2 md:py-1 font-semibold rounded-md transition-colors {{ $chartDays === 7 ? 'bg-rose-50 text-rose-600' : 'text-slate-500 hover:text-slate-800' }}"
            >
                Last 7 Days
            </a>
            <a
                href="{{ route('admin.dashboard', ['days' => 30]) }}"
                class="flex-1 md:flex-initial text-center px-3 py-2 md:py-1 font-semibold rounded-md transition-colors {{ $chartDays === 30 ? 'bg-rose-50 text-rose-600' : 'text-slate-500 hover:text-slate-800' }}"
            >
                Last 30 Days
            </a>
        </div>
    </x-slot:actions>

    <!-- Metrics Stat Cards Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        <!-- Total Revenue -->
        <x-admin.stat-card
            title="Total Revenue"
            :value="format_currency($totalRevenue)"
            pretitle="Sales"
            icon="credit-card"
            color="emerald"
            :subtitle="'Today: ' . format_currency($todayRevenue)"
        />

        <!-- Orders -->
        <x-admin.stat-card
            title="Total Orders"
            :value="number_format($totalOrdersCount)"
            pretitle="Fulfillment"
            icon="shopping-bag"
            color="rose"
            :subtitle="'Today: ' . $todayOrdersCount . ' orders'"
        />

        <!-- Pending Orders -->
        <x-admin.stat-card
            title="Pending Orders"
            :value="number_format($pendingOrdersCount)"
            pretitle="Requires Action"
            icon="clock"
            color="amber"
            :subtitle="$pendingOrdersCount > 0 ? 'Awaiting confirmation' : 'All caught up!'"
        />

        <!-- Low Stock Items -->
        @php
            $lowStockThreshold = (int) config('shop.low_stock_threshold', 5);
        @endphp
        <x-admin.stat-card
            title="Low Stock Alert"
            :value="number_format($lowStockProducts->count())"
            pretitle="Inventory"
            icon="donut"
            color="{{ $lowStockProducts->count() > 0 ? 'rose' : 'slate' }}"
            :subtitle="$lowStockProducts->count() > 0 ? 'Products at or below ' . $lowStockThreshold . ' units' : 'Inventory levels healthy'"
        />
    </div>

    <!-- Interactive Sales Chart -->
    <x-admin.card title="Revenue & Orders Trend" pretitle="Performance (Last {{ $chartDays }} Days)">
        <div
            x-data="{
                labels: @js($chartLabels),
                revenues: @js($chartRevenues),
                counts: @js($chartOrderCounts),
                maxRevenue: {{ $chartMaxRevenue > 0 ? $chartMaxRevenue : 1 }},
                activeIdx: null,
                get activeLabel() { return this.activeIdx !== null ? this.labels[this.activeIdx] : null; },
                get activeRevenue() { return this.activeIdx !== null ? this.revenues[this.activeIdx].toFixed(2) + ' EGP' : null; },
                get activeCount() { return this.activeIdx !== null ? this.counts[this.activeIdx] + ' orders' : null; },
            }"
            class="space-y-4"
        >
            <!-- Chart Header / Tooltip Display -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs">
                <div class="flex items-center gap-4 text-slate-500">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-rose-500"></span>
                        <span class="font-medium text-slate-700">Daily Revenue</span>
                    </div>
                </div>

                <div class="min-h-6 flex items-center">
                    <template x-if="activeIdx !== null">
                        <div class="flex items-center gap-2 bg-slate-800 text-white px-2.5 py-1 rounded-md text-xs shadow-sm">
                            <span class="font-bold" x-text="activeLabel"></span>:
                            <span class="text-rose-300 font-semibold" x-text="activeRevenue"></span>
                            <span class="text-slate-400">|</span>
                            <span class="text-emerald-300" x-text="activeCount"></span>
                        </div>
                    </template>
                    <template x-if="activeIdx === null">
                        <span class="text-slate-400 text-xs italic">Hover over any bar to inspect daily sales</span>
                    </template>
                </div>
            </div>

            <!-- SVG Bar / Area Chart Container -->
            <div class="h-48 md:h-64 w-full flex items-end gap-0.5 sm:gap-2 pt-6 pb-2 border-b border-slate-100 overflow-hidden">
                <template x-for="(revenue, idx) in revenues" :key="idx">
                    <div
                        class="flex-1 min-w-0 h-full flex flex-col justify-end items-center group relative cursor-pointer"
                        @mouseenter="activeIdx = idx"
                        @mouseleave="activeIdx = null"
                    >
                        <!-- Bar -->
                        <div
                            class="w-full rounded-t-sm transition-all duration-150"
                            :class="activeIdx === idx ? 'bg-rose-600 shadow-md scale-y-105' : 'bg-rose-400/80 hover:bg-rose-500'"
                            :style="`height: ${Math.max((revenue / maxRevenue) * 100, 3)}%`"
                        ></div>
                    </div>
                </template>
            </div>

            <!-- X-Axis Labels (sparse) -->
            <div class="flex justify-between text-[11px] font-medium text-slate-400 px-1">
                <span>{{ $chartLabels[0] ?? '' }}</span>
                <span>{{ $chartLabels[intdiv(count($chartLabels), 2)] ?? '' }}</span>
                <span>{{ $chartLabels[count($chartLabels) - 1] ?? '' }}</span>
            </div>
        </div>
    </x-admin.card>

    <!-- Bottom Split: Recent Orders and Low-Stock Alert Table -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Orders (2 cols) -->
        <div class="lg:col-span-2">
            <x-admin.card title="Recent Orders" pretitle="Latest Activity" noPadding="true">
                <x-slot:actions>
                    <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-rose-600 hover:text-rose-700">
                        View All Orders &rarr;
                    </a>
                </x-slot:actions>

                <div class="hidden md:block">
                    <x-admin.table :headers="['Order', 'Customer', ['label' => 'Items', 'class' => 'hidden lg:table-cell'], 'Total', 'Status', 'Action']">
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td class="font-semibold text-slate-900">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="hover:text-rose-600 transition-colors">
                                        #{{ $order->order_number }}
                                    </a>
                                    <div class="text-[11px] text-slate-400 font-normal">{{ $order->created_at->diffForHumans() }}</div>
                                </td>
                                <td>
                                    <div class="font-medium text-slate-800">{{ $order->customer_name }}</div>
                                    <div class="text-xs text-slate-400">{{ $order->customer_phone }}</div>
                                </td>
                                <td class="hidden lg:table-cell">
                                    <span class="font-medium text-slate-700">{{ $order->details->sum('quantity') }} items</span>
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
                                        $badgeColor = $statusColors[$order->status] ?? 'slate';
                                    @endphp
                                    <x-admin.badge :color="$badgeColor" dot="true">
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
                                <td colspan="6" class="px-5 py-8 text-center text-slate-400 text-xs">
                                    No recent orders found.
                                </td>
                            </tr>
                        @endforelse
                    </x-admin.table>
                </div>

                <!-- Mobile Card List -->
                <div class="md:hidden p-3 flex flex-col gap-3">
                    @forelse ($recentOrders as $order)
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
                        <x-admin.mobile-card>
                            <x-slot:header>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="text-sm font-bold text-slate-900 hover:text-rose-600">
                                        #{{ $order->order_number }}
                                    </a>
                                    <div class="text-[11px] text-slate-400">{{ $order->created_at->diffForHumans() }}</div>
                                </div>
                                <x-admin.badge :color="$badgeColor" dot="true">
                                    {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                </x-admin.badge>
                            </x-slot:header>

                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-800 truncate">{{ $order->customer_name }}</div>
                                    <div class="text-slate-400">{{ $order->customer_phone }}</div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-sm font-bold text-slate-900">{{ format_currency($order->total) }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $order->details->sum('quantity') }} items</div>
                                </div>
                            </div>

                            <x-slot:actions>
                                <a href="{{ route('admin.orders.show', $order) }}" class="admin-btn-secondary w-full justify-center min-h-[44px] text-xs">
                                    <x-admin.icon name="eye" class="w-4 h-4" />
                                    <span>View</span>
                                </a>
                            </x-slot:actions>
                        </x-admin.mobile-card>
                    @empty
                        <div class="py-8 text-center text-slate-400 text-xs">
                            No recent orders found.
                        </div>
                    @endforelse
                </div>
            </x-admin.card>
        </div>

        <!-- Low Stock Alerts (1 col) -->
        <div class="lg:col-span-1">
            <x-admin.card title="Low Stock Products" pretitle="Inventory Warning" noPadding="true">
                <x-slot:actions>
                    <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-rose-600 hover:text-rose-700">
                        Manage Products &rarr;
                    </a>
                </x-slot:actions>

                <div class="divide-y divide-slate-100">
                    @forelse ($lowStockProducts as $prod)
                        <div class="p-4 flex items-center justify-between gap-3 hover:bg-slate-50/50 transition-colors">
                            <div class="flex items-center gap-3 min-w-0">
                                <img
                                    src="{{ asset($prod->image) }}"
                                    alt="{{ $prod->name }}"
                                    class="w-10 h-10 object-contain rounded-lg bg-slate-50 border border-slate-100 shrink-0"
                                >
                                <div class="min-w-0">
                                    <h4 class="text-xs font-semibold text-slate-800 truncate">{{ $prod->name }}</h4>
                                    <p class="text-[11px] text-slate-400">{{ \App\Support\ProductCategories::label($prod->category) }}</p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="px-2 py-0.5 text-xs font-bold rounded-md {{ $prod->stock == 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $prod->stock }} left
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-slate-400">
                            <x-admin.icon name="check" class="w-8 h-8 text-emerald-400 mx-auto mb-2" />
                            All active inventory levels are above {{ (int) config('shop.low_stock_threshold', 5) }} units.
                        </div>
                    @endforelse
                </div>
            </x-admin.card>
        </div>
    </div>
</x-admin-layout>
