<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display font-bold text-2xl sm:text-3xl text-zeus-chocolate leading-tight uppercase">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white border border-amber-100 overflow-hidden shadow-zeus-card rounded-2xl">
                <div class="p-6 text-zeus-chocolate font-medium">
                    {{ __("You're logged in!") }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
