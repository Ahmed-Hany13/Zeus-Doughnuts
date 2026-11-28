<section class="space-y-6">
    <header>
        <h2 class="text-xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 font-medium">
            {{ __('Ensure your account is using a long, random password to stay secure.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('Current Password') }}</label>
            <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                   class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium text-zeus-chocolate" />
            @if ($errors->updatePassword->get('current_password'))
                <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                    @foreach ($errors->updatePassword->get('current_password') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            <label for="update_password_password" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('New Password') }}</label>
            <input id="update_password_password" name="password" type="password" autocomplete="new-password"
                   class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium text-zeus-chocolate" />
            @if ($errors->updatePassword->get('password'))
                <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                    @foreach ($errors->updatePassword->get('password') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            <label for="update_password_password_confirmation" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('Confirm Password') }}</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                   class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium text-zeus-chocolate" />
            @if ($errors->updatePassword->get('password_confirmation'))
                <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                    @foreach ($errors->updatePassword->get('password_confirmation') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="pt-2">
            <button type="submit"
                    class="inline-flex items-center justify-center px-6 py-3 bg-zeus-pink hover:bg-zeus-pink-hover text-white font-black text-sm uppercase tracking-wider rounded-full shadow-md hover:shadow-lg transition-all active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:ring-offset-2">
                {{ __('Save') }}
            </button>
        </div>
    </form>
</section>
