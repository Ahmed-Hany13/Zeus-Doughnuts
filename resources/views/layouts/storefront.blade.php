<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Zeus Doughnuts — Divine Taste from Mount Olympus' }}</title>
    @include('partials.favicon')

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
    <script type="application/ld+json">
        {!! json_encode(['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'Zeus Doughnuts', 'url' => url('/'), 'sameAs' => array_values(config('social'))], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
</head>

<body
    class="bg-zeus-cream-surface min-h-screen text-zeus-chocolate antialiased selection:bg-zeus-pink selection:text-white overflow-x-hidden"
    x-data="{
        cartOpen: false,
        mobileMenu: false,
        cartCount: {{ $cartTotals['item_count'] ?? 0 }},
        cartSubtotal: '{{ number_format($cartTotals['subtotal'] ?? 0, 2) }}',
        cartTotal: '{{ number_format($cartTotals['total'] ?? $cartTotals['subtotal'] ?? 0, 2) }}',
        updateCart(count, subtotal, total) {
            this.cartCount = count;
            this.cartSubtotal = subtotal;
            if (total !== undefined) this.cartTotal = total;
        }
    }"
    @cart-updated.window="updateCart(
        $event.detail.cart_count ?? cartCount,
        $event.detail.formatted_subtotal ? $event.detail.formatted_subtotal.replace('E£','').replace('$','').trim() : ($event.detail.subtotal !== undefined ? Number($event.detail.subtotal).toFixed(2) : cartSubtotal),
        $event.detail.formatted_total ? $event.detail.formatted_total.replace('E£','').replace('$','').trim() : ($event.detail.total !== undefined ? Number($event.detail.total).toFixed(2) : cartTotal)
    )">

    @php
        $flashNotifications = collect([
            session('cart_success') ? ['type' => 'success', 'message' => session('cart_success')] : null,
            session('success') ? ['type' => 'success', 'message' => session('success')] : null,
            session('error') ? ['type' => 'error', 'message' => session('error')] : null,
            session('info') ? ['type' => 'error', 'message' => session('info')] : null,
        ])->filter()->values();
    @endphp

    <!-- Notifications -->
    <div x-data="zeusNotifications(@js($flashNotifications))" x-init="init()" class="fixed top-24 sm:top-28 left-3 sm:left-4 z-[60] flex flex-col gap-2 w-[calc(100vw-1.5rem)] max-w-sm pointer-events-none">
        <template x-for="item in items" :key="item.id">
            <div x-show="item.visible"
                 x-transition:enter="transform transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-x-full"
                 x-transition:enter-end="opacity-100 translate-x-0"
                 x-transition:leave="transform transition ease-in duration-300"
                 x-transition:leave-start="opacity-100 translate-x-0"
                 x-transition:leave-end="opacity-0 -translate-x-full"
                 class="pointer-events-auto shadow-xl rounded-2xl p-3.5 sm:p-4 flex items-start gap-3 border text-sm font-semibold"
                 :class="item.type === 'success'
                    ? 'bg-emerald-50 text-emerald-900 border-emerald-200'
                    : 'bg-red-50 text-red-900 border-red-200'">
                <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 mt-0.5"
                     :class="item.type === 'success' ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white'">
                    <svg x-show="item.type === 'success'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg x-show="item.type !== 'success'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
                <div class="flex-1 leading-snug" x-text="item.message"></div>
                <button type="button" @click="remove(item.id)" class="shrink-0 text-gray-400 hover:text-gray-700 transition-colors" aria-label="Close notification">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </template>
    </div>

    <noscript>
        @if($flashNotifications->isNotEmpty())
            <div class="fixed top-24 left-3 sm:left-4 z-[60] flex flex-col gap-2 w-[calc(100vw-1.5rem)] max-w-sm">
                @foreach($flashNotifications as $note)
                    <div class="shadow-xl rounded-2xl p-4 flex items-start gap-3 border text-sm font-semibold {{ $note['type'] === 'success' ? 'bg-emerald-50 text-emerald-900 border-emerald-200' : 'bg-red-50 text-red-900 border-red-200' }}">
                        <div class="flex-1">{{ $note['message'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </noscript>

    <!-- PAGE SHELL -->
    <div class="min-h-screen flex flex-col pb-20 md:pb-0">


        <!-- MAIN HEADER / NAVBAR -->
        <header class="bg-zeus-cream-light/95 backdrop-blur-md sticky top-0 z-40 border-b border-amber-200/70">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 md:py-3.5 flex items-center justify-between gap-2 sm:gap-4">

                <!-- Left: Brand Logo -->
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2 group min-h-[44px]">
                    <img src="{{ asset('images/branding/zeus-logo-extracted.png') }}" alt="Zeus Doughnuts" width="603"
                        height="612"
                        class="h-10 sm:h-12 md:h-20 sm:md:h-25 w-auto shrink-0 object-contain transition-transform duration-200 group-hover:scale-105">
                </a>

                <!-- Center: Navigation Links -->
                <nav class="hidden lg:flex items-center gap-3 xl:gap-7 text-[15px] font-bold tracking-tight">
                    <a href="{{ route('home') }}#menu"
                        data-filter-category=""
                        data-filter-source="navbar"
                        class="transition-colors hover:text-zeus-pink {{ request()->routeIs('home', 'menu') && !request('category') ? 'text-zeus-pink border-b-2 border-zeus-pink pb-0.5' : 'text-zeus-chocolate' }}">
                        DOUGHNUTS
                    </a>
                    <a href="{{ route('home', ['category' => 'boxes']) }}#menu"
                        data-filter-category="boxes"
                        data-filter-source="navbar"
                        class="transition-colors hover:text-zeus-pink {{ request('category') === 'boxes' ? 'text-zeus-pink border-b-2 border-zeus-pink pb-0.5' : 'text-zeus-chocolate' }}">
                        BOXES
                    </a>
                    <a href="{{ route('home', ['category' => 'cookies']) }}#menu"
                        data-filter-category="cookies"
                        data-filter-source="navbar"
                        class="transition-colors hover:text-zeus-pink {{ request('category') === 'cookies' ? 'text-zeus-pink border-b-2 border-zeus-pink pb-0.5' : 'text-zeus-chocolate' }}">
                        COOKIES
                    </a>
                    <a href="{{ route('home') }}#reviews" data-scroll-to="reviews"
                        class="text-zeus-chocolate hover:text-zeus-pink transition-colors">
                        REVIEWS
                    </a>
                </nav>

                <!-- Right: Search, Cart Pill, & User Menu -->
                <div class="flex items-center gap-2 sm:gap-4">

                    <!-- Quick Search Input (Desktop) -->
                    <form action="{{ route('menu') }}" method="GET" data-storefront-search-form class="hidden sm:flex items-center relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Find a doughnut..."
                               data-storefront-search-input
                               class="w-36 md:w-52 lg:w-36 xl:w-60 pl-9 pr-4 py-2 text-xs md:text-sm bg-[#F7F4EB] border border-amber-200/70 rounded-full focus:outline-none focus:ring-2 focus:ring-zeus-pink/40 focus:border-zeus-pink transition-all placeholder:text-gray-400">
                        <button type="submit" class="absolute left-3 text-gray-400 hover:text-zeus-pink">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </button>
                    </form>

                    <!-- Cart Button / Badge (Pill button matching screenshot) -->
                    <button @click="cartOpen = true"
                        class="flex items-center justify-center gap-2 sm:gap-2.5 bg-zeus-pink hover:bg-zeus-pink-hover text-white px-3 py-2 sm:px-4 sm:py-2.5 min-h-[44px] min-w-[44px] rounded-full shadow-md hover:shadow-lg transition-all transform active:scale-95 group">
                        <div class="relative">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                            <span x-text="cartCount"
                                class="absolute -top-2 -right-2.5 bg-zeus-yellow text-zeus-chocolate text-[11px] font-black w-5 h-5 rounded-full flex items-center justify-center border-2 border-white shadow-sm">
                                {{ $cartTotals['item_count'] ?? 0 }}
                            </span>
                        </div>
                        <span class="hidden md:inline font-bold text-xs tracking-wide">
                            <span x-text="cartSubtotal">{{ number_format($cartTotals['subtotal'] ?? 0, 2) }}</span>
                        </span>
                    </button>

                    <!-- Auth / User Navigation -->
                    @auth
                        <div class="relative" x-data="{ userMenu: false }">
                            <button @click="userMenu = !userMenu" @click.away="userMenu = false"
                                class="flex items-center justify-center gap-1.5 p-1 min-h-[44px] min-w-[44px] text-xs sm:text-sm font-bold bg-[#F7F4EB] hover:bg-amber-100/60 rounded-full border border-amber-200/70 transition-colors">
                                <span
                                    class="w-8 h-8 rounded-full bg-zeus-orange text-white flex items-center justify-center font-black">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                </span>
                                <span
                                    class="hidden md:inline font-bold max-w-[90px] truncate text-zeus-chocolate">{{ Auth::user()->name }}</span>
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-cloak x-show="userMenu" x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-48 bg-white rounded-2xl shadow-xl border border-amber-100 py-2 z-50 text-sm">
                                <div class="px-4 py-2 border-b border-gray-100">
                                    <p class="text-xs text-gray-500">Signed in as</p>
                                    <p class="font-bold truncate text-zeus-chocolate">{{ Auth::user()->name }}</p>
                                </div>
                                <a href="{{ Auth::user()->panelUrl() }}"
                                    class="block px-4 py-2 hover:bg-amber-50 font-medium text-zeus-chocolate">
                                    {{ Auth::user()->panelLabel() }}
                                </a>
                                <a href="{{ route('profile.edit') }}"
                                    class="block px-4 py-2 hover:bg-amber-50 font-medium text-zeus-chocolate">
                                    Profile Settings
                                </a>
                                <div class="border-t border-gray-100 my-1"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full text-left px-4 py-2 text-red-600 hover:bg-red-50 font-semibold">
                                        Log out
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-1 sm:gap-2">
                            <a href="{{ route('login') }}"
                                class="flex items-center justify-center min-h-[44px] text-xs sm:text-sm font-bold text-zeus-chocolate hover:text-zeus-pink px-2.5 py-1.5 transition-colors">
                                Log in
                            </a>
                            <a href="{{ route('register') }}"
                                class="hidden sm:inline-flex items-center justify-center min-h-[44px] text-xs sm:text-sm font-bold bg-zeus-orange hover:bg-zeus-orange-hover text-white px-3.5 py-1.5 rounded-full shadow-sm transition-all transform active:scale-95">
                                Sign up
                            </a>
                        </div>
                    @endauth

                    <!-- Mobile Menu Hamburger -->
                    <button @click="mobileMenu = !mobileMenu"
                        class="lg:hidden min-h-[44px] min-w-[44px] flex items-center justify-center p-2 text-zeus-chocolate rounded-lg hover:bg-amber-100/50"
                        aria-label="Open mobile navigation">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </header>

        <!-- Mobile Navigation Menu Dropdown -->
        <div x-cloak x-show="mobileMenu"
            class="lg:hidden bg-zeus-cream-light border-b border-amber-200/70">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 space-y-3 font-bold text-sm">
                <form action="{{ route('menu') }}" method="GET" data-storefront-search-form class="flex items-center relative mb-3">
                    <input type="text" name="search" value="{{ request('search') }}"
                        data-storefront-search-input
                        placeholder="Find a doughnut..."
                        class="w-full pl-9 pr-4 py-2 text-sm bg-[#F7F4EB] border border-amber-200/70 rounded-full focus:outline-none focus:ring-2 focus:ring-zeus-pink">
                    <button type="submit" class="absolute left-3 text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </button>
                </form>
                <a href="{{ route('home') }}#menu" data-filter-category="" data-filter-source="navbar"
                    class="block py-1 hover:text-zeus-pink {{ request()->routeIs('home', 'menu') && !request('category') ? 'text-zeus-pink' : '' }}">DOUGHNUTS</a>
                <a href="{{ route('home', ['category' => 'boxes']) }}#menu" data-filter-category="boxes" data-filter-source="navbar"
                    class="block py-1 hover:text-zeus-pink {{ request('category') === 'boxes' ? 'text-zeus-pink' : '' }}">BOXES</a>
                <a href="{{ route('home', ['category' => 'cookies']) }}#menu" data-filter-category="cookies" data-filter-source="navbar"
                    class="block py-1 hover:text-zeus-pink {{ request('category') === 'cookies' ? 'text-zeus-pink' : '' }}">COOKIES</a>
                <a href="{{ route('home') }}#reviews" data-scroll-to="reviews" class="block py-1 hover:text-zeus-pink">REVIEWS</a>
                <div class="border-t border-gray-100 pt-3">
                    @auth
                        <a href="{{ Auth::user()->panelUrl() }}" class="block py-1 text-zeus-orange">
                            {{ Auth::user()->panelLabel() }}
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="mt-2">
                            @csrf
                            <button type="submit" class="text-red-600 font-semibold">Log out</button>
                        </form>
                    @else
                        <div class="flex items-center gap-3">
                            <a href="{{ route('login') }}" class="py-1 text-zeus-pink">Log in</a>

                            <a href="{{ route('register') }}" class="py-1 text-zeus-orange">Create account</a>
                        </div>
                    @endauth
                </div>
                <div class="pt-3 border-t border-amber-100">
                    <p class="text-xs font-bold uppercase tracking-wide text-gray-500 mb-2">Follow us</p>
                    <div class="flex items-center gap-3">
                        <a href="{{ config('social.instagram') }}" target="_blank" rel="noopener noreferrer" aria-label="Zeus Doughnuts on Instagram" class="w-11 h-11 rounded-full bg-zeus-chocolate text-amber-50 flex items-center justify-center hover:bg-zeus-orange transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2C4.243 2 2 4.243 2 7v10c0 2.757 2.243 5 5 5h10c2.757 0 5-2.243 5-5V7c0-2.757-2.243-5-5-5H7zm0 2h10c1.654 0 3 1.346 3 3v10c0 1.654-1.346 3-3 3H7c-1.654 0-3-1.346-3-3V7c0-1.654 1.346-3 3-3zm11 1.5a1.5 1.5 0 100 3 1.5 1.5 0 000-3zM12 7a5 5 0 100 10 5 5 0 000-10zm0 2a3 3 0 110 6 3 3 0 010-6z"/></svg>
                        </a>
                        <a href="{{ config('social.tiktok') }}" target="_blank" rel="noopener noreferrer" aria-label="Zeus Doughnuts on TikTok" class="w-11 h-11 rounded-full bg-zeus-chocolate text-amber-50 flex items-center justify-center hover:bg-zeus-orange transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                        </a>
                        <a href="{{ config('social.facebook') }}" target="_blank" rel="noopener noreferrer" aria-label="Zeus Doughnuts on Facebook" class="w-11 h-11 rounded-full bg-zeus-chocolate text-amber-50 flex items-center justify-center hover:bg-zeus-orange transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 12.06C22 6.504 17.523 2 12 2S2 6.504 2 12.06C2 17.082 5.656 21.245 10.438 22v-7.03H7.898v-2.91h2.54V9.845c0-2.522 1.492-3.915 3.777-3.915 1.094 0 2.238.197 2.238.197v2.476h-1.26c-1.243 0-1.63.776-1.63 1.572v1.888h2.773l-.443 2.91h-2.33V22C18.344 21.245 22 17.082 22 12.06z"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Session flash messages are rendered via the top-left notification component -->

        <!-- MAIN CONTENT AREA -->
        <main class="flex-1">
            {{ $slot }}
        </main>

        <!-- STOREFRONT FOOTER -->
        <footer class="bg-[#23140C] text-[#FAF6EB] pt-14 pb-8 px-6 sm:px-10 lg:px-16 border-t-4 border-zeus-orange">
            <div
                class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 pb-12 border-b border-amber-950/70">

                <!-- Col 1: About & Logo -->
                <div class="space-y-4">
                    <img src="{{ asset('images/branding/zeus-logo-extracted.png') }}" alt="Zeus Doughnuts"
                        width="603" height="612" class="h-16 w-auto object-contain rounded-xl bg-white p-1">
                    <p class="text-sm text-amber-200/70 leading-relaxed">
                        Zeus Doughnuts

                    </p>
                    <div class="flex items-center gap-2 text-zeus-yellow text-sm font-bold">

                    </div>
                </div>

                <!-- Col 2: Quick Links -->
                <div>
                    <h4 class="font-display font-bold text-lg text-white mb-4 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-zeus-pink"></span>
                        EXPLORE MENU
                    </h4>
                    <ul class="space-y-2.5 text-sm text-amber-200/80">
                        <li><a href="{{ route('home') }}#menu" class="hover:text-white transition-colors">Doughnuts</a></li>
                        <li><a href="{{ route('home', ['category' => 'boxes']) }}#menu" class="hover:text-white transition-colors">Boxes</a></li>
                        <li><a href="{{ route('home', ['category' => 'cookies']) }}#menu" class="hover:text-white transition-colors">Cookies</a></li>
                        <li><a href="{{ route('home') }}#reviews" data-scroll-to="reviews" class="hover:text-white transition-colors">Reviews</a></li>
                </div>

                <!-- Col 3: Customer Care & Ordering -->
                <div>
                    <h4 class="font-display font-bold text-lg text-white mb-4 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-zeus-orange"></span>
                        ORDERING RULES
                    </h4>
                    <ul class="space-y-2.5 text-sm text-amber-200/80">

                        <li class="flex items-start gap-2">
                            <span><strong>Fixed Recipe Boxes:</strong> Curated for perfect freshness</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span>Phone Number is required</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span><strong>Guests Welcome:</strong> No registration required</span>
                        </li>
                    </ul>
                </div>

                <!-- Col 4: Store Hours & Location -->
                <div>
                    <h4 class="font-display font-bold text-lg text-white mb-4 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-zeus-green"></span>
                        BAKERY HOURS
                    </h4>
                    <div class="text-sm text-amber-200/80 space-y-2">
                        <p><strong>Saturday - Friday:</strong> 5:00 pm - 12:00 am</p>
                        <div class="pt-2">

                            <p class="text-xs text-amber-200/60">Delivering hot & fresh city-wide</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="max-w-7xl mx-auto pt-8">
                <h4 class="font-display font-bold text-lg text-white mb-4">Follow us</h4>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ config('social.instagram') }}" target="_blank" rel="noopener noreferrer" aria-label="Zeus Doughnuts on Instagram" class="w-11 h-11 rounded-full bg-white/10 text-amber-50 flex items-center justify-center hover:bg-zeus-orange transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2C4.243 2 2 4.243 2 7v10c0 2.757 2.243 5 5 5h10c2.757 0 5-2.243 5-5V7c0-2.757-2.243-5-5-5H7zm0 2h10c1.654 0 3 1.346 3 3v10c0 1.654-1.346 3-3 3H7c-1.654 0-3-1.346-3-3V7c0-1.654 1.346-3 3-3zm11 1.5a1.5 1.5 0 100 3 1.5 1.5 0 000-3zM12 7a5 5 0 100 10 5 5 0 000-10zm0 2a3 3 0 110 6 3 3 0 010-6z"/></svg>
                    </a>
                    <a href="{{ config('social.tiktok') }}" target="_blank" rel="noopener noreferrer" aria-label="Zeus Doughnuts on TikTok" class="w-11 h-11 rounded-full bg-white/10 text-amber-50 flex items-center justify-center hover:bg-zeus-orange transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                    </a>
                    <a href="{{ config('social.facebook') }}" target="_blank" rel="noopener noreferrer" aria-label="Zeus Doughnuts on Facebook" class="w-11 h-11 rounded-full bg-white/10 text-amber-50 flex items-center justify-center hover:bg-zeus-orange transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 12.06C22 6.504 17.523 2 12 2S2 6.504 2 12.06C2 17.082 5.656 21.245 10.438 22v-7.03H7.898v-2.91h2.54V9.845c0-2.522 1.492-3.915 3.777-3.915 1.094 0 2.238.197 2.238.197v2.476h-1.26c-1.243 0-1.63.776-1.63 1.572v1.888h2.773l-.443 2.91h-2.33V22C18.344 21.245 22 17.082 22 12.06z"/></svg>
                    </a>
                </div>
            </div>

            <!-- Bottom Copyright & Auth Links -->
            <div
                class="max-w-7xl mx-auto pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-amber-200/50 gap-4">
                <p>&copy; {{ date('Y') }} Zeus Doughnuts Inc. All rights reserved. Crafted with passion.</p>
                <div class="flex items-center gap-4">
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="hover:text-white transition-colors underline">
                                Log out
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="hover:text-white transition-colors">Log in</a>
                        <a href="{{ route('register') }}" class="hover:text-white transition-colors">Register</a>
                    @endauth
                    <a href="{{ route('cart.index') }}" class="hover:text-white transition-colors">Shopping
                        Basket</a>
                </div>
            </div>
        </footer>

    </div>

    <!-- ALPINE.JS CART SLIDE-OVER DRAWER -->
    <div x-cloak x-show="cartOpen" class="fixed inset-0 z-50 overflow-hidden" aria-labelledby="slide-over-title"
        role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div x-show="cartOpen" x-transition:enter="ease-in-out duration-300" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="ease-in-out duration-300"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="cartOpen = false"
            class="absolute inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
            <div x-show="cartOpen" x-transition:enter="transform transition ease-in-out duration-300"
                x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in-out duration-300"
                x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                class="w-screen max-w-md bg-white shadow-2xl flex flex-col">

                <!-- Drawer Header -->
                <div class="p-6 bg-zeus-cream-surface border-b border-amber-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="text-2xl">🍩</span>
                        <h2 class="font-display font-bold text-xl text-zeus-chocolate">Your Sweet Basket</h2>
                        <span class="bg-zeus-pink text-white text-xs px-2 py-0.5 rounded-full font-bold"
                            x-text="cartCount">
                            {{ $cartTotals['item_count'] ?? 0 }}
                        </span>
                    </div>
                    <button @click="cartOpen = false" class="p-2 text-gray-400 hover:text-zeus-chocolate rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div id="cart-drawer-content" class="flex-1 flex flex-col overflow-hidden">
                    @include('partials.cart-drawer')
                </div>

            </div>
        </div>
    </div>

    <script>
        (() => {
            const storefrontState = {
                category: @js(request('category') ?? ''),
                search: @js(request('search') ?? ''),
                controller: null,
                searchTimer: null,
            };

            function storefrontParams(category, search) {
                const params = new URLSearchParams();
                if (category) params.set('category', category);
                if (search) params.set('search', search);
                return params;
            }

            function storefrontUrl(menuUrl, category, search) {
                const params = storefrontParams(category, search);
                const query = params.toString();
                return query ? `${menuUrl}?${query}` : menuUrl;
            }

            function syncStorefrontSearchInputs(value) {
                document.querySelectorAll('[data-storefront-search-input]').forEach((input) => {
                    if (input.value !== value) input.value = value;
                });
            }

            function setStorefrontNavActive(category) {
                document.querySelectorAll('[data-filter-category]').forEach((el) => {
                    if (el.closest('[data-menu-category-tabs]')) return;
                    const active = (el.dataset.filterCategory || '') === (category || '');
                    const inMobileNav = !!el.closest('.lg\\:hidden');
                    if (inMobileNav) {
                        el.classList.toggle('text-zeus-pink', active);
                    } else {
                        el.classList.toggle('text-zeus-pink', active);
                        el.classList.toggle('border-b-2', active);
                        el.classList.toggle('border-zeus-pink', active);
                        el.classList.toggle('pb-0.5', active);
                        if (!active && !el.hasAttribute('data-filter-keep-base')) {
                            el.classList.add('text-zeus-chocolate');
                        } else if (active) {
                            el.classList.remove('text-zeus-chocolate');
                        }
                    }
                });
            }

            function updateStorefrontIndicator(search) {
                const indicator = document.querySelector('[data-search-indicator]');
                if (!indicator) return;
                const hasSearch = !!(search && String(search).length);
                indicator.classList.toggle('hidden', !hasSearch);
                const text = indicator.querySelector('[data-search-indicator-text]');
                if (text) text.textContent = hasSearch ? `"${search}"` : '';
            }

            function setStorefrontLoading(loading) {
                const container = document.querySelector('[data-product-grid-container]');
                if (!container) return;
                container.classList.toggle('opacity-50', !!loading);
                container.classList.toggle('pointer-events-none', !!loading);
            }

            async function fetchStorefrontGrid({ category = '', search = '', menuUrl, historyMode = 'push', scrollToMenu = false, updateUrl = true } = {}) {
                const container = document.querySelector('[data-product-grid-container]');
                if (!container) return false;

                if (storefrontState.controller) storefrontState.controller.abort();
                const controller = new AbortController();
                storefrontState.controller = controller;

                setStorefrontLoading(true);
                try {
                    const url = storefrontUrl(menuUrl, category, search);
                    const response = await fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        signal: controller.signal,
                    });
                    if (!response.ok) throw new Error('Failed to load products');
                    const data = await response.json();

                    container.innerHTML = data.html || '';
                    storefrontState.category = data.category || '';
                    storefrontState.search = data.search ?? '';
                    storefrontState.count = typeof data.count === 'number' ? data.count : null;

                    syncStorefrontSearchInputs(storefrontState.search);
                    setStorefrontNavActive(storefrontState.category);
                    updateStorefrontIndicator(storefrontState.search);

                    const countEl = document.querySelector('[data-menu-all-count]');
                    if (countEl && storefrontState.count !== null) countEl.textContent = storefrontState.count;

                    if (updateUrl) {
                        const nextUrl = storefrontUrl(menuUrl, storefrontState.category, storefrontState.search) + '#menu';
                        const state = { category: storefrontState.category, search: storefrontState.search };
                        if (historyMode === 'replace') {
                            history.replaceState(state, '', nextUrl);
                        } else if (historyMode === 'push') {
                            history.pushState(state, '', nextUrl);
                        }
                    }

                    if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                        window.Alpine.initTree(container);
                    }

                    if (scrollToMenu) {
                        const menu = document.getElementById('menu');
                        if (menu) menu.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }

                    window.dispatchEvent(new CustomEvent('storefront-filter-updated', {
                        detail: { category: storefrontState.category, search: storefrontState.search, count: storefrontState.count }
                    }));

                    return true;
                } catch (error) {
                    if (error && error.name === 'AbortError') return false;
                    if (window.notify) window.notify('Unable to load products right now. Please try again.', 'error');
                    return false;
                } finally {
                    if (storefrontState.controller === controller) {
                        storefrontState.controller = null;
                        setStorefrontLoading(false);
                    }
                }
            }

            function bindStorefrontFilterLinks(menuUrl) {
                if (window.__storefrontFilterLinksBound) return;
                window.__storefrontFilterLinksBound = true;

                document.addEventListener('click', (event) => {
                    const link = event.target.closest('[data-filter-category]');
                    if (!link) return;
                    if (!document.querySelector('[data-product-grid-container]')) return;

                    event.preventDefault();
                    const category = link.dataset.filterCategory || '';
                    const fromNavbar = link.dataset.filterSource === 'navbar';
                    const active = window.__storefrontMenuFilter;
                    if (active) {
                        active.selectCategory(category, { scroll: fromNavbar });
                    } else {
                        fetchStorefrontGrid({ category, search: storefrontState.search || '', menuUrl: menuUrl || @js(route('menu')), historyMode: 'push', scrollToMenu: fromNavbar, updateUrl: true });
                    }
                });

                document.querySelectorAll('[data-storefront-search-form]').forEach((form) => {
                    if (form.dataset.storefrontSearchBound === '1') return;
                    form.dataset.storefrontSearchBound = '1';

                    form.addEventListener('submit', (event) => {
                        if (!document.querySelector('[data-product-grid-container]')) return;
                        event.preventDefault();
                        if (storefrontState.searchTimer) { clearTimeout(storefrontState.searchTimer); storefrontState.searchTimer = null; }
                        const input = form.querySelector('[data-storefront-search-input]');
                        const value = input ? input.value : '';
                        const active = window.__storefrontMenuFilter;
                        if (active) {
                            active.search = value;
                            syncStorefrontSearchInputs(value);
                            updateStorefrontIndicator(value);
                            active.applyFilter(active.category || '', value, { historyMode: 'push', updateUrl: true, scrollToMenu: true });
                        } else {
                            fetchStorefrontGrid({ category: storefrontState.category || '', search: value, menuUrl: menuUrl || @js(route('menu')), historyMode: 'push', scrollToMenu: true, updateUrl: true });
                        }
                    });

                    const input = form.querySelector('[data-storefront-search-input]');
                    if (input && input.dataset.storefrontInputBound !== '1') {
                        input.dataset.storefrontInputBound = '1';
                        input.addEventListener('input', (event) => {
                            if (!document.querySelector('[data-product-grid-container]')) return;
                            const value = event.target.value;
                            storefrontState.search = value;
                            syncStorefrontSearchInputs(value);
                            updateStorefrontIndicator(value);
                            if (storefrontState.searchTimer) clearTimeout(storefrontState.searchTimer);
                            storefrontState.searchTimer = setTimeout(() => {
                                const active = window.__storefrontMenuFilter;
                                if (active) {
                                    active.search = value;
                                    active.applyFilter(active.category || '', value, { historyMode: 'replace', updateUrl: true, scrollToMenu: false });
                                } else {
                                    fetchStorefrontGrid({ category: storefrontState.category || '', search: value, menuUrl: menuUrl || @js(route('menu')), historyMode: 'replace', scrollToMenu: false, updateUrl: true });
                                }
                            }, 300);
                        });
                    }
                });
            }

            document.addEventListener('click', (event) => {
                const link = event.target.closest('[data-scroll-to="reviews"]');
                if (!link) return;
                const reviews = document.getElementById('reviews');
                if (!reviews) return;
                event.preventDefault();
                reviews.scrollIntoView({ behavior: 'smooth', block: 'start' });
                history.replaceState(history.state, '', '#reviews');
            });

            window.storefrontFilter = function (mode, config) {
                config = config || {};
                return {
                    mode: mode || 'menu',
                    menuUrl: config.menuUrl || @js(route('menu')),
                    homeUrl: config.homeUrl || @js(route('home')),
                    category: config.category || '',
                    search: config.search || '',
                    count: config.count ?? null,
                    loading: false,
                    init() {
                        if (this.mode === 'menu') {
                            window.__storefrontMenuFilter = this;
                            storefrontState.category = this.category || '';
                            storefrontState.search = this.search || '';
                            syncStorefrontSearchInputs(storefrontState.search);
                            setStorefrontNavActive(storefrontState.category);
                            updateStorefrontIndicator(storefrontState.search);
                            history.replaceState({ category: storefrontState.category, search: storefrontState.search }, '', window.location.href);
                            bindStorefrontFilterLinks(this.menuUrl);

                            window.addEventListener('popstate', () => {
                                const params = new URLSearchParams(window.location.search);
                                const category = params.get('category') || '';
                                const search = params.get('search') || '';
                                this.applyFilter(category, search, { historyMode: null, updateUrl: false, scrollToMenu: false });
                            });

                            window.addEventListener('storefront-filter-updated', (event) => {
                                const detail = event.detail || {};
                                this.category = detail.category || '';
                                this.search = detail.search || '';
                                if (typeof detail.count === 'number') this.count = detail.count;
                            });
                        }

                        if (this.mode === 'nav') {
                            if (config.isMenuPage && document.querySelector('[data-product-grid-container]')) {
                                bindStorefrontFilterLinks(this.menuUrl);
                            }
                            window.addEventListener('storefront-filter-updated', () => {
                                setStorefrontNavActive(storefrontState.category || '');
                                syncStorefrontSearchInputs(storefrontState.search || '');
                                updateStorefrontIndicator(storefrontState.search || '');
                            });
                        }
                    },
                    isActiveCategory(value) {
                        return (this.category || '') === (value || '');
                    },
                    categoryClass(value) {
                        return this.isActiveCategory(value)
                            ? 'bg-zeus-pink text-white shadow-md'
                            : 'bg-white hover:bg-amber-100/80 text-zeus-chocolate border border-amber-200';
                    },
                    selectCategory(value, options = {}) {
                        this.applyFilter(value || '', this.search || '', {
                            historyMode: 'push',
                            updateUrl: true,
                            scrollToMenu: !!(options && options.scroll),
                        });
                    },
                    applyFilter(category, search, options = {}) {
                        const opts = options || {};
                        this.loading = true;
                        return fetchStorefrontGrid({
                            category: category || '',
                            search: search || '',
                            menuUrl: this.menuUrl,
                            historyMode: opts.historyMode ?? 'push',
                            scrollToMenu: !!opts.scrollToMenu,
                            updateUrl: opts.updateUrl !== false,
                        }).finally(() => {
                            this.loading = false;
                            this.category = storefrontState.category;
                            this.search = storefrontState.search;
                            if (typeof storefrontState.count === 'number') this.count = storefrontState.count;
                        });
                    },
                    onSearchInput(event) {
                        const value = event && event.target ? event.target.value : '';
                        this.search = value;
                        storefrontState.search = value;
                        syncStorefrontSearchInputs(value);
                        updateStorefrontIndicator(value);
                        if (storefrontState.searchTimer) clearTimeout(storefrontState.searchTimer);
                        storefrontState.searchTimer = setTimeout(() => {
                            this.applyFilter(this.category || '', value, { historyMode: 'replace', updateUrl: true, scrollToMenu: false });
                        }, 300);
                    },
                    onSearchSubmit(event) {
                        if (event) event.preventDefault();
                        if (storefrontState.searchTimer) { clearTimeout(storefrontState.searchTimer); storefrontState.searchTimer = null; }
                        const input = event && event.target ? event.target.querySelector('[data-storefront-search-input]') : null;
                        const value = input ? input.value : (this.search || '');
                        this.search = value;
                        syncStorefrontSearchInputs(value);
                        updateStorefrontIndicator(value);
                        this.applyFilter(this.category || '', value, { historyMode: 'push', updateUrl: true, scrollToMenu: true });
                    },
                    clearSearch() {
                        if (storefrontState.searchTimer) { clearTimeout(storefrontState.searchTimer); storefrontState.searchTimer = null; }
                        this.search = '';
                        syncStorefrontSearchInputs('');
                        updateStorefrontIndicator('');
                        this.applyFilter(this.category || '', '', { historyMode: 'push', updateUrl: true, scrollToMenu: false });
                    },
                };
            };
        })();
    </script>

    <script>
        (function () {
            const notifyQueue = [];

            window.zeusNotifications = function (initial) {
                return {
                    items: [],
                    initialized: false,
                    init() {
                        if (this.initialized) return;
                        this.initialized = true;
                        window.notify = (message, type = 'success') => this.push(type, message);
                        (initial || []).forEach(n => this.push(n.type || 'success', n.message));
                        notifyQueue.splice(0).forEach(n => this.push(n.type, n.message));
                    },
                    push(type, message) {
                        if (!message) return;
                        type = type || 'success';
                        if (this.items.some(i => i.message === message && i.type === type && i.visible !== false)) {
                            return;
                        }
                        const id = Date.now() + Math.random();
                        this.items.push({ id, type, message, visible: false });
                        requestAnimationFrame(() => {
                            const item = this.items.find(i => i.id === id);
                            if (item) item.visible = true;
                        });
                        setTimeout(() => this.remove(id), 4000);
                    },
                    remove(id) {
                        const item = this.items.find(i => i.id === id);
                        if (!item || !item.visible) {
                            this.items = this.items.filter(i => i.id !== id);
                            return;
                        }
                        item.visible = false;
                        setTimeout(() => {
                            this.items = this.items.filter(i => i.id !== id);
                        }, 320);
                    }
                };
            };

            window.notify = window.notify || function (message, type) {
                notifyQueue.push({ message, type: type || 'success' });
            };

            function getCsrfToken() {
                const el = document.querySelector('meta[name="csrf-token"]');
                return el ? el.getAttribute('content') : '';
            }

            async function submitCartForm(form, submitter, options = {}) {
                const button = submitter || form.querySelector('[type="submit"], button:not([type])');
                if (form.dataset.submitting === '1') {
                    return { success: false, data: null, status: 0, skipped: true };
                }
                form.dataset.submitting = '1';
                if (button) button.disabled = true;

                try {
                    const formData = new FormData(form);
                    const method = (form.getAttribute('method') || 'POST').toUpperCase();
                    const url = form.getAttribute('action');

                    let data = null;
                    let status = 0;
                    const headers = {
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    };

                    if (window.axios) {
                        const response = await window.axios.request({
                            url,
                            method,
                            data: formData,
                            headers,
                            validateStatus: () => true
                        });
                        data = response.data;
                        status = response.status;
                    } else {
                        const response = await fetch(url, {
                            method,
                            headers,
                            body: formData,
                            credentials: 'same-origin'
                        });
                        status = response.status;
                        try {
                            data = await response.json();
                        } catch (err) {
                            data = { success: false, message: 'Something went wrong. Please try again.' };
                        }
                    }

                    const success = !!(data && data.success);
                    const silentSuccess = !!(success && (options.silentSuccess || form.dataset.cartSilentSuccess === '1'));
                    const redirectUrl = success && typeof data.redirect_url === 'string'
                        ? data.redirect_url
                        : null;
                    if (data && data.message && !redirectUrl) {
                        if (!success || !silentSuccess) {
                            window.notify(data.message, success ? 'success' : 'error');
                        }
                    } else if (!success) {
                        window.notify('Something went wrong. Please try again.', 'error');
                    }

                    if (data) {
                        window.dispatchEvent(new CustomEvent('cart-updated', { detail: data }));

                        if (typeof data.drawer_html === 'string') {
                            const drawer = document.getElementById('cart-drawer-content');
                            if (drawer) drawer.innerHTML = data.drawer_html;
                        }

                        if (typeof data.cart_page_html === 'string') {
                            const cartPage = document.getElementById('cart-page-content');
                            if (cartPage) cartPage.innerHTML = data.cart_page_html;
                        }
                    }

                    if (redirectUrl) {
                        window.location.assign(redirectUrl);
                    }

                    return { success, data, status };
                } catch (error) {
                    window.notify('Unable to update your basket right now. Please try again.', 'error');
                    return { success: false, data: null, status: 0, error };
                } finally {
                    form.dataset.submitting = '0';
                    if (button) button.disabled = false;
                }
            }

            async function submitCartAction({ url, method = 'POST', fields = {}, button = null, silentSuccess = false }) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = url;
                form.dataset.cartForm = 'action';
                if (silentSuccess) {
                    form.dataset.cartSilentSuccess = '1';
                }
                form.style.display = 'none';

                const token = document.createElement('input');
                token.type = 'hidden';
                token.name = '_token';
                token.value = getCsrfToken();
                form.appendChild(token);

                if (method && method.toUpperCase() !== 'POST' && method.toUpperCase() !== 'GET') {
                    const methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    methodInput.value = method.toUpperCase();
                    form.appendChild(methodInput);
                }

                Object.keys(fields || {}).forEach((key) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = fields[key];
                    form.appendChild(input);
                });

                document.body.appendChild(form);
                try {
                    return await submitCartForm(form, button, { silentSuccess });
                } finally {
                    form.remove();
                }
            }

            window.productCartControl = function (config) {
                return {
                    productId: Number(config.productId),
                    itemId: config.itemId ? Number(config.itemId) : null,
                    quantity: Number(config.quantity || 0),
                    max: Number(config.max || 0),
                    addUrl: config.addUrl,
                    updateUrlTemplate: config.updateUrlTemplate,
                    removeUrlTemplate: config.removeUrlTemplate,
                    loading: false,
                    init() {
                        window.addEventListener('cart-updated', (event) => this.syncFromDetail(event.detail || {}));
                    },
                    syncFromDetail(detail) {
                        const items = detail.cart_items;
                        if (!items || typeof items !== 'object') {
                            return;
                        }
                        const key = String(this.productId);
                        const entry = items[key] ?? items[this.productId];
                        if (entry) {
                            this.itemId = Number(entry.item_id);
                            this.quantity = Number(entry.quantity || 0);
                        } else {
                            this.itemId = null;
                            this.quantity = 0;
                        }
                    },
                    async addToBasket() {
                        if (this.loading || this.max <= 0 || this.quantity > 0) return;
                        this.loading = true;
                        try {
                            await submitCartAction({
                                url: this.addUrl,
                                method: 'POST',
                                fields: { product_id: this.productId, quantity: 1 },
                                silentSuccess: false
                            });
                        } finally {
                            this.loading = false;
                        }
                    },
                    async increment() {
                        if (this.loading) return;
                        if (!this.itemId) return;
                        if (this.quantity >= this.max) {
                            window.notify('Only ' + this.max + ' available', 'error');
                            return;
                        }
                        this.loading = true;
                        try {
                            const result = await submitCartAction({
                                url: this.updateUrlTemplate.replace('__ID__', this.itemId),
                                method: 'PATCH',
                                fields: { quantity: this.quantity + 1 },
                                silentSuccess: true
                            });
                            if (result && result.success) {
                                const items = result.data && result.data.cart_items ? result.data.cart_items : null;
                                const entry = items ? (items[String(this.productId)] ?? items[this.productId]) : null;
                                const finalQty = entry ? Number(entry.quantity || 0) : this.quantity;
                                if (this.max > 0 && finalQty >= this.max) {
                                    window.notify('Only ' + this.max + ' available', 'error');
                                }
                            }
                        } finally {
                            this.loading = false;
                        }
                    },
                    async decrement() {
                        if (this.loading || !this.itemId || this.quantity <= 0) return;
                        this.loading = true;
                        try {
                            if (this.quantity <= 1) {
                                await submitCartAction({
                                    url: this.removeUrlTemplate.replace('__ID__', this.itemId),
                                    method: 'DELETE',
                                    fields: {},
                                    silentSuccess: true
                                });
                            } else {
                                await submitCartAction({
                                    url: this.updateUrlTemplate.replace('__ID__', this.itemId),
                                    method: 'PATCH',
                                    fields: { quantity: this.quantity - 1 },
                                    silentSuccess: true
                                });
                            }
                        } finally {
                            this.loading = false;
                        }
                    }
                };
            };

            document.addEventListener('submit', function (event) {
                const form = event.target.closest('form[data-cart-form]');
                if (!form) return;
                event.preventDefault();
                submitCartForm(form, event.submitter);
            }, true);
        })();
    </script>

    <!-- STICKY BOTTOM CART BAR (PHONES ONLY) -->
    <div x-cloak x-show="cartCount > 0"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="translate-y-full opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-full opacity-0"
        class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-zeus-cream-light/95 backdrop-blur-md border-t border-amber-200/80 px-4 py-2.5 pb-[calc(0.625rem+env(safe-area-inset-bottom,0px))] shadow-[0_-4px_20px_rgba(42,23,15,0.12)]">
        <div class="flex items-center justify-between gap-3 max-w-md mx-auto">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="relative w-10 h-10 rounded-full bg-zeus-pink-light flex items-center justify-center shrink-0 text-zeus-pink">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span class="absolute -top-1 -right-1 bg-zeus-yellow text-zeus-chocolate text-[10px] font-black w-4 h-4 rounded-full flex items-center justify-center border border-white"
                          x-text="cartCount">
                        {{ $cartTotals['item_count'] ?? 0 }}
                    </span>
                </div>
                <div class="truncate">
                    <p class="text-xs font-black text-zeus-chocolate truncate">
                        <span x-text="cartCount">{{ $cartTotals['item_count'] ?? 0 }}</span>
                        <span x-text="cartCount === 1 ? 'item' : 'items'">{{ ($cartTotals['item_count'] ?? 0) === 1 ? 'item' : 'items' }}</span>
                    </p>
                    <p class="text-sm font-black text-zeus-pink">
                        E£<span x-text="cartTotal">{{ number_format($cartTotals['total'] ?? $cartTotals['subtotal'] ?? 0, 2) }}</span>
                    </p>
                </div>
            </div>

            <button type="button" @click="cartOpen = true"
                class="flex items-center justify-center gap-1.5 bg-zeus-pink hover:bg-zeus-pink-hover text-white text-xs font-black uppercase tracking-wider px-4 py-2 rounded-full shadow-md active:scale-95 transition-all shrink-0 min-h-[44px]">
                <span>View basket</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>
    </div>
</body>

</html>
