@component('layouts.storefront')
    @slot('title')
        My Order History — Zeus Doughnuts
    @endslot

    <div class="px-4 sm:px-8 lg:px-14 py-10 max-w-7xl mx-auto space-y-8">
        
        <div class="border-b border-amber-200 pb-4 flex items-center justify-between">
            <div>
                <span class="text-xs font-black uppercase text-zeus-pink">ORDER ARCHIVE</span>
                <h1 class="text-3xl sm:text-4xl font-display font-black text-zeus-chocolate">
                    My Order History
                </h1>
            </div>
            <a href="{{ route('client.dashboard') }}" class="text-xs font-bold text-zeus-orange hover:underline">
                ← Back to Dashboard
            </a>
        </div>

        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-amber-100 shadow-sm space-y-4">
            @if($orders->isNotEmpty())
                <div class="space-y-4">
                    @foreach($orders as $order)
                        <div class="bg-amber-50/50 p-5 rounded-2xl border border-amber-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-3 mb-1">
                                    <span class="font-black text-sm text-zeus-chocolate">{{ $order->order_number }}</span>
                                    <span class="text-[10px] uppercase font-black px-2.5 py-0.5 rounded-full {{ $order->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-zeus-yellow text-zeus-chocolate' }}">
                                        {{ str_replace('_', ' ', $order->status) }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 font-medium">
                                    {{ $order->created_at->format('M d, Y • h:i A') }} • {{ $order->details->count() }} items • Cash Payment
                                </p>
                                @if ($order->details->isNotEmpty())
                                    <div class="mt-2 space-y-1 text-xs text-gray-600">
                                        @foreach ($order->details as $detail)
                                            <div>
                                                <span class="font-bold text-zeus-chocolate">{{ $detail->quantity }}× {{ $detail->product_name }}</span>
                                                @if ($detail->selections->isNotEmpty())
                                                    <span class="text-[11px] text-gray-500">
                                                        ({{ $detail->selections->map(fn ($s) => $s->quantity . '× ' . $s->product_name)->join(', ') }})
                                                    </span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="flex items-center justify-between md:justify-end gap-6">
                                <span class="font-black text-lg text-zeus-pink">
                                    E£{{ number_format($order->total, 2) }}
                                </span>
                                <a href="{{ route('orders.show', $order->order_number) }}" 
                                   class="px-4 py-2 bg-white hover:bg-amber-100 text-zeus-chocolate border border-amber-200 text-xs font-bold rounded-xl transition-colors">
                                    View Receipt
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-4">
                    {{ $orders->links() }}
                </div>
            @else
                <div class="text-center py-16 text-gray-500 text-xs font-bold">
                    No orders placed yet.
                </div>
            @endif
        </div>

    </div>
@endcomponent
