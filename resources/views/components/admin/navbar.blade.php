<header class="h-16 bg-white border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
    <!-- Left: Mobile menu toggle + breadcrumbs -->
    <div class="flex items-center gap-3">
        <button
            type="button"
            class="lg:hidden min-h-[44px] min-w-[44px] flex items-center justify-center p-2 text-slate-500 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors"
            @click="sidebarOpen = !sidebarOpen"
            aria-label="Toggle navigation"
        >
            <x-admin.icon name="menu-2" class="w-5 h-5" />
        </button>

        <div class="hidden sm:flex items-center gap-2 text-xs text-slate-400">
            <span>{{ auth()->user()?->isAdmin() ? 'Zeus Admin' : 'Zeus Cashier' }}</span>
            <x-admin.icon name="chevron-right" class="w-3.5 h-3.5 text-slate-300" />
            <span class="text-slate-700 font-medium capitalize">
                {{ str_replace(['admin.', '.'], ['', ' / '], request()->route()->getName() ?? 'Dashboard') }}
            </span>
        </div>
    </div>

    <!-- Right: Quick actions and Profile dropdown -->
    <div class="flex items-center gap-3">
        <!-- View Storefront Button -->
        <a
            href="{{ route('home') }}"
            target="_blank"
            class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-lg transition-colors"
        >
            <x-admin.icon name="external-link" class="w-3.5 h-3.5 text-slate-400" />
            <span>User Interface</span>
        </a>

        <!-- User Dropdown Menu -->
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button
                type="button"
                @click="open = !open"
                class="flex items-center gap-2.5 p-1.5 rounded-lg hover:bg-slate-50 transition-colors"
            >
                <div class="w-8 h-8 rounded-full bg-rose-600 text-white font-bold flex items-center justify-center text-xs shadow-xs">
                    {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                </div>
                <div class="hidden sm:block text-left">
                    <p class="text-xs font-semibold text-slate-800 leading-tight">{{ auth()->user()->name ?? 'Administrator' }}</p>
                    <p class="text-[10px] text-slate-400">{{ auth()->user()?->isAdmin() ? 'Manager' : 'Cashier' }}</p>
                </div>
                <x-admin.icon name="chevron-down" class="w-4 h-4 text-slate-400" />
            </button>

            <!-- Dropdown panel -->
            <div
                x-show="open"
                x-cloak
                x-transition:enter="transition ease-out duration-100"
                x-transition:enter-start="transform opacity-0 scale-95"
                x-transition:enter-end="transform opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75"
                x-transition:leave-start="transform opacity-100 scale-100"
                x-transition:leave-end="transform opacity-0 scale-95"
                class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-100 py-1 z-50 divide-y divide-slate-100"
            >
                <div class="px-4 py-2.5">
                    <p class="text-xs font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->email }}</p>
                </div>

                <div class="py-1">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-xs text-slate-700 hover:bg-slate-50">
                        <x-admin.icon name="edit" class="w-4 h-4 text-slate-400" />
                        <span>Account Profile</span>
                    </a>
                </div>

                <div class="py-1">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left flex items-center gap-2 px-4 py-2 text-xs text-rose-600 hover:bg-rose-50">
                            <x-admin.icon name="logout" class="w-4 h-4 text-rose-500" />
                            <span>Log Out</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
