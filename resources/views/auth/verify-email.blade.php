@component('layouts.storefront')
    @slot('title')
        Verify Email — Zeus Doughnuts
    @endslot

    <section class="px-4 sm:px-8 lg:px-14 py-12 md:py-20" x-data="emailVerificationPoller('{{ route('verification.status', [], false) }}')">
        <div class="max-w-md mx-auto">

            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-zeus-yellow-light border-4 border-white shadow-zeus-card mb-4">
                    <svg class="w-8 h-8 text-zeus-yellow-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <h1 class="text-2xl sm:text-3xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
                    Verify Your Email
                </h1>
                <p class="text-sm text-gray-500 font-medium mt-2 max-w-sm mx-auto break-words">
                    We sent a verification link to <span class="font-bold text-zeus-chocolate break-all">{{ auth()->user()->email }}</span>.
                </p>
            </div>

            <div class="bg-white rounded-3xl border border-amber-100/80 shadow-zeus-card p-6 sm:p-8 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-zeus-yellow via-zeus-orange to-zeus-pink rounded-t-3xl"></div>

                @if (session('status') == 'verification-link-sent')
                    <div class="mb-5 bg-zeus-green-light border border-zeus-green/30 text-zeus-green-dark text-sm font-semibold px-4 py-3 rounded-2xl flex items-center gap-2">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        {{ __('A new verification link has been sent to the email address you provided during registration.') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 bg-red-50 border border-red-200 text-red-700 text-sm font-semibold px-4 py-3 rounded-2xl flex items-center gap-2">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        {{ session('error') }}
                    </div>
                @endif

                <div x-show="!timedOut" class="mb-5 bg-zeus-cream-surface border border-amber-200/70 text-zeus-chocolate text-sm font-semibold px-4 py-3 rounded-2xl flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-zeus-orange animate-pulse shrink-0"></span>
                    <span>{{ __('Waiting for you to verify...') }}</span>
                </div>

                <div x-cloak x-show="timedOut" class="mb-5 bg-zeus-yellow-light border border-zeus-yellow/40 text-zeus-chocolate text-sm font-semibold px-4 py-3 rounded-2xl">
                    {{ __('Still waiting? Resend the email') }}
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
                        @csrf
                        <button type="submit"
                                class="w-full sm:w-auto py-3 px-6 bg-zeus-orange hover:bg-zeus-orange-hover text-white font-black text-sm uppercase tracking-wider rounded-2xl shadow-md hover:shadow-lg transition-all transform active:scale-[0.98]">
                            {{ __('Resend Verification Email') }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm font-bold text-zeus-pink hover:text-zeus-pink-hover underline underline-offset-2 transition-colors">
                            {{ __('Log out / use a different email') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

@endcomponent
