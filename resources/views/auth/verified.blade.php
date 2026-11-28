@component('layouts.storefront')
    @slot('title')
        Email Verified — Zeus Doughnuts
    @endslot

    <section class="px-4 sm:px-8 lg:px-14 py-12 md:py-20" x-data="emailVerifiedNotifier()">
        <div class="max-w-md mx-auto">
            <div class="bg-white rounded-3xl border border-amber-100/80 shadow-zeus-card p-6 sm:p-8 text-center relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-zeus-green via-zeus-yellow to-zeus-orange rounded-t-3xl"></div>

                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-zeus-green-light border-4 border-white shadow-zeus-card mb-4">
                    <svg class="w-8 h-8 text-zeus-green-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>

                <h1 class="text-2xl sm:text-3xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
                    {{ __('Email verified') }}
                </h1>

                <p class="text-sm text-gray-500 font-medium mt-2 mb-6">
                    {{ __('You can close this tab.') }}
                </p>

                <a href="{{ $redirectUrl }}"
                   class="inline-block w-full sm:w-auto py-3 px-8 bg-zeus-orange hover:bg-zeus-orange-hover text-white font-black text-sm uppercase tracking-wider rounded-2xl shadow-md hover:shadow-lg transition-all transform active:scale-[0.98]">
                    {{ __('Continue') }}
                </a>
            </div>
        </div>
    </section>

@endcomponent
