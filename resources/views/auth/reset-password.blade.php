@component('layouts.storefront')
    @slot('title')
        Reset Password — Zeus Doughnuts
    @endslot

    <section class="px-4 sm:px-8 lg:px-14 py-12 md:py-20">
        <div class="max-w-md mx-auto">

            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-zeus-pink-light border-4 border-white shadow-zeus-card mb-4">
                    <svg class="w-8 h-8 text-zeus-pink" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <h1 class="text-2xl sm:text-3xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
                    Reset Password
                </h1>
                <p class="text-sm text-gray-500 font-medium mt-2">Choose a new password for your account.</p>
            </div>

            <div class="bg-white rounded-3xl border border-amber-100/80 shadow-zeus-card p-6 sm:p-8 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-zeus-pink via-zeus-orange to-zeus-yellow rounded-t-3xl"></div>

                <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    <div>
                        <label for="email" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('Email') }}</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username"
                               class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium">
                        @if ($errors->has('email'))
                            <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->get('email') as $message) <li>{{ $message }}</li> @endforeach
                            </ul>
                        @endif
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('Password') }}</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password"
                               class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium">
                        @if ($errors->has('password'))
                            <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->get('password') as $message) <li>{{ $message }}</li> @endforeach
                            </ul>
                        @endif
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('Confirm Password') }}</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                               class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium">
                        @if ($errors->has('password_confirmation'))
                            <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->get('password_confirmation') as $message) <li>{{ $message }}</li> @endforeach
                            </ul>
                        @endif
                    </div>

                    <button type="submit"
                            class="w-full py-3.5 bg-zeus-pink hover:bg-zeus-pink-hover text-white font-black text-sm uppercase tracking-wider rounded-2xl shadow-md hover:shadow-lg transition-all transform active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-zeus-pink/50 focus:ring-offset-2">
                        {{ __('Reset Password') }}
                    </button>
                </form>
            </div>
        </div>
    </section>

@endcomponent
