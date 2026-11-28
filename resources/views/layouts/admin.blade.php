@props([
    'title' => 'Admin',
    'pretitle' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title . ' - ' : '' }}Zeus Donuts Admin</title>
    @include('partials.favicon')

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Admin Vite Assets (isolated from storefront) -->
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-body min-h-full flex flex-col bg-[#f6f8fb] text-slate-800 antialiased overflow-x-hidden" x-data="{ sidebarOpen: false }">
    <!-- Mobile Sidebar Backdrop -->
    <div
        x-show="sidebarOpen"
        x-cloak
        x-transition:enter="transition-opacity ease-linear duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-30 lg:hidden"
        @click="sidebarOpen = false"
    ></div>

    <!-- Tabler-style Vertical Sidebar -->
    <x-admin.sidebar />

    <!-- Main Content Area -->
    <div class="lg:pl-64 flex flex-col flex-1 min-h-screen">
        <!-- Top Navbar -->
        <x-admin.navbar />

        <!-- Main Body -->
        <main class="flex-1 py-5 md:py-8 px-4 sm:px-6 lg:px-8 max-w-7xl w-full mx-auto space-y-5 md:space-y-6">
            <!-- Flash Message Alerts -->
            @if (session('success'))
                <x-admin.alert type="success">
                    {{ session('success') }}
                </x-admin.alert>
            @endif

            @if (session('error'))
                <x-admin.alert type="error">
                    {{ session('error') }}
                </x-admin.alert>
            @endif

            @if (session('warning'))
                <x-admin.alert type="warning">
                    {{ session('warning') }}
                </x-admin.alert>
            @endif

            @if (session('info'))
                <x-admin.alert type="info">
                    {{ session('info') }}
                </x-admin.alert>
            @endif

            @if ($errors->any())
                <x-admin.alert type="error">
                    <div class="font-semibold mb-1">Please correct the following errors:</div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-admin.alert>
            @endif

            <!-- Page Header -->
            @if (isset($header) || $title)
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 md:gap-4 pb-2 border-b border-slate-200/60">
                    <div>
                        @if ($pretitle)
                            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-0.5">
                                {{ $pretitle }}
                            </div>
                        @endif
                        <h1 class="text-xl md:text-2xl font-bold tracking-tight text-slate-900">
                            {{ $title }}
                        </h1>
                    </div>

                    @if (isset($actions))
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-3 w-full md:w-auto [&>a]:w-full [&>a]:justify-center [&>a]:min-h-[44px] md:[&>a]:w-auto md:[&>a]:min-h-0 [&>button]:w-full [&>button]:justify-center [&>button]:min-h-[44px] md:[&>button]:w-auto md:[&>button]:min-h-0 [&>div]:w-full md:[&>div]:w-auto">
                            {{ $actions }}
                        </div>
                    @endif
                </div>
            @endif

            <!-- Page Content -->
            {{ $slot }}
        </main>

        <!-- Admin Footer -->
        <footer class="mt-auto py-4 md:py-6 px-4 sm:px-6 lg:px-8 border-t border-slate-200/80 bg-white/60 text-[11px] md:text-xs text-slate-400 text-center sm:flex sm:justify-between sm:text-left">
            <p>&copy; {{ date('Y') }} Zeus Donuts. All rights reserved.</p>
            <p class="mt-1 sm:mt-0">Powered by Tabler UI & Laravel</p>
        </footer>
    </div>
</body>
</html>
