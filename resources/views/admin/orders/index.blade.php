<x-admin-layout title="Orders" pretitle="Order Management">
    <x-slot:actions>
        <div
            data-refresh-seconds="180"
            x-data="{
                refreshInterval: 0,
                refreshTimeout: null,
                nextRefreshAt: 0,
                updatedAt: '{{ $updatedAt }}',
                refreshing: false,
                destroyed: false,
                visibilityHandler: null,
                init() {
                    this.refreshInterval = Number(this.$el.dataset.refreshSeconds) * 1000;
                    this.nextRefreshAt = Date.now() + this.refreshInterval;
                    this.visibilityHandler = () => {
                        if (document.visibilityState === 'hidden') {
                            this.clearRefreshTimeout();
                        } else if (Date.now() >= this.nextRefreshAt) {
                            this.refresh();
                        } else {
                            this.scheduleRefresh();
                        }
                    };
                    document.addEventListener('visibilitychange', this.visibilityHandler);
                    this.scheduleRefresh();
                },
                clearRefreshTimeout() {
                    if (this.refreshTimeout !== null) {
                        window.clearTimeout(this.refreshTimeout);
                        this.refreshTimeout = null;
                    }
                },
                scheduleRefresh() {
                    this.clearRefreshTimeout();
                    if (this.destroyed || document.visibilityState === 'hidden') return;
                    const delay = Math.max(0, this.nextRefreshAt - Date.now());
                    this.refreshTimeout = window.setTimeout(() => this.refresh(), delay);
                },
                async refresh() {
                    if (this.destroyed || this.refreshing || document.visibilityState === 'hidden') return;
                    this.refreshing = true;
                    try {
                        const response = await window.axios.get(window.location.href, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = response.data;
                        if (this.destroyed || !data || typeof data.html !== 'string') return;

                        const table = document.getElementById('orders-table-container');
                        const total = document.getElementById('orders-total-count');
                        const pending = document.getElementById('pending-orders-count');
                        const pendingCount = Number(data.pending_count);
                        const orderTotal = Number(data.total);

                        if (!table || !total || !pending) return;

                        table.innerHTML = data.html;
                        if (Number.isFinite(orderTotal)) {
                            total.textContent = `Total ${orderTotal} ${orderTotal === 1 ? 'order' : 'orders'}`;
                        }
                        if (Number.isFinite(pendingCount)) {
                            pending.textContent = pendingCount;
                            pending.classList.toggle('hidden', pendingCount < 1);
                        }
                        if (typeof data.updated_at === 'string') this.updatedAt = data.updated_at;
                        this.nextRefreshAt = Date.now() + this.refreshInterval;
                    } catch (error) {
                    } finally {
                        this.refreshing = false;
                        if (!this.destroyed) {
                            if (this.nextRefreshAt <= Date.now()) {
                                this.nextRefreshAt = Date.now() + this.refreshInterval;
                            }
                            this.scheduleRefresh();
                        }
                    }
                },
                destroy() {
                    this.destroyed = true;
                    this.clearRefreshTimeout();
                    document.removeEventListener('visibilitychange', this.visibilityHandler);
                }
            }"
            class="flex flex-col sm:flex-row sm:items-center justify-end gap-3"
        >
            <span id="orders-total-count" class="text-xs text-slate-500 font-medium">
                Total {{ $orders->total() }} {{ Str::plural('order', $orders->total()) }}
            </span>
            <div class="flex items-center justify-end gap-3">
                <span class="text-[11px] text-slate-400 whitespace-nowrap" aria-live="polite">
                    Updated at <span x-text="updatedAt">{{ $updatedAt }}</span>
                </span>
                <button
                    type="button"
                    @click="refresh()"
                    :disabled="refreshing"
                    class="text-xs font-semibold text-slate-600 hover:text-rose-600 disabled:opacity-50 whitespace-nowrap"
                >
                    Refresh now
                </button>
            </div>
        </div>
    </x-slot:actions>

    <!-- Filter & Search Bar -->
    @php
        $activeOrderFilters = collect([$currentStatus, $currentFulfillment, $currentPaymentStatus])->filter()->count();
    @endphp
    <x-admin.card noPadding="true">
        <!-- Mobile Collapsible Filters -->
        <form
            method="GET"
            action="{{ route('admin.orders.index') }}"
            x-data="{ filtersOpen: {{ $activeOrderFilters > 0 ? 'true' : 'false' }} }"
            class="md:hidden p-3 space-y-3"
        >
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Order #, customer name, phone..."
                        class="w-full min-h-[44px] pl-9 pr-3 py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                    />
                    <x-admin.icon name="search" class="w-4 h-4 text-slate-400 absolute left-2.5 top-3.5" />
                </div>
                <button
                    type="button"
                    @click="filtersOpen = !filtersOpen"
                    class="admin-btn-secondary min-h-[44px] px-3 text-xs shrink-0 gap-1.5"
                >
                    <span>Filters</span>
                    @if ($activeOrderFilters > 0)
                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-rose-600 text-white">
                            {{ $activeOrderFilters }}
                        </span>
                    @endif
                </button>
            </div>

            <div x-show="filtersOpen" x-cloak class="space-y-3 pt-1">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Status</label>
                        <select name="status" class="w-full min-h-[44px] py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                            <option value="">All Statuses</option>
                            @foreach (['pending', 'confirmed', 'out_for_delivery', 'ready_for_pickup', 'completed', 'cancelled'] as $st)
                                <option value="{{ $st }}" {{ $currentStatus === $st ? 'selected' : '' }}>
                                    {{ ucfirst(str_replace('_', ' ', $st)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Fulfillment</label>
                        <select name="fulfillment_type" class="w-full min-h-[44px] py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                            <option value="">All Types</option>
                            <option value="delivery" {{ $currentFulfillment === 'delivery' ? 'selected' : '' }}>Delivery</option>
                            <option value="pickup" {{ $currentFulfillment === 'pickup' ? 'selected' : '' }}>Pickup</option>
                        </select>
                    </div>

                    <div class="col-span-2">
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Payment</label>
                        <select name="payment_status" class="w-full min-h-[44px] py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                            <option value="">All</option>
                            <option value="unpaid" {{ $currentPaymentStatus === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                            <option value="paid" {{ $currentPaymentStatus === 'paid' ? 'selected' : '' }}>Paid</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="w-full admin-btn-primary min-h-[44px] justify-center text-xs">
                    Filter
                </button>

                @if ($search || $activeOrderFilters > 0)
                    <a href="{{ route('admin.orders.index') }}" class="block text-center text-xs font-semibold text-slate-500 hover:text-rose-600 py-2">
                        Clear
                    </a>
                @endif
            </div>
        </form>

        <!-- Desktop & Tablet Filter Form -->
        <form method="GET" action="{{ route('admin.orders.index') }}" class="hidden md:grid p-4 grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Search</label>
                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Order #, customer name, phone..."
                        class="w-full pl-9 pr-3 py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                    />
                    <x-admin.icon name="search" class="w-4 h-4 text-slate-400 absolute left-2.5 top-2" />
                </div>
            </div>

            <!-- Status filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                    <option value="">All Statuses</option>
                    @foreach (['pending', 'confirmed', 'out_for_delivery', 'ready_for_pickup', 'completed', 'cancelled'] as $st)
                        <option value="{{ $st }}" {{ $currentStatus === $st ? 'selected' : '' }}>
                            {{ ucfirst(str_replace('_', ' ', $st)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Fulfillment filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Fulfillment</label>
                <select name="fulfillment_type" class="w-full py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                    <option value="">All Types</option>
                    <option value="delivery" {{ $currentFulfillment === 'delivery' ? 'selected' : '' }}>Delivery</option>
                    <option value="pickup" {{ $currentFulfillment === 'pickup' ? 'selected' : '' }}>Pickup</option>
                </select>
            </div>

            <!-- Payment status filter & action buttons -->
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Payment</label>
                    <select name="payment_status" class="w-full py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                        <option value="">All</option>
                        <option value="unpaid" {{ $currentPaymentStatus === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="paid" {{ $currentPaymentStatus === 'paid' ? 'selected' : '' }}>Paid</option>
                    </select>
                </div>
                <button type="submit" class="admin-btn-primary py-1.5 px-3 text-xs shrink-0">
                    Filter
                </button>
                @if ($search || $currentStatus || $currentFulfillment || $currentPaymentStatus)
                    <a href="{{ route('admin.orders.index') }}" class="admin-btn-secondary py-1.5 px-2 text-xs shrink-0" title="Reset filters">
                        <x-admin.icon name="refresh" class="w-3.5 h-3.5" />
                    </a>
                @endif
            </div>
        </form>
    </x-admin.card>

    <div id="orders-table-container">
        @include('admin.orders._table', ['orders' => $orders])
    </div>
</x-admin-layout>
