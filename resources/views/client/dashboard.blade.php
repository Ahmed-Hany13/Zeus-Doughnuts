@component('layouts.storefront')
    @slot('title')
        Client Dashboard — Zeus Doughnuts
    @endslot

    <div class="px-4 sm:px-8 lg:px-14 py-10 max-w-7xl mx-auto space-y-10">

        <!-- Welcome Card -->
        <div class="bg-gradient-to-r from-zeus-pink via-zeus-orange to-zeus-pink p-8 sm:p-10 rounded-3xl text-white shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div class="space-y-2">
                <span class="text-xs font-black uppercase tracking-wider text-amber-200">CUSTOMER PORTAL</span>
                <h1 class="font-display font-black text-3xl sm:text-4xl">
                    Welcome back, {{ $user->name }}!
                </h1>
                <p class="text-xs sm:text-sm text-white/80 font-medium">
                    Track your fresh orders, manage saved delivery addresses, and re-order your favorite Olympian flavors.
                </p>
            </div>
            <a href="{{ route('home') }}" class="inline-block bg-white text-zeus-chocolate font-black text-xs uppercase px-6 py-3 rounded-full shadow-md hover:bg-amber-50 transition-all shrink-0 text-center">
                Order More Doughnuts
            </a>
        </div>

        <!-- Quick Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-amber-50 text-zeus-orange flex items-center justify-center text-2xl font-black shrink-0">
                    📦
                </div>
                <div>
                    <span class="text-xs text-gray-400 font-bold">Total Orders</span>
                    <h3 class="font-display font-black text-2xl text-zeus-chocolate">{{ $totalOrders }}</h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-zeus-pink-light text-zeus-pink flex items-center justify-center text-2xl font-black shrink-0">
                    ✅
                </div>
                <div>
                    <span class="text-xs text-gray-400 font-bold">Active Orders</span>
                    <h3 class="font-display font-black text-2xl text-zeus-chocolate">{{ $activeOrdersCount }}</h3>
                </div>
            </div>

            {{-- <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl font-black shrink-0">
                    💵
                </div>
                <div>
                    <span class="text-xs text-gray-400 font-bold">Total Doughnut Feasts</span>
                    <h3 class="font-display font-black text-2xl text-zeus-chocolate">E£{{ number_format($totalSpent, 2) }}</h3>
                </div>
            </div> --}}
        </div>

        <!-- Recent Orders Section -->
        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-amber-100 shadow-sm space-y-6">
            <div class="flex items-center justify-between border-b border-amber-100 pb-4">
                <h3 class="font-display font-black text-xl text-zeus-chocolate">
                    Recent Orders
                </h3>
                @if($totalOrders > 5)
                    <a href="{{ route('client.orders') }}" class="text-xs font-bold text-zeus-pink hover:underline">
                        View All Orders ({{ $totalOrders }}) →
                    </a>
                @endif
            </div>

            @if($recentOrders->isNotEmpty())
                <div class="space-y-4">
                    @foreach($recentOrders as $order)
                        <div class="bg-amber-50/50 p-5 rounded-2xl border border-amber-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-3 mb-1">
                                    <span class="font-black text-sm text-zeus-chocolate">{{ $order->order_number }}</span>
                                    <span class="text-[10px] uppercase font-black px-2.5 py-0.5 rounded-full {{ $order->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-zeus-yellow text-zeus-chocolate' }}">
                                        {{ str_replace('_', ' ', $order->status) }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 font-medium">
                                    {{ $order->created_at->format('M d, Y • h:i A') }} • {{ $order->details->count() }} line items
                                </p>
                            </div>

                            <div class="flex items-center justify-between md:justify-end gap-6">
                                <span class="font-black text-lg text-zeus-pink">
                                    E£{{ number_format($order->total, 2) }}
                                </span>
                                <a href="{{ route('orders.show', $order->order_number) }}"
                                   class="px-4 py-2 bg-white hover:bg-amber-100 text-zeus-chocolate border border-amber-200 text-xs font-bold rounded-xl transition-colors">
                                    View Receipt & Tracking
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-12 space-y-2">
                    <p class="text-3xl">🍩</p>
                    <p class="font-bold text-gray-600 text-sm">No orders yet.</p>
                    <p class="text-xs text-gray-400">Your future doughnut cravings will appear here!</p>
                </div>
            @endif
        </div>

        <!-- Saved Addresses Management -->
        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-amber-100 shadow-sm space-y-6">
            <div class="flex items-center justify-between border-b border-amber-100 pb-4">
                <h3 class="font-display font-black text-xl text-zeus-chocolate">
                    Saved Delivery Addresses
                </h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($addresses as $addr)
                    <div class="p-5 rounded-2xl border border-amber-200/80 bg-amber-50/40 space-y-2 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-black text-sm text-zeus-chocolate">{{ $addr->label }}</span>
                                @if($addr->is_default)
                                    <span class="text-[10px] font-black bg-zeus-orange text-white px-2 py-0.5 rounded-full">DEFAULT</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-700 font-semibold">{{ $addr->recipient_name }} ({{ $addr->phone }})</p>
                            <p class="text-xs text-gray-500 font-medium">{{ $addr->address_line }}, {{ $addr->city }}</p>
                            @if($addr->notes)
                                <p class="text-[11px] text-gray-400 italic">"{{ $addr->notes }}"</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 pt-2 border-t border-amber-100 text-xs">
                            @if(!$addr->is_default)
                                <form action="{{ route('client.addresses.default', $addr->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-zeus-orange font-bold hover:underline">Set as Default</button>
                                </form>
                                <span>•</span>
                            @endif
                            <form action="{{ route('client.addresses.destroy', $addr->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-500 font-bold hover:underline">Delete</button>
                            </form>
                        </div>
                    </div>
                @endforeach

                <!-- Add New Address Card Form -->
                <div class="p-5 rounded-2xl border-2 border-dashed border-amber-200 bg-amber-50/20 space-y-3">
                    <h4 class="font-bold text-xs uppercase tracking-wide text-zeus-chocolate">+ Add New Address</h4>
                    <form action="{{ route('client.addresses.store') }}" method="POST" class="space-y-2 text-xs">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="label" placeholder="Label (e.g. Office, Mom's)" class="rounded-xl border-amber-200 text-xs p-2">
                            <input type="text" name="recipient_name" value="{{ $user->name }}" placeholder="Recipient Name *" required class="rounded-xl border-amber-200 text-xs p-2">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="phone" value="{{ $user->phone }}" placeholder="Phone *" required class="rounded-xl border-amber-200 text-xs p-2">
                            <input type="text" name="city" placeholder="City *" required class="rounded-xl border-amber-200 text-xs p-2">
                        </div>
                        <input type="text" name="address_line" placeholder="Street Address *" required class="w-full rounded-xl border-amber-200 text-xs p-2">
                        <input type="text" name="notes" placeholder="Delivery notes (optional)" class="w-full rounded-xl border-amber-200 text-xs p-2">
                        <button type="submit" class="w-full py-2 bg-zeus-orange hover:bg-zeus-orange-hover text-white font-bold rounded-xl">
                            Save Address
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
@endcomponent
