@component('layouts.storefront')
    @slot('title')
        {{ __('Profile') }} — Zeus Doughnuts
    @endslot

    <div class="px-4 sm:px-8 lg:px-14 py-10 max-w-7xl mx-auto space-y-8">
        <div class="space-y-2">
            <span class="text-xs font-black uppercase tracking-wider text-zeus-pink">{{ __('Your Account') }}</span>
            <h1 class="text-3xl sm:text-4xl font-display font-black text-zeus-chocolate uppercase tracking-tight">
                {{ __('Profile') }}
            </h1>
            <p class="text-sm text-gray-600 font-medium max-w-2xl">
                {{ __('Manage your profile information, password, and account settings.') }}
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
            <div class="bg-white rounded-3xl border border-amber-100 shadow-zeus-card p-6 sm:p-8 lg:col-span-2">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="bg-white rounded-3xl border border-amber-100 shadow-zeus-card p-6 sm:p-8">
                @include('profile.partials.update-password-form')
            </div>

            <div class="bg-white rounded-3xl border border-amber-100 shadow-zeus-card p-6 sm:p-8">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>

    @if (session('status') === 'profile-updated' || session('status') === 'password-updated')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var msg = @js(session('status') === 'password-updated' ? __('Password updated.') : __('Saved.'));
                if (typeof window.notify === 'function') {
                    window.notify(msg, 'success');
                } else {
                    window.addEventListener('load', function () {
                        if (typeof window.notify === 'function') window.notify(msg, 'success');
                    });
                }
            });
        </script>
    @endif
@endcomponent
