<!DOCTYPE html>
<html lang="en" class="h-full bg-[#eef1fa]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ setting('restaurant_name', 'Restaurant365') }}</title>
    <link rel="icon" type="image/png" href="/images/restaurant365-favicon.png?v=3">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
@php
    $user = auth()->user();
    $accessibleBranches = \App\Services\BranchContextService::accessibleBranches($user);
    $activeBranchId = \App\Services\BranchContextService::activeBranchId($user);
    $activeBranch = $accessibleBranches->firstWhere('id', $activeBranchId);
    $unreadCount = \App\Models\AppNotification::unread()
        ->where(fn($q) => $q->whereNull('branch_id')->orWhere('branch_id', $activeBranchId))
        ->where(fn($q) => $q->whereNull('user_id')->orWhere('user_id', $user?->id))
        ->count();
    $recentNotifs = \App\Models\AppNotification::query()
        ->where(fn($q) => $q->whereNull('branch_id')->orWhere('branch_id', $activeBranchId))
        ->where(fn($q) => $q->whereNull('user_id')->orWhere('user_id', $user?->id))
        ->latest()->limit(6)->get();

    // Note: Cashier screen (/pos) intentionally removed from sidebar per user request.
    // Accessed via the prominent indigo/blue-gradient "Enter POS Screen →" button in the top bar / dashboard.
    $navGroups = [
        'Operations' => [
            ['Dashboard', 'dashboard', 'home', 'dashboard.view', 'dashboard'],
            ['Kitchen Display', 'kds.index', 'chef-hat', 'kds.access', 'kds*'],
            ['Waiter Panel', 'waiter.index', 'concierge-bell', 'waiter.access', 'waiter*'],
            ['Customer Display', 'pos.customer-display', 'monitor', 'pos.access', 'pos/customer-display'],
            ['Tables & Floor', 'tables.index', 'grid-3x3', 'tables.view', 'tables*'],
            ['Orders', 'orders.index', 'receipt', 'orders.view', 'orders*'],
            ['Reservations', 'reservations.index', 'calendar-check', 'reservations.manage', 'reservations*'],
            ['Delivery', 'delivery.index', 'truck', 'delivery.manage', 'delivery*'],
        ],
        'Menu & Stock' => [
            ['Dishes Menu', 'menu.index', 'utensils', 'menu.view', 'menu*'],
            ['Inventory Stock', 'inventory.index', 'boxes', 'inventory.view', 'inventory'],
            ['Beverages & Retail', 'inventory.retail', 'cup-soda', 'inventory.view', 'inventory/retail*'],
            ['Recipes & Costing', 'recipes.index', 'book-open', 'inventory.view', 'recipes*'],
            ['Suppliers', 'suppliers.index', 'building-2', 'purchasing.view', 'suppliers*'],
            ['Purchase Orders', 'purchases.index', 'clipboard-list', 'purchasing.view', 'purchases*'],
            ['Stock Transfers', 'transfers.index', 'arrow-left-right', 'inventory.view', 'transfers*'],
        ],
        'Finance & Billing' => [
            ['Invoices & Payments', 'billing.invoices', 'file-text', 'billing.view', 'billing/invoices*'],
            ['Refunds & Notes', 'billing.refunds', 'rotate-ccw', 'billing.view', 'billing/refunds*'],
            ['Register & Shift', 'shifts.index', 'banknote', 'cash_shifts.manage', 'shifts*'],
            ['Expenses Ledger', 'expenses.index', 'wallet', 'expenses.view', 'expenses*'],
        ],
        'People & Reports' => [
            ['Customer CRM', 'customers.index', 'users', 'customers.view', 'customers*'],
            ['Staff & Attendance', 'staff.index', 'badge-check', 'staff.view', 'staff*'],
            ['Reports & Analytics', 'reports.index', 'bar-chart-3', 'reports.view', 'reports*'],
        ],
        'Administration' => [
            ['Branches', 'branches.index', 'store', 'branches.view', 'branches*'],
            ['Users & Roles', 'users.index', 'shield-check', 'users.manage', 'users*'],
            ['Audit Logs', 'audit.index', 'history', 'audit.view', 'audit*'],
            ['Bill & KOT Designer', 'print-designer.index', 'palette', 'settings.manage', 'settings/print-designer*'],
            ['Settings', 'settings.index', 'settings', 'settings.manage', 'settings'],
        ],
    ];
