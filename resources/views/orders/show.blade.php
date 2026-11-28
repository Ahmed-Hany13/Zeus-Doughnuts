@component('layouts.storefront')
    @slot('title')
        Order {{ $order->order_number }} Receipt — Zeus Doughnuts
    @endslot

    <div class="px-4 sm:px-8 lg:px-14 py-10 max-w-4xl mx-auto space-y-8">

        <!-- Header Success Pill -->
        <div class="bg-white p-8 rounded-3xl border border-amber-100 shadow-sm text-center space-y-4">
            <div class="w-20 h-20 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-4xl shadow-inner">
                🍩
            </div>

            <div class="space-y-1">
                <span class="text-xs font-black uppercase text-zeus-pink">ORDER CONFIRMED</span>
                <h1 class="font-display font-black text-3xl sm:text-4xl text-zeus-chocolate">
                    We’re Baking Your Doughnuts!
                </h1>
                <p class="text-xs sm:text-sm text-gray-500 font-medium">
                    Thank you, <strong class="text-zeus-chocolate">{{ $order->customer_name }}</strong>. Your order has been dispatched to our kitchen.
                </p>
            </div>

            <div class="inline-flex items-center gap-2 bg-amber-50 border border-amber-200 px-4 py-2 rounded-full text-xs font-black text-zeus-chocolate">
                <span>Order Reference:</span>
                <span class="text-zeus-pink">{{ $order->order_number }}</span>
            </div>
        </div>

        <!-- Order Status Progress Tracker -->
        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-amber-100 shadow-sm space-y-6">
            <h3 class="font-display font-black text-lg text-zeus-chocolate border-b border-amber-100 pb-3">
                Live Kitchen & Delivery Status
            </h3>

            @php
                $step3Key = $order->fulfillment_type === 'delivery' ? 'out_for_delivery' : 'ready_for_pickup';
                $statuses = [
                    'pending' => ['label' => 'Received', 'icon' => '📝'],
                    'confirmed' => ['label' => 'Confirmed', 'icon' => '✓'],
                    $step3Key => [
                        'label' => $order->fulfillment_type === 'delivery' ? 'On the Way' : 'Ready for Pickup',
                        'icon'  => $order->fulfillment_type === 'delivery' ? '🛵' : '🛍️',
                    ],
                ];
                $statusKeys = array_keys($statuses);
                $isCompleted = $order->status === 'completed';
                $orderStatusKey = in_array($order->status, ['out_for_delivery', 'ready_for_pickup']) ? $step3Key : $order->status;
                $currentIndex = array_search($orderStatusKey, $statusKeys);
                if ($currentIndex === false) {
                    $currentIndex = $isCompleted ? count($statusKeys) : 0;
                }
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-center">
                @foreach($statuses as $key => $meta)
                    @php
                        $idx = array_search($key, $statusKeys);
                        $isPast = $isCompleted || ($idx <= $currentIndex);
                        $isCurrent = ! $isCompleted && ($key === $orderStatusKey);
                    @endphp
                    <div class="p-3 rounded-2xl flex flex-col items-center gap-2 border {{ $isCurrent ? 'bg-zeus-pink text-white border-zeus-pink shadow-md' : ($isPast ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-gray-50 text-gray-400 border-gray-100') }}">
                        <span class="text-xl">{{ $meta['icon'] }}</span>
                        <span class="text-xs font-black uppercase">{{ $meta['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Order Items & Receipt Breakdown -->
        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-amber-100 shadow-sm space-y-6">
            <h3 class="font-display font-black text-lg text-zeus-chocolate border-b border-amber-100 pb-3">
                Order Line Items
            </h3>

            <div class="divide-y divide-amber-100">
                @foreach($order->details as $line)
                    <div class="py-3 flex items-center justify-between text-xs sm:text-sm">
                        <div class="flex items-center gap-3">
                            <span class="font-black text-zeus-pink bg-amber-50 w-7 h-7 rounded-full flex items-center justify-center shrink-0">
                                {{ $line->quantity }}×
                            </span>
                            <div>
                                <p class="font-bold text-zeus-chocolate">{{ $line->product_name }}</p>
                                <p class="text-[11px] text-gray-400">E£{{ number_format($line->unit_price, 2) }} each</p>
                                @if ($line->selections->isNotEmpty())
                                    <p class="text-[11px] text-gray-600 mt-1">
                                        {{ $line->selections->map(fn ($s) => $s->quantity . '× ' . $s->product_name)->join(', ') }}
                                    </p>
                                @endif
                            </div>
                        </div>
                        <span class="font-black text-zeus-chocolate">
                            E£{{ number_format($line->line_total, 2) }}
                        </span>
                    </div>
                @endforeach
            </div>

            <!-- Financial Totals -->
            <div class="bg-amber-50/70 p-4 rounded-2xl space-y-2 text-xs border border-amber-100">
                <div class="flex justify-between text-gray-600">
                    <span>Subtotal</span>
                    <span class="font-bold text-zeus-chocolate">E£{{ number_format($order->subtotal, 2) }}</span>
                </div>
                @if($order->discount_amount > 0)
                    <div class="flex justify-between text-emerald-600 font-bold">
                        <span>Discount Applied</span>
                        <span>-E£{{ number_format($order->discount_amount, 2) }}</span>
                    </div>
                @endif

                <div class="border-t border-amber-200 pt-2 flex justify-between font-black text-sm text-zeus-chocolate">
                    <span>Total Cash to Pay</span>
                    <span class="text-zeus-pink text-lg">E£{{ number_format($order->total, 2) }}</span>
                </div>
            </div>

            <!-- Payment & Delivery Instructions -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div class="bg-amber-50 p-4 rounded-2xl border border-amber-200/80 text-xs space-y-1">
                    <p class="font-bold text-zeus-chocolate">📍 Destination & Contact</p>
                    <p class="text-gray-600"><strong>Name:</strong> {{ $order->customer_name }}</p>
                    <p class="text-gray-600"><strong>Phone:</strong> {{ $order->customer_phone }}</p>
                    @if($order->fulfillment_type === 'delivery')
                        <p class="text-gray-600"><strong>Address:</strong> {{ $order->delivery_address }}, {{ $order->delivery_city }}</p>
                        @if($order->delivery_notes)
                            <p class="text-gray-500 italic">"{{ $order->delivery_notes }}"</p>
                        @endif
                    @else
                        <p class="text-emerald-700 font-bold">In-Store Pickup at Flagship Bakery</p>
                    @endif
                </div>

                <div class="bg-amber-50 p-4 rounded-2xl border border-amber-200/80 text-xs space-y-1">
                    <p class="font-bold text-zeus-chocolate">💵 Cash Payment Reminder</p>
                    <p class="text-gray-600">Payment Status: <span class="uppercase font-black text-zeus-orange">{{ $order->payment_status }}</span></p>
                    <p class="text-gray-600">Method: <strong class="uppercase text-zeus-chocolate">{{ $order->payment_method }}</strong></p>
                    <p class="text-gray-500">Please prepare exact cash or bills when receiving your warm doughnuts.</p>
                </div>
            </div>
        </div>

        <p class="text-center text-xs text-gray-500">
            Tag us <a href="{{ config('social.instagram') }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-zeus-chocolate hover:text-zeus-pink underline decoration-amber-200">@zeusdoughnuts on Instagram</a>
        </p>

        <div class="text-center pt-2">
            <a href="{{ route('home') }}" class="inline-block bg-zeus-orange hover:bg-zeus-orange-hover text-white text-xs font-black uppercase px-8 py-3.5 rounded-full shadow-md">
                Back to Bakery Home 🍩
            </a>
        </div>

    </div>
@endcomponent
