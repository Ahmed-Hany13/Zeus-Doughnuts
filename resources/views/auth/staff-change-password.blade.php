@component('layouts.storefront')
    @slot('title')
        Change Password — Zeus Doughnuts
    @endslot

    <section class="px-4 sm:px-8 lg:px-14 py-12 md:py-20">
        <div class="max-w-md mx-auto">

            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-amber-100 border-4 border-white shadow-zeus-card mb-4">
                    <svg class="w-8 h-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <h1 class="text-2xl sm:text-3xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
                    Change Your Password
                </h1>
                <p class="text-sm text-gray-500 font-medium mt-2 max-w-sm mx-auto">
                    Your administrator created your account with a temporary password. Please set a new one to continue.
                </p>
            </div>

            <div class="bg-white rounded-3xl border border-amber-100/80 shadow-zeus-card p-6 sm:p-8 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-zeus-yellow via-zeus-orange to-zeus-pink rounded-t-3xl"></div>

                @if ($errors->any())
                    <div class="mb-5 bg-red-50 border border-red-200 text-red-700 text-sm font-semibold px-4 py-3 rounded-2xl">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('staff.force-change-password') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="current_password" class="block text-xs font-bold text-gray-600 mb-1.5">Current (Temporary) Password</label>
                        <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                               class="w-full text-sm font-semibold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-3" />
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold text-gray-600 mb-1.5">New Password <span class="text-gray-400">(min 12 chars, mixed case + numbers)</span></label>
                        <input id="password" type="password" name="password" required autocomplete="new-password"
                               class="w-full text-sm font-semibold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-3" />
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold text-gray-600 mb-1.5">Confirm New Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                               class="w-full text-sm font-semibold rounded-xl border-amber-200 focus:ring-zeus-pink focus:border-zeus-pink p-3" />
                    </div>

                    <div class="flex items-center justify-between gap-4 pt-2">
                        <button type="submit"
                                class="py-3 px-6 bg-zeus-orange hover:bg-zeus-orange-hover text-white font-black text-sm uppercase tracking-wider rounded-2xl shadow-md hover:shadow-lg transition-all transform active:scale-[0.98]">
                            Set New Password
                        </button>
                    </div>
                </form>

                <div class="mt-4 pt-4 border-t border-amber-100 text-right">
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-sm font-bold text-zeus-pink hover:text-zeus-pink-hover underline underline-offset-2 transition-colors">
                            {{ __('Log Out') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

@endcomponent
