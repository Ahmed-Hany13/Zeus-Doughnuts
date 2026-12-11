@php
    $isAdmin = auth()->user()?->isAdmin() ?? false;
@endphp
<aside
    class="w-64 bg-white border-r border-slate-200/80 flex flex-col shrink-0 fixed inset-y-0 left-0 z-40 transition-transform duration-200 lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
>
    <!-- Brand / Logo -->
    <div class="h-16 px-6 border-b border-slate-100 flex items-center justify-between shrink-0">
        <a href="{{ $isAdmin ? route('admin.dashboard') : route('admin.orders.index') }}" class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-rose-600 to-amber-500 flex items-center justify-center text-white shadow-sm shadow-rose-500/20">
                <x-admin.icon name="donut" class="w-5 h-5" />
            </div>
            <div>
                <span class="font-extrabold text-base tracking-tight text-slate-800">ZEUS</span>
                <span class="text-xs font-semibold uppercase tracking-wider text-rose-600 ml-1">{{ $isAdmin ? 'Admin' : 'Cashier' }}</span>
            </div>
        </a>
        <button
            type="button"
            class="lg:hidden min-h-[44px] min-w-[44px] flex items-center justify-center text-slate-400 hover:text-slate-600 p-1"
            @click="sidebarOpen = false"
            aria-label="Close navigation"
        >
            <x-admin.icon name="x" class="w-5 h-5" />
        </button>
    </div>

    <!-- Navigation Menu -->
    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto" @click="if ($event.target.closest('a')) sidebarOpen = false">
        <div class="px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Main</div>

        <!-- Dashboard (Admin only) -->
        @if ($isAdmin)
            <a
                href="{{ route('admin.dashboard') }}"
                class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-rose-50 text-rose-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >
                <x-admin.icon name="dashboard" class="w-5 h-5 {{ request()->routeIs('admin.dashboard') ? 'text-rose-600' : 'text-slate-400' }}" />
                <span>Dashboard</span>
            </a>
        @endif

        <!-- Orders -->
        <a
            href="{{ route('admin.orders.index') }}"
            class="flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('admin.orders.*') ? 'bg-rose-50 text-rose-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
        >
            <div class="flex items-center gap-3">
                <x-admin.icon name="shopping-bag" class="w-5 h-5 {{ request()->routeIs('admin.orders.*') ? 'text-rose-600' : 'text-slate-400' }}" />
                <span>Orders</span>
            </div>
            @php
                $pendingOrdersCount = \Illuminate\Support\Facades\Cache::remember(
                    'admin.pending_orders_count',
                    30,
                    fn () => \App\Models\Order::where('status', 'pending')->count()
                );
            @endphp
            <span
                id="pending-orders-count"
                class="px-2 py-0.5 text-xs font-bold rounded-full bg-amber-100 text-amber-800 {{ $pendingOrdersCount > 0 ? '' : 'hidden' }}"
            >{{ $pendingOrdersCount }}</span>
        </a>

        <!-- Products -->
        <a
            href="{{ route('admin.products.index') }}"
            class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('admin.products.*') ? 'bg-rose-50 text-rose-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
        >
            <x-admin.icon name="donut" class="w-5 h-5 {{ request()->routeIs('admin.products.*') ? 'text-rose-600' : 'text-slate-400' }}" />
            <span>Products</span>
        </a>

        @if ($isAdmin)
            <!-- Homepage -->
            <a
                href="{{ route('admin.hero.edit') }}"
                class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('admin.hero*') ? 'bg-rose-50 text-rose-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >
                <x-admin.icon name="home" class="w-5 h-5 {{ request()->routeIs('admin.hero*') ? 'text-rose-600' : 'text-slate-400' }}" />
                <span>Homepage</span>
            </a>

            <!-- Coupons -->
            <a
                href="{{ route('admin.coupons.index') }}"
                class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('admin.coupons.*') ? 'bg-rose-50 text-rose-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >
                <x-admin.icon name="ticket" class="w-5 h-5 {{ request()->routeIs('admin.coupons.*') ? 'text-rose-600' : 'text-slate-400' }}" />
                <span>Coupons</span>
            </a>

            <div class="px-3 pt-4 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Community</div>

            <!-- Customers -->
            <a
                href="{{ route('admin.customers.index') }}"
                class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('admin.customers.*') ? 'bg-rose-50 text-rose-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >
                <x-admin.icon name="customers" class="w-5 h-5 {{ request()->routeIs('admin.customers.*') ? 'text-rose-600' : 'text-slate-400' }}" />
                <span>Customers</span>
            </a>

            <!-- Reviews -->
            <a
                href="{{ route('admin.reviews.index') }}"
                class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('admin.reviews.*') ? 'bg-rose-50 text-rose-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >
                <x-admin.icon name="star" class="w-5 h-5 {{ request()->routeIs('admin.reviews.*') ? 'text-rose-600' : 'text-slate-400' }}" />
                <span>Reviews</span>
            </a>

            <div class="px-3 pt-4 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Security</div>

            <!-- Staff -->
            <a
                href="{{ route('admin.staff.index') }}"
                class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('admin.staff.*') ? 'bg-rose-50 text-rose-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >
                <x-admin.icon name="customers" class="w-5 h-5 {{ request()->routeIs('admin.staff.*') ? 'text-rose-600' : 'text-slate-400' }}" />
                <span>Staff</span>
            </a>

            <!-- Audit Logs -->
            <a
                href="{{ route('admin.audit-logs.index') }}"
                class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('admin.audit-logs.*') ? 'bg-rose-50 text-rose-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >
                <x-admin.icon name="shield" class="w-5 h-5 {{ request()->routeIs('admin.audit-logs.*') ? 'text-rose-600' : 'text-slate-400' }}" />
                <span>Audit Logs</span>
            </a>
        @endif
    </nav>

    <!-- Bottom Actions / Quick links -->
    <div class="p-3 border-t border-slate-100 space-y-1" @click="if ($event.target.closest('a')) sidebarOpen = false">
        <a
            href="{{ route('home') }}"
            target="_blank"
            class="flex items-center justify-between px-3 py-2 text-xs font-semibold text-slate-500 rounded-lg hover:bg-slate-50 hover:text-slate-700 transition-colors"
        >
            <span class="flex items-center gap-2">
                <x-admin.icon name="external-link" class="w-4 h-4 text-slate-400" />
                <span>View User Interface</span>
            </span>
            <span class="text-[10px] bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded">Live</span>
        </a>

        <!-- Current User Info -->
        <div class="pt-2 border-t border-slate-100 flex items-center justify-between px-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-full bg-rose-100 text-rose-700 font-bold flex items-center justify-center text-xs shrink-0">
                    {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                </div>
                <div class="min-w-0 truncate">
                    <p class="text-xs font-semibold text-slate-800 truncate">{{ auth()->user()->name ?? 'Admin' }}</p>
                    <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->email ?? '' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    title="Log Out"
                    class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 transition-colors"
                >
                    <x-admin.icon name="logout" class="w-4 h-4" />
                </button>
            </form>
        </div>
    </div>
</aside>
