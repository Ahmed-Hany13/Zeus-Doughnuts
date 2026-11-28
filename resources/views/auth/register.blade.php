@component('layouts.storefront')
    @slot('title')
        Create Account — Zeus Doughnuts
    @endslot

    <section class="px-4 sm:px-8 lg:px-14 py-12 md:py-20">
        <div class="max-w-md mx-auto">

            {{-- Decorative Top Accent --}}
            <div class="text-center mb-8">
                <img src="{{ asset('images/branding/zeus-logo-extracted.png') }}" alt="Zeus Doughnuts" width="603" height="612" class="block w-24 h-24 sm:w-28 sm:h-28 object-contain mx-auto mb-4">
                <h1 class="text-3xl sm:text-4xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
                    Join the Zeus Family!
                </h1>
                <p class="text-sm text-gray-500 font-medium mt-2">
                    Create your account and get closer to your favorite doughnuts.
                </p>
            </div>

            {{-- Auth Card --}}
            <div class="bg-white rounded-3xl border border-amber-100/80 shadow-zeus-card p-6 sm:p-8 relative overflow-hidden">

                {{-- Subtle accent bar at top --}}
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-zeus-orange via-zeus-pink to-zeus-yellow rounded-t-3xl"></div>

                <form method="POST" action="{{ route('register') }}" class="space-y-5">
                    @csrf

                    {{-- Name --}}
                    <div>
                        <label for="name" class="block text-sm font-bold text-zeus-chocolate mb-1.5">
                            {{ __('Name') }}
                        </label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            autofocus
                            autocomplete="name"
                            placeholder="Your full name"
                            @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
                            class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium"
                        >
                        @if ($errors->has('name'))
                            <ul id="name-error" class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->get('name') as $message)
                                    <li class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        {{ $message }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-sm font-bold text-zeus-chocolate mb-1.5">
                            {{ __('Email') }}
                        </label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            placeholder="you@example.com"
                            @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                            class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium"
                        >
                        @if ($errors->has('email'))
                            <ul id="email-error" class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->get('email') as $message)
                                    <li class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        {{ $message }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    {{-- Phone --}}
                    <div>
                        <label for="phone" class="block text-sm font-bold text-zeus-chocolate mb-1.5">
                            {{ __('Phone Number') }}
                        </label>
                        <input
                            id="phone"
                            type="tel"
                            name="phone"
                            value="{{ old('phone') }}"
                            autocomplete="tel"
                            placeholder="+1 (555) 000-0000"
                            @if ($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif
                            class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium"
                        >
                        @if ($errors->has('phone'))
                            <ul id="phone-error" class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->get('phone') as $message)
                                    <li class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        {{ $message }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    {{-- Password --}}
                    <div>
                        <label for="password" class="block text-sm font-bold text-zeus-chocolate mb-1.5">
                            {{ __('Password') }}
                        </label>
                        <div class="relative" x-data="{ showPw: false }">
                            <input
                                id="password"
                                :type="showPw ? 'text' : 'password'"
                                name="password"

                                autocomplete="new-password"
                                @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                                class="w-full px-4 py-3 pr-11 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium"
                            >
                            <button type="button" @click="showPw = !showPw" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-zeus-pink transition-colors" :aria-label="showPw ? 'Hide password' : 'Show password'">
                                <svg x-show="!showPw" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-cloak x-show="showPw" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                            </button>
                        </div>
                        @if ($errors->has('password'))
                            <ul id="password-error" class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->get('password') as $message)
                                    <li class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        {{ $message }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    {{-- Confirm Password --}}
                    <div>
                        <label for="password_confirmation" class="block text-sm font-bold text-zeus-chocolate mb-1.5">
                            {{ __('Confirm Password') }}
                        </label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            autocomplete="new-password"
                            @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password-confirmation-error" @endif
                            class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium"
                        >
                        @if ($errors->has('password_confirmation'))
                            <ul id="password-confirmation-error" class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->get('password_confirmation') as $message)
                                    <li class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        {{ $message }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    {{-- Submit Button --}}
                    <button type="submit"
                            class="w-full py-3.5 bg-zeus-orange hover:bg-zeus-orange-hover text-white font-black text-sm uppercase tracking-wider rounded-2xl shadow-md hover:shadow-lg transition-all transform active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-zeus-orange/50 focus:ring-offset-2">
                        {{ __('Create Account') }}
                    </button>
                </form>

                {{-- Login Link --}}
                <div class="mt-6 pt-5 border-t border-amber-100/80 text-center">
                    <p class="text-sm text-gray-500 font-medium">
                        Already have an account?
                        <a href="{{ route('login') }}" class="font-bold text-zeus-pink hover:text-zeus-pink-hover underline underline-offset-2 transition-colors">
                            {{ __('Sign in') }}
                        </a>
                    </p>
                </div>
            </div>


        </div>
    </section>

@endcomponent
