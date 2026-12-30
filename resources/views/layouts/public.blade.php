<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Digital Menu') — {{ setting('restaurant_name', 'Restaurant365') }}</title>
    <link rel="icon" type="image/png" href="/images/restaurant365-favicon.png?v=3">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full overflow-x-hidden bg-slate-50 text-slate-900">
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur-xs">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('online.menu') }}" class="flex items-center gap-2.5">
                <x-brand-logo :compact="true" />
            </a>
            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('online.track') }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Track Order</a>
                @auth
                    <a href="{{ auth()->user()->homeRoute() }}" class="r365-btn-secondary !py-1.5 !text-xs">Portal</a>
                @else
                    <a href="{{ route('login') }}" class="r365-btn-secondary !py-1.5 !text-xs">Staff Login</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="mt-16 border-t border-slate-200 bg-slate-900 py-10 text-slate-400">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 text-center sm:flex-row sm:px-6 sm:text-left">
            <div>
                <div class="text-sm font-bold text-white">{{ setting('restaurant_name', 'Restaurant365') }}</div>
                <div class="mt-1 text-xs">{{ setting('address', '42 Galle Road, Colombo 03') }} • {{ setting('phone', '+94 11 234 5678') }}</div>
            </div>
            <div class="text-xs">© {{ date('Y') }} {{ setting('restaurant_name', 'Restaurant365') }}. Prices in {{ setting('currency', 'LKR') }}.</div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
