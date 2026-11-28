@component('layouts.storefront')
    @slot('title')
        Your Shopping Basket — Zeus Doughnuts
    @endslot

    <div class="px-4 sm:px-8 lg:px-14 py-10 max-w-7xl mx-auto space-y-8">

        <div class="border-b border-amber-200 pb-4 flex items-center justify-between">
            <div>
                <span class="text-xs font-black uppercase text-zeus-pink">READY TO FEAST</span>
                <h1 class="text-3xl sm:text-4xl font-display font-black text-zeus-chocolate">
                    Your Doughnut Basket
                </h1>
            </div>
            <a href="{{ route('home') }}" class="text-xs font-bold text-zeus-orange hover:text-zeus-pink flex items-center gap-1">
                <span>← Continue Browsing</span>
            </a>
        </div>

        <div id="cart-page-content">
            @include('partials.cart-page')
        </div>

    </div>
@endcomponent
