<!DOCTYPE html>
<html lang="en" class="h-full bg-[#eef1fa]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Cashier — {{ setting('restaurant_name', 'Restaurant365') }}</title>
    <link rel="icon" type="image/png" href="/images/restaurant365-favicon.png?v=3">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $user = auth()->user();
    $activeBranch = \App\Models\Branch::find($branchId);
    $runningOrdersData = $activeOrders->map(fn ($o) => [
        'id' => $o->id,
        'order_number' => $o->order_number,
        'order_type' => $o->order_type,
        'table_label' => $o->table?->table_number ? ('T' . $o->table->table_number) : ucfirst(str_replace('_', ' ', $o->order_type)),
        'customer_name' => $o->customer?->name ?? 'Walk-in',
        'status' => $o->status,
        'items_count' => (int) ($o->items_count ?? 0),
        'grand_total' => (float) $o->grand_total,
        'is_priority' => (bool) $o->is_priority,
        'created_at_time' => $o->created_at?->format('H:i'),
        'order_url' => route('orders.show', $o),
    ])->values()->all();
    $drawerLinks = [
        ['Dashboard', 'dashboard', 'home', 'dashboard.view'],
        ['Kitchen Display', 'kds.index', 'chef-hat', 'kds.access'],
        ['Waiter Panel', 'waiter.index', 'concierge-bell', 'waiter.access'],
        ['Customer Display', 'pos.customer-display', 'monitor', 'pos.access'],
        ['Tables & Floor', 'tables.index', 'grid-3x3', 'tables.view'],
        ['Orders', 'orders.index', 'receipt', 'orders.view'],
        ['Reservations', 'reservations.index', 'calendar-check', 'reservations.manage'],
        ['Delivery', 'delivery.index', 'truck', 'delivery.manage'],
        ['Dishes Menu', 'menu.index', 'utensils', 'menu.view'],
        ['Inventory Stock', 'inventory.index', 'boxes', 'inventory.view'],
        ['Beverages & Retail', 'inventory.retail', 'cup-soda', 'inventory.view'],
        ['Register & Shift', 'shifts.index', 'banknote', 'cash_shifts.manage'],
        ['Invoices & Payments', 'billing.invoices', 'file-text', 'billing.view'],
        ['Expenses Ledger', 'expenses.index', 'wallet', 'expenses.view'],
        ['Customer CRM', 'customers.index', 'users', 'customers.view'],
        ['Reports & Analytics', 'reports.index', 'bar-chart-3', 'reports.view'],
        ['Bill & KOT Designer', 'print-designer.index', 'palette', 'settings.manage'],
        ['Settings', 'settings.index', 'settings', 'settings.manage'],
    ];
