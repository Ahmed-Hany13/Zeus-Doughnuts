@component('layouts.storefront')
    @slot('title')
        Forgot Password — Zeus Doughnuts
    @endslot

    <section class="px-4 sm:px-8 lg:px-14 py-12 md:py-20">
        <div class="max-w-md mx-auto">

            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-zeus-yellow-light border-4 border-white shadow-zeus-card mb-4">
                    <svg class="w-8 h-8 text-zeus-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                </div>
                <h1 class="text-2xl sm:text-3xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
                    Forgot Password?
                </h1>
                <p class="text-sm text-gray-500 font-medium mt-2 max-w-sm mx-auto">
                    {{ __('No problem. Just enter your email and we\'ll send you a password reset link.') }}
                </p>
            </div>

            <div class="bg-white rounded-3xl border border-amber-100/80 shadow-zeus-card p-6 sm:p-8 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-zeus-yellow via-zeus-orange to-zeus-pink rounded-t-3xl"></div>

                {{-- Session Status --}}
                @if (session('status'))
                    <div class="mb-5 bg-zeus-green-light border border-zeus-green/30 text-zeus-green-dark text-sm font-semibold px-4 py-3 rounded-2xl flex items-center gap-2">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('Email') }}</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                               class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium"
                               placeholder="you@example.com">
                        @if ($errors->has('email'))
                            <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->get('email') as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <button type="submit"
                            class="w-full py-3.5 bg-zeus-orange hover:bg-zeus-orange-hover text-white font-black text-sm uppercase tracking-wider rounded-2xl shadow-md hover:shadow-lg transition-all transform active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-zeus-orange/50 focus:ring-offset-2">
                        {{ __('Email Password Reset Link') }}
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-amber-100/80 text-center">
                    <a href="{{ route('login') }}" class="text-sm font-bold text-zeus-pink hover:text-zeus-pink-hover underline underline-offset-2 transition-colors">
                        ← Back to login
                    </a>
                </div>
            </div>
        </div>
    </section>

@endcomponent
