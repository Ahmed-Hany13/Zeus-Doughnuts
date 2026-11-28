<section class="space-y-6"
         x-data="{ open: @js($errors->userDeletion->isNotEmpty()) }"
         x-on:open-modal.window="if ($event.detail === 'confirm-user-deletion') open = true"
         x-on:close.window="open = false"
         x-on:keydown.escape.window="open = false">
    <header>
        <h2 class="text-xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 font-medium">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <button type="button"
            @click="open = true"
            class="inline-flex items-center justify-center px-6 py-3 border-2 border-red-500 text-red-600 hover:bg-red-50 font-black text-sm uppercase tracking-wider rounded-full transition-all focus:outline-none focus:ring-2 focus:ring-red-400/40 focus:ring-offset-2">
        {{ __('Delete Account') }}
    </button>

    <div x-cloak x-show="open" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="confirm-user-deletion-title" role="dialog" aria-modal="true">
        <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-0">
            <div x-show="open"
                 x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                 @click="open = false"
                 class="fixed inset-0 bg-black/50 transition-opacity"></div>

            <div x-show="open"
                 x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative w-full max-w-lg overflow-hidden rounded-3xl bg-white p-6 sm:p-8 text-left shadow-zeus-elevated border border-amber-100">
                <form method="post" action="{{ route('profile.destroy') }}" class="space-y-5">
                    @csrf
                    @method('delete')

                    <div class="space-y-2">
                        <h2 id="confirm-user-deletion-title" class="text-xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
                            {{ __('Are you sure you want to delete your account?') }}
                        </h2>

                        <p class="text-sm text-gray-600 font-medium">
                            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                        </p>
                    </div>

                    <div>
                        <label for="password" class="sr-only">{{ __('Password') }}</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            placeholder="{{ __('Password') }}"
                            autocomplete="current-password"
                            class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-red-400/40 focus:border-red-400 transition-all placeholder:text-gray-400 font-medium text-zeus-chocolate"
                            @if($errors->userDeletion->isNotEmpty()) autofocus @endif
                        />

                        @if ($errors->userDeletion->get('password'))
                            <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                                @foreach ($errors->userDeletion->get('password') as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-2">
                        <button type="button"
                                @click="open = false"
                                class="inline-flex items-center justify-center px-6 py-3 border border-amber-200 text-zeus-chocolate hover:bg-amber-50 font-bold text-sm uppercase tracking-wider rounded-full transition-all focus:outline-none focus:ring-2 focus:ring-zeus-pink/30 focus:ring-offset-2">
                            {{ __('Cancel') }}
                        </button>

                        <button type="submit"
                                class="inline-flex items-center justify-center px-6 py-3 bg-red-600 hover:bg-red-700 text-white font-black text-sm uppercase tracking-wider rounded-full shadow-md transition-all active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-red-400/50 focus:ring-offset-2">
                            {{ __('Delete Account') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