@endphp
<body class="flex h-full min-h-screen flex-col overflow-x-clip bg-[#eef1fa] text-slate-900"
      x-data="cashierApp()"
      x-init="init()"
      @r365-toast.window="addToast($event.detail.message, $event.detail.type)">

    {{-- Slide-Over Backdrop (Sidebar is ALWAYS hidden by default on Cashier page!) --}}
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-[#14143a]/55 backdrop-blur-[1px]"></div>

    {{-- Hidden-by-default Slide-Over Navigation Drawer --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-indigo-100 bg-white shadow-2xl transition-transform duration-200 ease-out">
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-indigo-50 px-4">
            <a href="{{ $user->homeRoute() }}"><x-brand-logo :compact="true" /></a>
            <button type="button" @click="sidebarOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-indigo-50 hover:text-indigo-700" aria-label="Close menu">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <nav class="slim-scroll flex-1 space-y-0.5 overflow-y-auto p-3">
            @foreach($drawerLinks as [$lbl, $rName, $ic, $perm])
                @if($user->hasPermission($perm))
                    <a href="{{ route($rName) }}" @if($rName === 'pos.customer-display') target="_blank" @endif
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] font-semibold text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-800">
                        <i data-lucide="{{ $ic }}" class="h-4 w-4 text-indigo-500"></i>
                        <span>{{ $lbl }}</span>
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="border-t border-indigo-50 p-3">
            <div class="mb-2 flex items-center gap-2.5 px-2">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-indigo-600 to-cyan-500 text-xs font-bold text-white">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <div class="truncate text-xs font-bold text-slate-900">{{ $user->name }}</div>
                    <div class="truncate text-[10px] text-indigo-600">{{ $user->role?->name }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                    <i data-lucide="log-out" class="h-3.5 w-3.5"></i> Sign Out
                </button>
            </form>
        </div>
    </aside>

    {{-- Deep Navy/Indigo Gradient Cashier Top Header Bar --}}
    <header class="sticky top-0 z-30 flex h-12 shrink-0 items-center justify-between gap-2 border-b-[2px] border-rose-500 bg-gradient-to-r from-[#14143a] via-[#1e215e] to-[#2e1f63] px-2.5 text-white shadow-md sm:px-4">
        <div class="flex min-w-0 items-center gap-2.5">
            {{-- Three Bars Menu Toggle Button --}}
            <button type="button" @click="sidebarOpen = true" aria-label="Open navigation menu"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/10 text-white ring-1 ring-white/20 transition hover:bg-white/20">
                <i data-lucide="menu" class="h-4 w-4"></i>
            </button>
            <x-brand-logo :dark="true" :compact="true" />
            <span class="hidden items-center gap-1.5 rounded-full bg-white/12 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-indigo-100 ring-1 ring-white/20 md:inline-flex">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                Cashier • {{ $activeBranch?->name ?? 'Main' }}
            </span>
        </div>

        <div class="flex shrink-0 items-center gap-1.5">
            <button type="button" @click="showHeldModal = true"
                    class="inline-flex items-center gap-1 rounded-md bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                <i data-lucide="pause-circle" class="h-3.5 w-3.5 text-amber-300"></i>
                <span class="hidden sm:inline">Held</span> ({{ $heldOrders->count() }})
            </button>
            <a href="{{ route('orders.index') }}"
               class="hidden items-center gap-1 rounded-md bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20 md:inline-flex">
                <i data-lucide="list" class="h-3.5 w-3.5 text-indigo-200"></i>
                Active (<span x-text="runningOrders.length">{{ $activeOrders->count() }}</span>)
            </a>
            <a href="{{ route('pos.customer-display') }}" target="_blank"
               class="inline-flex items-center gap-1 rounded-md bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                <i data-lucide="monitor" class="h-3.5 w-3.5 text-cyan-300"></i>
                <span class="hidden lg:inline">Customer Display</span>
            </a>
            <div class="hidden rounded-md bg-white/10 px-2 py-1 font-mono text-[11px] font-bold text-white ring-1 ring-white/15 xl:block tabular-nums" x-text="clock"></div>
            <button type="button" @click="toggleFullscreen()" title="Fullscreen"
                    class="hidden h-7 w-7 items-center justify-center rounded-md bg-white/10 text-white ring-1 ring-white/15 hover:bg-white/20 sm:flex">
                <i data-lucide="maximize" class="h-3.5 w-3.5"></i>
            </button>
        </div>
    </header>

    {{-- Main Full-Screen Compact 3-Column Workspace: RUNNING ORDERS (LEFT) | CART (CENTER) | FOOD MENU (RIGHT) --}}
    <main class="grid flex-1 gap-2 p-2 lg:grid-cols-[195px_minmax(0,1.25fr)_minmax(0,1fr)] xl:grid-cols-[205px_minmax(0,1.28fr)_minmax(0,1fr)] lg:overflow-hidden">
        {{-- LEFT RAIL: COMPACT LIVE RUNNING ORDERS (fits 10+ rows) --}}
        <section class="order-3 flex min-h-[240px] min-w-0 flex-col overflow-hidden rounded-xl border border-indigo-100 bg-white shadow-sm lg:order-1 lg:h-[calc(100vh-4.1rem)]">
            <div class="shrink-0 border-b border-indigo-50 bg-[#f8f9fe] px-2 py-1.5">
                <div class="flex items-center justify-between gap-1">
                    <div class="flex min-w-0 items-center gap-1.5">
                        <span class="h-2 w-2 shrink-0 animate-pulse rounded-full bg-emerald-500"></span>
                        <h2 class="truncate text-[13px] font-black uppercase tracking-wide text-[#14153d]">Running</h2>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-extrabold text-white tabular-nums" x-text="filteredRunningOrders.length"></span>
                        <button type="button" @click="fetchRunningOrders()" title="Refresh running orders"
                                class="rounded p-0.5 text-slate-600 transition hover:bg-indigo-100 hover:text-indigo-700">
                            <i data-lucide="refresh-cw" class="h-3.5 w-3.5" :class="loadingOrders ? 'animate-spin' : ''"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-1.5 grid grid-cols-3 gap-0.5 rounded-md bg-indigo-100/70 p-0.5 text-[12px] font-bold">
                    <button type="button" @click="runningFilter = 'all'"
                            :class="runningFilter === 'all' ? 'bg-white text-indigo-800 shadow-xs' : 'text-slate-700 hover:text-indigo-900'"
                            class="rounded py-0.5 transition">All</button>
                    <button type="button" @click="runningFilter = 'dine_in'"
                            :class="runningFilter === 'dine_in' ? 'bg-white text-indigo-800 shadow-xs' : 'text-slate-700 hover:text-indigo-900'"
                            class="rounded py-0.5 transition">Dine</button>
                    <button type="button" @click="runningFilter = 'takeaway'"
                            :class="runningFilter === 'takeaway' ? 'bg-white text-indigo-800 shadow-xs' : 'text-slate-700 hover:text-indigo-900'"
                            class="rounded py-0.5 transition">Take</button>
                </div>
            </div>

            <div class="slim-scroll flex-1 space-y-1 overflow-y-auto p-1.5">
                <template x-if="filteredRunningOrders.length === 0">
                    <div class="flex h-full min-h-[120px] flex-col items-center justify-center px-2 py-6 text-center">
                        <p class="text-sm font-bold text-slate-600">No running orders</p>
                    </div>
                </template>
                <template x-for="ro in filteredRunningOrders" :key="ro.id">
                    <a :href="ro.order_url"
                       :class="ro.is_priority ? 'border-rose-300 bg-rose-50/50 hover:border-rose-400' : 'border-indigo-200/80 bg-white hover:border-indigo-500'"
                       class="block rounded-lg border px-2 py-1 transition hover:bg-indigo-50/50">
                        <div class="flex items-center justify-between gap-1 leading-snug">
                            <div class="flex min-w-0 items-center gap-1">
                                <span class="truncate text-[13.5px] font-extrabold text-[#14153d]" x-text="ro.table_label"></span>
                                <span x-show="ro.is_priority" class="shrink-0 rounded bg-rose-600 px-1 text-[9px] font-bold uppercase text-white">R</span>
                            </div>
                            <span class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold capitalize leading-none"
                                  :class="{
                                      'bg-amber-100 text-amber-800': ro.status === 'pending',
                                      'bg-sky-100 text-sky-800': ro.status === 'accepted' || ro.status === 'preparing',
                                      'bg-emerald-100 text-emerald-800': ro.status === 'ready',
                                      'bg-indigo-100 text-indigo-800': ro.status === 'served'
                                  }"
                                  x-text="ro.status"></span>
                        </div>
                        <div class="flex items-center justify-between gap-1 leading-snug">
                            <span class="truncate text-[11.5px] font-semibold text-slate-700 tabular-nums" x-text="`#${ro.order_number.slice(-5)} • ${ro.items_count}i`"></span>
                            <span class="shrink-0 text-[13px] font-black text-indigo-700 tabular-nums" x-text="Number(ro.grand_total).toLocaleString('en-US', {maximumFractionDigits:0})"></span>
                        </div>
                    </a>
                </template>
            </div>

            <div class="shrink-0 border-t border-indigo-50 bg-[#f8f9fe] p-1.5">
                <a href="{{ route('orders.index') }}"
                   class="flex w-full items-center justify-center gap-1 rounded-md border border-indigo-200 bg-white py-1 text-[12.5px] font-extrabold text-indigo-800 transition hover:bg-indigo-50">
                    All Orders <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                </a>
            </div>
        </section>

        {{-- CENTER MAIN PANEL: COMPACT CASHIER ORDER CART (fits 10+ items!) --}}
        <section class="order-1 flex min-h-[480px] min-w-0 flex-col overflow-hidden rounded-xl border border-indigo-100 bg-white shadow-sm lg:order-2 lg:h-[calc(100vh-4.1rem)]">
            {{-- Compact Order Type Tabs & Guest/Table Selectors --}}
            <div class="shrink-0 border-b border-indigo-50 bg-[#f8f9fe] p-2">
                <div class="grid grid-cols-4 gap-1 rounded-lg bg-indigo-100/60 p-0.5">
                    @foreach(['dine_in' => 'Dine-In', 'takeaway' => 'Takeaway', 'delivery' => 'Delivery', 'online' => 'Online'] as $tKey => $tLbl)
                        <button type="button" @click="orderType = '{{ $tKey }}'"
                                :class="orderType === '{{ $tKey }}' ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'text-slate-600 hover:text-indigo-900'"
                                class="rounded-md py-1 text-[11px] font-bold transition">{{ $tLbl }}</button>
                    @endforeach
                </div>

                <div class="mt-1.5 grid grid-cols-1 gap-1.5 sm:grid-cols-3">
                    <div x-show="orderType === 'dine_in'">
                        <select x-model="tableId" class="r365-input !py-1 !px-2 !text-[11px]">
                            <option value="">Select Table</option>
                            @foreach($tables as $t)
                                <option value="{{ $t->id }}">{{ $t->table_number }} ({{ $t->capacity }}p • {{ ucfirst($t->status) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="orderType === 'dine_in'">
                        <select x-model="waiterId" class="r365-input !py-1 !px-2 !text-[11px]">
                            <option value="">Select Waiter</option>
                            @foreach($waiters as $w)
                                <option value="{{ $w->id }}">{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div :class="orderType === 'dine_in' ? '' : 'sm:col-span-3'">
                        <select x-model="customerId" class="r365-input !py-1 !px-2 !text-[11px]">
                            <option value="">Walk-in Customer</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div x-show="orderType === 'delivery'" class="mt-1.5 grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                    <select x-model="deliveryZoneId" @change="updateDeliveryCharge($event)" class="r365-input !py-1 !px-2 !text-[11px]">
                        <option value="">Select Delivery Zone</option>
                        @foreach($zones as $z)
                            <option value="{{ $z->id }}" data-charge="{{ $z->charge }}">{{ $z->name }} (LKR {{ number_format($z->charge, 0) }})</option>
                        @endforeach
                    </select>
                    <input type="text" x-model="deliveryAddress" placeholder="Delivery address..." class="r365-input !py-1 !px-2 !text-[11px]">
                </div>
            </div>

            {{-- Compact Cart Column Header --}}
            <div class="grid shrink-0 grid-cols-12 border-b border-slate-100 bg-white px-2.5 py-1 text-[9px] font-bold uppercase tracking-wider text-slate-400">
                <div class="col-span-6">Item</div>
                <div class="col-span-3 text-center">Qty</div>
                <div class="col-span-3 text-right">Amount</div>
            </div>

            {{-- Compact Cart Items Scroll Area (10+ rows visible at once!) --}}
            <div class="slim-scroll flex-1 divide-y divide-slate-100 overflow-y-auto px-2.5">
                <template x-if="cart.length === 0">
                    <div class="flex h-full min-h-[160px] flex-col items-center justify-center py-8 text-center">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-500">
                            <i data-lucide="shopping-cart" class="h-6 w-6"></i>
                        </div>
                        <p class="mt-2 text-xs font-bold text-slate-700">Ready for next customer</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Tap any dish on the right panel to add it.</p>
                    </div>
                </template>
                <template x-for="(line, idx) in cart" :key="line.key">
                    <div class="grid grid-cols-12 items-center gap-1 py-1.5">
                        <div class="col-span-6 min-w-0 pr-1">
                            <div class="truncate text-[11.5px] font-bold leading-tight text-slate-900" x-text="line.name"></div>
                            <div class="truncate text-[9.5px] leading-tight text-slate-500">
                                <span x-show="line.variation_name" class="font-semibold text-indigo-600" x-text="line.variation_name"></span>
                                <span x-show="line.modifier_names.length" class="font-medium text-indigo-700" x-text="(line.variation_name ? ' • ' : '') + '+ ' + line.modifier_names.join(', ')"></span>
                                <span x-show="line.special_instructions" class="italic text-amber-700" x-text="' • ' + line.special_instructions"></span>
                            </div>
                        </div>
                        <div class="col-span-3 flex items-center justify-center">
                            <div class="inline-flex items-center rounded border border-indigo-200 bg-indigo-50/40">
                                <button type="button" @click="changeQty(idx, -1)" class="px-1.5 py-0.5 text-[11px] font-extrabold text-indigo-700 hover:bg-indigo-100">−</button>
                                <span class="w-6 text-center text-[11px] font-extrabold text-slate-900 tabular-nums" x-text="line.quantity"></span>
                                <button type="button" @click="changeQty(idx, 1)" class="px-1.5 py-0.5 text-[11px] font-extrabold text-indigo-700 hover:bg-indigo-100">+</button>
                            </div>
                        </div>
                        <div class="col-span-3 flex items-center justify-end gap-1">
                            <span class="whitespace-nowrap text-[11px] font-extrabold text-[#1a1c42] tabular-nums" x-text="Number(lineTotal(line)).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2})"></span>
                            <button type="button" @click="removeLine(idx)" class="shrink-0 rounded p-0.5 text-slate-300 hover:bg-rose-50 hover:text-rose-600" title="Remove item">
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Compact Cart Footer --}}
            <div class="shrink-0 border-t border-indigo-100 bg-[#f8f9fe] p-2">
                <div class="mb-1.5 flex flex-wrap items-center justify-between gap-1.5">
                    <div class="flex items-center gap-1.5">
                        <select x-model="discountType" class="r365-input !w-[74px] !py-1 !px-1.5 !text-[10px]">
                            <option value="fixed">Disc LKR</option>
                            <option value="percent">Disc %</option>
                        </select>
                        <input type="number" min="0" step="any" x-model.number="discountValue" placeholder="0" class="r365-input !w-14 !py-1 !px-1.5 !text-[10px] tabular-nums">
                        <label class="flex items-center gap-1 text-[10px] font-bold text-rose-600">
                            <input type="checkbox" x-model="isPriority" class="h-3.5 w-3.5 rounded border-slate-300 text-rose-600"> Rush
                        </label>
                    </div>
                    <div class="flex flex-wrap gap-2 text-[10px] text-slate-600 tabular-nums">
                        <span>Sub: <strong class="text-slate-900" x-text="Number(subtotal).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})"></strong></span>
                        <span x-show="discountAmount > 0" class="text-emerald-600">Disc: <strong x-text="'-' + Number(discountAmount).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})"></strong></span>
                        <span x-show="serviceChargeAmount > 0">SC: <strong class="text-slate-900" x-text="Number(serviceChargeAmount).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})"></strong></span>
                        <span>Tax: <strong class="text-slate-900" x-text="Number(taxAmount).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})"></strong></span>
                    </div>
                </div>

                <div class="mb-1.5 flex items-center justify-between rounded-xl bg-gradient-to-r from-[#14153d] via-[#1c1d52] to-[#3a1f45] px-3.5 py-2 text-white shadow-sm">
                    <div class="flex items-baseline gap-2">
                        <span class="text-[9px] font-bold uppercase tracking-widest text-indigo-200">Total Payable</span>
                        <span class="text-[10px] text-indigo-200/75" x-text="`${cart.length}i • ${cart.reduce((s,l)=>s+Number(l.quantity),0)}q`"></span>
                    </div>
                    <div class="text-lg font-extrabold tracking-tight tabular-nums sm:text-xl" x-text="window.formatLkr(grandTotal)"></div>
                </div>

                <div class="grid grid-cols-12 gap-1.5">
                    <button type="button" @click="submitOrder(true, false)" :disabled="submitting || cart.length === 0"
                            class="r365-btn-secondary col-span-3 !px-1.5 !py-2 !text-[11px] font-bold">
                        Hold
                    </button>
                    <button type="button" @click="submitOrder(false, false)" :disabled="submitting || cart.length === 0"
                            class="col-span-4 inline-flex items-center justify-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-1.5 py-2 text-[11px] font-bold text-indigo-700 transition hover:bg-indigo-100 disabled:opacity-50">
                        <i data-lucide="chef-hat" class="h-3.5 w-3.5 shrink-0"></i> <span class="truncate">Send to Kitchen</span>
                    </button>
                    <button type="button" @click="openPayment()" :disabled="submitting || cart.length === 0"
                            class="r365-btn-primary col-span-5 !rounded-lg !px-2 !py-2 !text-xs font-bold shadow-sm">
                        Charge &amp; Pay
                    </button>
                </div>
            </div>
        </section>

        {{-- RIGHT PANEL: FOOD MENU BROWSER --}}
        <section class="order-2 flex min-w-0 flex-col gap-2 lg:order-3 lg:h-[calc(100vh-4.1rem)]">
            {{-- Compact Search & Categories --}}
            <div class="r365-card shrink-0 space-y-2 p-2">
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3 top-2 h-3.5 w-3.5 text-slate-400"></i>
                    <input type="text" x-model="search" placeholder="Search menu items or SKU..." class="r365-input !py-1.5 !pl-10 !text-xs">
                </div>
                <div class="slim-scroll flex gap-1 overflow-x-auto pb-0.5">
                    <button type="button" @click="activeCategory = 'all'"
                            :class="activeCategory === 'all' ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'bg-[#f4f6fc] text-slate-700 hover:bg-indigo-50'"
                            class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold transition">All Items</button>
                    @foreach($categories as $cat)
                        <button type="button" @click="activeCategory = {{ $cat->id }}"
                                :class="activeCategory === {{ $cat->id }} ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'bg-[#f4f6fc] text-slate-700 hover:bg-indigo-50'"
                                class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold transition">{{ $cat->name }}</button>
                    @endforeach
                </div>
            </div>

            {{-- Compact Menu Cards Grid --}}
            <div class="slim-scroll flex-1 overflow-y-auto pr-0.5">
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3">
                    <template x-for="item in filteredItems" :key="item.id">
                        <button type="button" @click="selectItem(item)"
                                class="r365-card group flex flex-col overflow-hidden p-0 text-left transition hover:border-indigo-400 hover:shadow-md active:scale-[0.98]">
                            <div class="relative aspect-[4/3] w-full overflow-hidden bg-indigo-50/40">
                                <img :src="item.image" :alt="item.name" class="h-full w-full object-cover transition group-hover:scale-105">
                                <div class="absolute left-1 top-1 flex gap-1">
                                    <span x-show="item.is_veg" class="rounded bg-emerald-600 px-1 py-0.5 text-[8px] font-bold text-white">VEG</span>
                                    <span x-show="item.is_spicy" class="rounded bg-rose-600 px-1 py-0.5 text-[8px] font-bold text-white">SPICY</span>
                                </div>
                            </div>
                            <div class="flex flex-1 flex-col justify-between p-2">
                                <div class="line-clamp-2 text-[11px] font-bold leading-snug text-slate-900" x-text="item.name"></div>
                                <div class="mt-1 flex items-center justify-between">
                                    <span class="text-[11px] font-extrabold text-indigo-700 tabular-nums" x-text="'LKR ' + Number(item.price).toLocaleString()"></span>
                                    <span x-show="item.variations.length || item.modifiers.length" class="text-[9px] font-semibold text-slate-400">Options</span>
                                </div>
                            </div>
                        </button>
                    </template>
                </div>
                <div x-show="filteredItems.length === 0" class="r365-card py-10 text-center text-xs text-slate-500">
                    No menu items match your search.
                </div>
            </div>
        </section>
    </main>

    {{-- Variation / Modifier Modal --}}
    <div x-show="modalItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#14143a]/60 p-4">
        <div @click.outside="modalItem = null" class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900" x-text="modalItem?.name"></h3>
                    <p class="text-xs text-slate-500">Customize portion, add-ons &amp; preparation note</p>
                </div>
                <button @click="modalItem = null" class="text-slate-400 hover:text-slate-700"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>

            <div x-show="modalItem?.variations?.length" class="mt-4">
                <div class="r365-label">Portion Size</div>
                <div class="grid grid-cols-3 gap-2">
                    <template x-for="v in (modalItem?.variations || [])" :key="v.id">
                        <button type="button" @click="selectedVariation = v"
                                :class="selectedVariation?.id === v.id ? 'border-indigo-600 bg-indigo-50 text-indigo-800' : 'border-slate-200 bg-white text-slate-700'"
                                class="rounded-lg border p-2 text-center text-xs font-bold">
                            <div x-text="v.name"></div>
                            <div class="mt-0.5 text-[11px] tabular-nums" x-text="'LKR ' + Number(v.price).toLocaleString()"></div>
                        </button>
                    </template>
                </div>
            </div>

            <div x-show="modalItem?.modifiers?.length" class="mt-4">
                <div class="r365-label">Add-ons &amp; Modifiers</div>
                <div class="grid grid-cols-2 gap-2">
                    <template x-for="m in (modalItem?.modifiers || [])" :key="m.id">
                        <label class="flex cursor-pointer items-center justify-between rounded-lg border border-slate-200 p-2 text-xs hover:bg-indigo-50/40">
                            <span class="flex items-center gap-2">
                                <input type="checkbox" :value="m.id" x-model="selectedModifierIds" class="rounded border-slate-300 text-indigo-600">
                                <span x-text="m.name"></span>
                            </span>
                            <span class="font-semibold text-slate-600 tabular-nums" x-text="m.price > 0 ? '+' + m.price : 'Free'"></span>
                        </label>
                    </template>
                </div>
            </div>

            <div class="mt-4">
                <label class="r365-label">Special Instructions</label>
                <input type="text" x-model="itemNote" placeholder="e.g., Less spicy, no onions..." class="r365-input">
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="modalItem = null" class="r365-btn-secondary">Cancel</button>
                <button type="button" @click="confirmModalItem()" class="r365-btn-primary">Add to Order</button>
            </div>
        </div>
    </div>

    {{-- Payment Modal --}}
    <div x-show="showPayModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#14143a]/60 p-4">
        <div @click.outside="showPayModal = false" class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
            <h3 class="text-base font-bold text-slate-900">Checkout &amp; Payment</h3>
            <div class="mt-2 rounded-xl bg-gradient-to-r from-[#14153d] to-[#3a1f45] p-3.5 text-center text-white">
                <div class="text-[11px] uppercase tracking-wider text-indigo-200">Grand Total</div>
                <div class="text-2xl font-extrabold tabular-nums" x-text="window.formatLkr(grandTotal)"></div>
            </div>

            <div class="mt-4 space-y-2.5">
                <template x-for="(p, idx) in paymentRows" :key="idx">
                    <div class="grid grid-cols-12 items-end gap-2 rounded-xl border border-indigo-100 p-2.5">
                        <div class="col-span-5">
                            <label class="r365-label">Method</label>
                            <select x-model="p.method" class="r365-input !py-1.5 !text-xs">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="qr">QR Payment</option>
                            </select>
                        </div>
                        <div class="col-span-6">
                            <label class="r365-label">Amount (LKR)</label>
                            <input type="number" step="0.01" min="0" x-model.number="p.amount" class="r365-input !py-1.5 !text-xs tabular-nums">
                        </div>
                        <div class="col-span-1 text-right">
                            <button type="button" x-show="paymentRows.length > 1" @click="paymentRows.splice(idx, 1)" class="pb-1.5 text-rose-500">✕</button>
                        </div>
                        <div x-show="p.method === 'cash'" class="col-span-12">
                            <label class="r365-label">Cash Tendered (Change calc)</label>
                            <input type="number" step="0.01" x-model.number="p.tendered_amount" placeholder="Enter tendered cash" class="r365-input !py-1.5 !text-xs tabular-nums">
                        </div>
                    </div>
                </template>
                <button type="button" @click="paymentRows.push({ method: 'card', amount: Math.max(0, +(grandTotal - totalPaymentEntered).toFixed(2)), tendered_amount: 0 })"
                        class="text-xs font-bold text-indigo-600 hover:underline">+ Split / Add another payment method</button>
            </div>

            <div class="mt-4 flex justify-between rounded-lg bg-indigo-50/70 px-3 py-2 text-xs">
                <span>Change Due:</span>
                <strong class="text-emerald-700 tabular-nums" x-text="window.formatLkr(changeDue)"></strong>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="showPayModal = false" class="r365-btn-secondary">Cancel</button>
                <button type="button" @click="submitOrder(false, true)" :disabled="submitting" class="r365-btn-primary">
                    <span x-text="submitting ? 'Processing...' : 'Complete Payment & Send'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Held Orders Modal --}}
    <div x-show="showHeldModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#14143a]/60 p-4">
        <div @click.outside="showHeldModal = false" class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">Held Orders</h3>
                <button @click="showHeldModal = false" class="text-slate-400 hover:text-slate-700"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse($heldOrders as $ho)
                    <div class="flex items-center justify-between py-3">
                        <div>
                            <div class="text-sm font-bold text-slate-900">{{ $ho->order_number }}</div>
                            <div class="text-xs text-slate-500">{{ $ho->items->count() }} items • {{ money($ho->grand_total) }}</div>
                        </div>
                        <form method="POST" action="{{ route('pos.orders.resume', $ho) }}">@csrf
                            <button type="submit" class="r365-btn-primary !py-1.5 !text-xs">Resume &amp; Send</button>
                        </form>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-slate-500">No held orders right now.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Order Success Modal --}}
    <div x-show="successResult" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#14143a]/60 p-4">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                <i data-lucide="check-circle-2" class="h-7 w-7"></i>
            </div>
            <h3 class="mt-3 text-lg font-bold text-slate-900">Order Confirmed!</h3>
            <p class="mt-1 text-xs text-slate-600" x-text="successResult?.message"></p>
            <div class="mt-5 grid grid-cols-2 gap-2">
                <a :href="successResult?.receipt_url" target="_blank" class="r365-btn-secondary !text-xs">Print Receipt</a>
                <a :href="successResult?.kot_url" target="_blank" class="r365-btn-secondary !text-xs">Print KOT</a>
                <a :href="successResult?.order_url" class="r365-btn-secondary col-span-2 !text-xs">View Order Details</a>
                <button type="button" @click="successResult = null" class="r365-btn-primary col-span-2 !text-xs">New Order</button>
            </div>
        </div>
    </div>

    {{-- Toast Container --}}
    <div class="fixed bottom-4 right-4 z-[60] flex flex-col gap-2 no-print">
        <template x-for="t in toasts" :key="t.id">
            <div x-transition :class="t.type === 'error' ? 'bg-rose-600' : 'bg-[#1c1d52]'"
                 class="rounded-xl px-4 py-2.5 text-sm font-medium text-white shadow-lg" x-text="t.msg"></div>
        </template>
    </div>

    <script>
    function cashierApp() {
        return {
            sidebarOpen: false,
            toasts: [],
            clock: '',
            items: @json($items),
            runningOrders: @json($runningOrdersData),
            runningFilter: 'all',
            loadingOrders: false,
            activeCategory: 'all',
            search: '',
            orderType: 'dine_in',
            tableId: @json($preselectTable ?: ''),
            waiterId: '',
            customerId: '',
            deliveryZoneId: '',
            deliveryAddress: '',
            deliveryCharge: 0,
            discountType: 'fixed',
            discountValue: 0,
            isPriority: false,
            taxRate: {{ $taxRate }},
            serviceChargeRate: {{ $serviceChargeRate }},
            cart: [],
            modalItem: null,
            selectedVariation: null,
            selectedModifierIds: [],
            itemNote: '',
            showPayModal: false,
            showHeldModal: false,
            paymentRows: [],
            submitting: false,
            successResult: null,
            _displayCh: null,
            init() {
                this.updateClock();
                setInterval(() => this.updateClock(), 1000);
                setInterval(() => this.fetchRunningOrders(), 15000);
                setTimeout(() => window.refreshIcons(), 100);
                try {
                    this._displayCh = 'BroadcastChannel' in window ? new BroadcastChannel('r365-pos-display') : null;
                } catch (e) {}
                this.$watch('cart', () => this.broadcastDisplay(), { deep: true });
                this.$watch('orderType', () => this.broadcastDisplay());
                this.$watch('discountType', () => this.broadcastDisplay());
                this.$watch('discountValue', () => this.broadcastDisplay());
                this.$watch('deliveryCharge', () => this.broadcastDisplay());
                this.broadcastDisplay();
            },
            updateClock() {
                this.clock = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            },
            toggleFullscreen() {
                if (!document.fullscreenElement) document.documentElement.requestFullscreen?.();
                else document.exitFullscreen?.();
            },
            addToast(msg, type = 'success') {
                const id = Date.now() + Math.random();
                this.toasts.push({ id, msg, type });
                setTimeout(() => this.toasts = this.toasts.filter(t => t.id !== id), 4000);
            },
            broadcastDisplay(override = null) {
                const payload = override || {
                    type: 'cart',
                    order_type: this.orderType,
                    cart: this.cart.map(l => ({
                        key: l.key, name: l.name, variation_name: l.variation_name,
                        modifier_names: l.modifier_names, special_instructions: l.special_instructions,
                        unit_price: l.unit_price, modifier_total: l.modifier_total, quantity: l.quantity
                    })),
                    subtotal: this.subtotal,
                    discount_amount: this.discountAmount,
                    service_charge_amount: this.serviceChargeAmount,
                    tax_amount: this.taxAmount,
                    delivery_charge: this.orderType === 'delivery' ? Number(this.deliveryCharge || 0) : 0,
                    grand_total: this.grandTotal
                };
                try {
                    localStorage.setItem('r365_customer_display', JSON.stringify(payload));
                    this._displayCh?.postMessage(payload);
                } catch (e) {}
            },
            get filteredRunningOrders() {
                if (this.runningFilter === 'all') return this.runningOrders;
                return this.runningOrders.filter(o => o.order_type === this.runningFilter);
            },
            async fetchRunningOrders() {
                this.loadingOrders = true;
                try {
                    const res = await fetch('{{ route("pos.running-orders") }}', {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.runningOrders = data.orders || [];
                        this.$nextTick(() => window.refreshIcons());
                    }
                } catch (e) {
                } finally {
                    this.loadingOrders = false;
                }
            },
            get filteredItems() {
                return this.items.filter(i => {
                    const matchCat = this.activeCategory === 'all' || i.category_id === this.activeCategory;
                    const q = this.search.trim().toLowerCase();
                    const matchSearch = !q || i.name.toLowerCase().includes(q) || (i.sku || '').toLowerCase().includes(q);
                    return matchCat && matchSearch;
                });
            },
            selectItem(item) {
                if (item.variations.length || item.modifiers.length) {
                    this.modalItem = item;
                    this.selectedVariation = item.variations[0] || null;
                    this.selectedModifierIds = [];
                    this.itemNote = '';
                } else {
                    this.pushToCart(item, null, [], '');
                }
            },
            confirmModalItem() {
                const selectedIds = this.selectedModifierIds.map(id => Number(id));
                const mods = (this.modalItem.modifiers || []).filter(m => selectedIds.includes(Number(m.id)));
                this.pushToCart(this.modalItem, this.selectedVariation, mods, this.itemNote);
                this.modalItem = null;
            },
            pushToCart(item, variation, mods, note) {
                const modIds = mods.map(m => m.id).sort();
                const key = `${item.id}-${variation?.id || 0}-${modIds.join(',')}-${note}`;
                const existing = this.cart.find(l => l.key === key);
                if (existing) {
                    existing.quantity += 1;
                    return;
                }
                this.cart.push({
                    key,
                    menu_item_id: item.id,
                    name: item.name,
                    menu_variation_id: variation?.id || null,
                    variation_name: variation?.name || '',
                    unit_price: variation ? Number(variation.price) : Number(item.price),
                    modifier_ids: modIds,
                    modifier_names: mods.map(m => m.name),
                    modifier_total: mods.reduce((s, m) => s + Number(m.price), 0),
                    quantity: 1,
                    special_instructions: note || ''
                });
                this.$nextTick(() => window.refreshIcons());
            },
            changeQty(idx, delta) {
                this.cart[idx].quantity += delta;
                if (this.cart[idx].quantity <= 0) this.cart.splice(idx, 1);
            },
            removeLine(idx) { this.cart.splice(idx, 1); },
            lineTotal(line) { return (line.unit_price + line.modifier_total) * line.quantity; },
            get subtotal() { return this.cart.reduce((s, l) => s + this.lineTotal(l), 0); },
            get discountAmount() {
                const v = Number(this.discountValue || 0);
                if (v <= 0) return 0;
                return this.discountType === 'percent' ? Math.min(this.subtotal, this.subtotal * (v / 100)) : Math.min(this.subtotal, v);
            },
            get taxableBase() { return Math.max(0, this.subtotal - this.discountAmount); },
            get serviceChargeAmount() { return this.orderType === 'dine_in' ? this.taxableBase * (this.serviceChargeRate / 100) : 0; },
            get taxAmount() { return this.taxableBase * (this.taxRate / 100); },
            get grandTotal() { return Math.round((this.taxableBase + this.serviceChargeAmount + this.taxAmount + (this.orderType === 'delivery' ? Number(this.deliveryCharge || 0) : 0)) * 100) / 100; },
            updateDeliveryCharge(ev) {
                const sel = ev?.target?.options?.[ev.target.selectedIndex];
                this.deliveryCharge = Number(sel?.dataset?.charge || 0);
            },
            get totalPaymentEntered() { return this.paymentRows.reduce((s, p) => s + Number(p.amount || 0), 0); },
            get changeDue() {
                return this.paymentRows.reduce((s, p) => p.method === 'cash' && Number(p.tendered_amount) > Number(p.amount) ? s + (Number(p.tendered_amount) - Number(p.amount)) : s, 0);
            },
            openPayment() {
                this.paymentRows = [{ method: 'cash', amount: this.grandTotal, tendered_amount: this.grandTotal }];
                this.showPayModal = true;
            },
            async submitOrder(isHold = false, withPayment = false) {
                if (!this.cart.length) return;
                this.submitting = true;
                try {
                    const payload = {
                        order_type: this.orderType,
                        table_id: this.orderType === 'dine_in' && this.tableId ? Number(this.tableId) : null,
                        waiter_id: this.waiterId ? Number(this.waiterId) : null,
                        customer_id: this.customerId ? Number(this.customerId) : null,
                        delivery_zone_id: this.deliveryZoneId ? Number(this.deliveryZoneId) : null,
                        delivery_address: this.deliveryAddress || null,
                        order_discount_type: this.discountType,
                        order_discount_value: Number(this.discountValue || 0),
                        is_priority: this.isPriority,
                        hold: isHold,
                        idempotency_key: 'pos-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8),
                        items: this.cart.map(l => ({
                            menu_item_id: l.menu_item_id,
                            menu_variation_id: l.menu_variation_id,
                            quantity: l.quantity,
                            modifier_ids: l.modifier_ids,
                            special_instructions: l.special_instructions
                        })),
                        payments: withPayment ? this.paymentRows : []
                    };
                    const res = await fetch('{{ route("pos.orders.store") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Failed to place order');
                    this.showPayModal = false;
                    this.cart = [];
                    this.discountValue = 0;
                    this.successResult = data;
                    this.fetchRunningOrders();
                    this.broadcastDisplay({
                        type: 'confirmed',
                        order_number: data.order?.order_number,
                        grand_total: data.order?.grand_total || 0,
                        message: data.message
                    });
                    this.addToast(data.message, 'success');
                } catch (err) {
                    this.addToast(err.message, 'error');
                } finally {
                    this.submitting = false;
                    setTimeout(() => window.refreshIcons(), 50);
                }
            }
        };
    }
    </script>
</body>
</html>