@endphp
<body class="h-full overflow-x-clip bg-[#eef1fa] text-slate-900"
      x-data="{
          sidebarOpen: false,
          toasts: [],
          addToast(msg, type = 'success') {
              const id = Date.now() + Math.random();
              this.toasts.push({ id, msg, type });
              setTimeout(() => this.toasts = this.toasts.filter(t => t.id !== id), 4000);
          }
      }"
      @r365-toast.window="addToast($event.detail.message, $event.detail.type)">

    {{-- Mobile Backdrop --}}
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-[#14143a]/50 backdrop-blur-[1px] lg:hidden no-print"></div>

    {{-- Clean Sidebar with Restaurant365 Logo & Indigo Active Pill --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-50 flex w-60 flex-col border-r border-indigo-100 bg-white text-slate-700 shadow-sm transition-transform duration-200 ease-out no-print">
        {{-- Brand Logo Header --}}
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-indigo-50 px-4">
            <a href="{{ $user->homeRoute() }}" class="min-w-0">
                <x-brand-logo :compact="true" />
            </a>
            <button @click="sidebarOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-indigo-50 hover:text-indigo-700 lg:hidden">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>

        {{-- Accordion Navigation (persists exact scroll position & group state across clicks) --}}
        <nav id="r365-sidebar-nav" class="slim-scroll flex-1 space-y-3 overflow-y-auto px-3 py-4">
            @foreach($navGroups as $groupLabel => $links)
                @php
                    $visibleLinks = array_filter($links, fn($l) => $user->hasPermission($l[3]));
                    $groupKey = 'r365_nav_grp_' . \Illuminate\Support\Str::slug($groupLabel);
                @endphp
                @if(count($visibleLinks))
                    <div x-data="{
                        open: sessionStorage.getItem('{{ $groupKey }}') !== '0',
                        toggle() {
                            this.open = !this.open;
                            try { sessionStorage.setItem('{{ $groupKey }}', this.open ? '1' : '0'); } catch (e) {}
                        }
                    }">
                        <button type="button" @click="toggle()"
                                class="mb-1 flex w-full items-center justify-between px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 transition hover:text-indigo-600">
                            <span>{{ $groupLabel }}</span>
                            <i data-lucide="chevron-down" class="h-3 w-3 transition-transform" :class="open ? '' : '-rotate-90'"></i>
                        </button>
                        <div x-show="open" class="space-y-0.5">
                            @foreach($visibleLinks as [$label, $routeName, $icon, $perm, $pattern])
                                @php $isActive = request()->is($pattern) || request()->routeIs($routeName); @endphp
                                <a href="{{ route($routeName) }}"
                                   @if($isActive) data-r365-active="1" @endif
                                   class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-[13px] font-semibold transition {{ $isActive ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-sm' : 'text-slate-600 hover:bg-indigo-50/70 hover:text-indigo-900' }}">
                                    <i data-lucide="{{ $icon }}" class="h-4 w-4 shrink-0 {{ $isActive ? 'text-white' : 'text-indigo-400' }}"></i>
                                    <span class="truncate">{{ $label }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach

            <div class="border-t border-indigo-50 pt-3">
                <a href="{{ route('online.menu') }}" target="_blank"
                   class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-[13px] font-semibold text-slate-600 transition hover:bg-indigo-50/70 hover:text-indigo-900">
                    <i data-lucide="external-link" class="h-4 w-4 shrink-0 text-indigo-400"></i>
                    <span class="truncate">Digital Menu</span>
                </a>
            </div>
        </nav>
        <script>
        (function () {
            const KEY = 'r365_sidebar_scroll';
            const nav = document.getElementById('r365-sidebar-nav');
            if (!nav) return;

            const restore = () => {
                try {
                    const saved = sessionStorage.getItem(KEY);
                    if (saved !== null) {
                        nav.scrollTop = parseInt(saved, 10) || 0;
                    } else {
                        const active = nav.querySelector('[data-r365-active="1"]');
                        if (active) active.scrollIntoView({ block: 'center', behavior: 'instant' });
                    }
                } catch (e) {}
            };

            const save = () => {
                try { sessionStorage.setItem(KEY, String(nav.scrollTop)); } catch (e) {}
            };

            // Restore immediately before paint to eliminate jump/flicker
            restore();
            requestAnimationFrame(restore);
            document.addEventListener('DOMContentLoaded', () => requestAnimationFrame(restore));

            nav.addEventListener('scroll', save, { passive: true });
            nav.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', save);
            });
            window.addEventListener('beforeunload', save);
        })();
        </script>
    </aside>

    {{-- Main Wrapper --}}
    <div class="flex min-h-full min-w-0 flex-col lg:pl-60">
        {{-- Topbar (with quick icon strip + prominent blue-gradient "Enter POS Screen →" CTA) --}}
        <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-indigo-100 bg-white/95 px-4 backdrop-blur-xs sm:px-6 no-print">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <button @click="sidebarOpen = true" class="rounded-lg p-1.5 text-slate-600 hover:bg-indigo-50 lg:hidden" aria-label="Open menu">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>
                <form action="{{ route('orders.index') }}" method="GET" class="relative hidden max-w-xs flex-1 sm:block">
                    <i data-lucide="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400"></i>
                    <input type="text" name="search" placeholder="Search orders, items, or customers..."
                           class="w-full rounded-lg border border-indigo-100 bg-[#f6f7fd] py-1.5 pl-9 pr-3 text-xs text-slate-800 placeholder-slate-400 transition focus:border-indigo-400 focus:bg-white focus:outline-none">
                </form>
                <span class="truncate text-sm font-bold text-slate-900 sm:hidden">@yield('title', 'Dashboard')</span>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                {{-- Subtle Branch & Date metadata --}}
                <div class="hidden items-center gap-2 text-xs text-slate-500 xl:flex">
                    @if($accessibleBranches->count() > 1)
                        <form action="{{ route('branch.switch') }}" method="POST">
                            @csrf
                            <select name="branch_id" onchange="this.form.submit()"
                                    class="cursor-pointer rounded-md border-0 bg-transparent py-0.5 pr-5 text-xs font-semibold text-indigo-900 hover:text-indigo-700 focus:ring-0">
                                @foreach($accessibleBranches as $b)
                                    <option value="{{ $b->id }}" @selected($b->id === $activeBranchId)>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </form>
                    @elseif($activeBranch)
                        <span class="font-semibold text-indigo-900">{{ $activeBranch->name }}</span>
                    @endif
                    <span class="text-slate-300">•</span>
                    <span>{{ now()->format('D, d M Y') }}</span>
                </div>

                {{-- Prominent Blue/Indigo Gradient Enter POS Screen CTA (Always visible on md+ and Dashboard) --}}
                @if($user->hasPermission('pos.access'))
                    <a href="{{ route('pos.index') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg bg-gradient-to-r from-indigo-600 to-violet-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:from-indigo-700 hover:to-violet-700">
                        <i data-lucide="shopping-cart" class="h-3.5 w-3.5"></i>
                        <span class="hidden sm:inline">Enter POS Screen</span>
                        <span class="sm:hidden">POS</span>
                        <i data-lucide="arrow-right" class="hidden h-3.5 w-3.5 sm:inline"></i>
                    </a>
                @endif

                {{-- Notifications Dropdown --}}
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="relative rounded-lg p-2 text-slate-600 hover:bg-indigo-50" aria-label="Notifications">
                        <i data-lucide="bell" class="h-[18px] w-[18px]"></i>
                        @if($unreadCount > 0)
                            <span class="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[9px] font-bold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                        @endif
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false"
                         class="absolute right-0 mt-2 w-80 max-w-[90vw] rounded-xl border border-indigo-100 bg-white shadow-xl">
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-2.5">
                            <span class="text-xs font-bold text-slate-800">Notifications</span>
                            <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View all</a>
                        </div>
                        <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                            @forelse($recentNotifs as $n)
                                <a href="{{ $n->link ?: route('notifications.index') }}" class="block px-4 py-2.5 hover:bg-indigo-50/40 {{ !$n->read_at ? 'bg-indigo-50/30' : '' }}">
                                    <div class="text-xs font-semibold text-slate-900">{{ $n->title }}</div>
                                    <div class="mt-0.5 line-clamp-2 text-[11px] text-slate-600">{{ $n->message }}</div>
                                    <div class="mt-1 text-[10px] text-slate-400">{{ $n->created_at->diffForHumans() }}</div>
                                </a>
                            @empty
                                <div class="px-4 py-6 text-center text-xs text-slate-500">No notifications yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- User Menu (kept as header > div:last-child > div:last-child > button for Playwright) --}}
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="flex items-center gap-2.5 rounded-lg px-1.5 py-1 hover:bg-indigo-50">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-indigo-600 to-cyan-500 text-[11px] font-bold text-white shadow-xs">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                        <div class="hidden text-left sm:block">
                            <div class="text-xs font-bold leading-tight text-slate-900">{{ $user->name }}</div>
                            <div class="text-[10px] leading-tight text-indigo-600">{{ $user->role?->name }}</div>
                        </div>
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false"
                         class="absolute right-0 mt-2 w-52 rounded-xl border border-indigo-100 bg-white py-1 shadow-xl">
                        <div class="border-b border-slate-100 px-3 py-2 sm:hidden">
                            <div class="truncate text-xs font-bold text-slate-900">{{ $user->name }}</div>
                            <div class="truncate text-[11px] text-slate-500">{{ $user->email }}</div>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-indigo-50">
                            <i data-lucide="user" class="h-3.5 w-3.5"></i> Profile &amp; Security
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-rose-600 hover:bg-rose-50">
                                <i data-lucide="log-out" class="h-3.5 w-3.5"></i> Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Page Content --}}
        <main class="min-w-0 flex-1 overflow-x-clip px-4 py-5 sm:px-6">
            @if(!request()->routeIs('dashboard', 'inventory.retail'))
                <div class="mb-4 hidden sm:block no-print">
                    <h1 class="text-xl font-bold tracking-tight text-[#1a1c42]">@yield('title')</h1>
                </div>
            @endif

            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 no-print">
                    <div class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 shrink-0"></i><span>{{ session('success') }}</span></div>
                    <button @click="show = false" class="text-emerald-600 hover:text-emerald-900"><i data-lucide="x" class="h-4 w-4"></i></button>
                </div>
            @endif
            @if(session('error'))
                <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 no-print">
                    <div class="flex items-center gap-2"><i data-lucide="alert-circle" class="h-4 w-4 shrink-0"></i><span>{{ session('error') }}</span></div>
                    <button @click="show = false" class="text-rose-600 hover:text-rose-900"><i data-lucide="x" class="h-4 w-4"></i></button>
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 no-print">
                    <div class="font-semibold">Please fix the following errors:</div>
                    <ul class="mt-1 list-disc pl-5 text-xs">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- Toast Container --}}
    <div class="fixed bottom-4 right-4 z-[60] flex flex-col gap-2 no-print">
        <template x-for="t in toasts" :key="t.id">
            <div x-transition
                 :class="t.type === 'error' ? 'bg-rose-600' : (t.type === 'warning' ? 'bg-amber-600' : 'bg-[#1c1d52]')"
                 class="flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium text-white shadow-lg">
                <span x-text="t.msg"></span>
            </div>
        </template>
    </div>

    @stack('scripts')
</body>
</html>
