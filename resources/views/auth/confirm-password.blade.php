@component('layouts.storefront')
    @slot('title')
        Confirm Password — Zeus Doughnuts
    @endslot

    <section class="px-4 sm:px-8 lg:px-14 py-12 md:py-20">
        <div class="max-w-md mx-auto">

            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-zeus-pink-light border-4 border-white shadow-zeus-card mb-4">
                    <svg class="w-8 h-8 text-zeus-pink" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <h1 class="text-2xl sm:text-3xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
                    Confirm Password
                </h1>
                <p class="text-sm text-gray-500 font-medium mt-2 max-w-sm mx-auto">
                    {{ __('This is a secure area. Please confirm your password before continuing.') }}
                </p>
            </div>

            <div class="bg-white rounded-3xl border border-amber-100/80 shadow-zeus-card p-6 sm:p-8 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-zeus-pink via-zeus-orange to-zeus-yellow rounded-t-3xl"></div>

                <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="password" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('Password') }}</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                               class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium">
                        @if ($errors->has('password'))
                            <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->get('password') as $message) <li>{{ $message }}</li> @endforeach
                            </ul>
                        @endif
                    </div>

                    <button type="submit"
                            class="w-full py-3.5 bg-zeus-pink hover:bg-zeus-pink-hover text-white font-black text-sm uppercase tracking-wider rounded-2xl shadow-md hover:shadow-lg transition-all transform active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-zeus-pink/50 focus:ring-offset-2">
                        {{ __('Confirm') }}
                    </button>
                </form>
            </div>
        </div>
    </section>

@endcomponent
