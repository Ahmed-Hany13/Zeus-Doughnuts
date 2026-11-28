<section class="space-y-6">
    <header>
        <h2 class="text-xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 font-medium">
            {{ __("Update your account's profile information, email address, and phone number.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
        @csrf
        @method('patch')

        <div>
            <label for="name" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('Name') }}</label>
            <input id="name" name="name" type="text"
                   value="{{ old('name', $user->name) }}" required autofocus autocomplete="name"
                   class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium text-zeus-chocolate" />
            @if ($errors->get('name'))
                <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                    @foreach ($errors->get('name') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            <label for="email" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('Email') }}</label>
            <input id="email" name="email" type="email"
                   value="{{ old('email', $user->email) }}" required autocomplete="username"
                   class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium text-zeus-chocolate" />
            @if ($errors->get('email'))
                <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                    @foreach ($errors->get('email') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2">
                    <p class="text-sm text-zeus-chocolate font-medium">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm font-bold text-zeus-pink hover:text-zeus-pink-hover rounded-md focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:ring-offset-2">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-semibold text-sm text-emerald-700">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div>
            <label for="phone" class="block text-sm font-bold text-zeus-chocolate mb-1.5">{{ __('Phone') }}</label>
            <input id="phone" name="phone" type="text"
                   value="{{ old('phone', $user->phone) }}" required autocomplete="tel"
                   placeholder="+1 (555) 000-0000"
                   class="w-full px-4 py-3 text-sm bg-zeus-cream-surface border border-amber-200/70 rounded-2xl focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400 font-medium text-zeus-chocolate" />
            @if ($errors->get('phone'))
                <ul class="mt-1.5 text-xs text-red-600 font-semibold space-y-0.5">
                    @foreach ($errors->get('phone') as $message)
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
