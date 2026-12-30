<!DOCTYPE html>
<html lang="en" class="h-full bg-[#eef0f8]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Display — {{ setting('restaurant_name', 'Restaurant365') }}</title>
    <link rel="icon" type="image/png" href="/images/restaurant365-favicon.png?v=3">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex h-full min-h-screen flex-col bg-[#eef0f8] text-slate-900" x-data="customerDisplay()" x-init="init()">
    {{-- Deep Navy Header Bar with Red Bottom Accent --}}
    <header class="flex shrink-0 items-center justify-between gap-4 border-b-[3px] border-rose-600 bg-gradient-to-r from-[#14143a] via-[#1c1d4f] to-[#17173f] px-6 py-3 text-white shadow-md">
        <div class="flex min-w-0 items-center gap-3.5">
            <div class="inline-flex shrink-0 items-center rounded-xl bg-white px-2.5 py-1 shadow-sm">
                <img src="/images/restaurant365-logo.png" alt="{{ setting('restaurant_name', 'Restaurant365') }}" class="h-8 w-auto object-contain">
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white ring-1 ring-white/20">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        Customer Display
                    </span>
                </div>
                <div class="mt-0.5 flex flex-wrap items-center gap-3 text-[11px] text-indigo-200/85">
                    <span class="inline-flex items-center gap-1"><i data-lucide="map-pin" class="h-3 w-3"></i> {{ $branch?->address ?: setting('address', 'Colombo 03') }}</span>
                    <span class="inline-flex items-center gap-1"><i data-lucide="phone" class="h-3 w-3"></i> {{ $branch?->phone ?: setting('phone', '+94 11 234 5678') }}</span>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-3">
            <div class="hidden rounded-xl bg-white/10 px-4 py-1.5 text-right ring-1 ring-white/15 sm:block">
                <div class="font-mono text-base font-bold leading-tight tracking-wide text-white tabular-nums" x-text="clock"></div>
                <div class="text-[10px] font-medium text-indigo-200" x-text="dateLabel"></div>
            </div>
            <button type="button" @click="toggleFullscreen()" title="Toggle Fullscreen"
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-white ring-1 ring-white/15 transition hover:bg-white/20">
                <i data-lucide="maximize" class="h-4 w-4"></i>
            </button>
        </div>
    </header>

    {{-- Main Dual-Pane Body --}}
    <main class="grid flex-1 gap-5 p-5 lg:grid-cols-12">
        {{-- Left Pane: Your Order --}}
        <section class="flex min-h-[420px] flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-8">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700">
                        <i data-lucide="shopping-bag" class="h-4 w-4"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Your Order</h2>
                        <p class="text-xs text-slate-400">Live items &amp; pricing</p>
                    </div>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700 tabular-nums"
                      x-text="`${cart.length} Items • ${totalQty} Qty`"></span>
            </div>

            {{-- Empty Welcome State --}}
            <div x-show="cart.length === 0 && !confirmed" class="flex flex-1 flex-col items-center justify-center px-6 py-16 text-center">
                <div class="flex h-24 w-24 items-center justify-center rounded-full bg-indigo-50/70 ring-8 ring-indigo-50/40">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-[#1c1d52] text-white shadow-lg">
                        <i data-lucide="shopping-bag" class="h-7 w-7"></i>
                    </div>
                </div>
                <h3 class="mt-6 text-2xl font-extrabold tracking-tight text-[#1a1c42]">Welcome to {{ setting('restaurant_name', 'Restaurant365') }}</h3>
                <p class="mt-2 text-sm text-slate-500">Your items and live total will appear here as they are added.</p>
                <div class="mt-6 flex flex-wrap justify-center gap-2.5 text-xs font-semibold text-slate-600">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5">
                        <i data-lucide="sparkles" class="h-3.5 w-3.5 text-rose-500"></i> Fast Checkout
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5">
                        <i data-lucide="badge-percent" class="h-3.5 w-3.5 text-indigo-600"></i> Transparent Pricing
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5">
                        <i data-lucide="heart" class="h-3.5 w-3.5 text-rose-500"></i> Thank You for Visiting
                    </span>
                </div>
            </div>

            {{-- Order Confirmed Thank-You State --}}
            <div x-show="confirmed" x-cloak class="flex flex-1 flex-col items-center justify-center px-6 py-16 text-center">
                <div class="flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <i data-lucide="check-circle-2" class="h-10 w-10"></i>
                </div>
                <h3 class="mt-5 text-2xl font-extrabold text-slate-900">Thank You for Your Order!</h3>
                <p class="mt-2 text-sm text-slate-600" x-text="confirmed?.message || 'Your order is being prepared.'"></p>
                <div x-show="confirmed?.order_number" class="mt-4 rounded-xl bg-slate-100 px-5 py-2 font-mono text-lg font-bold text-[#1c1d52]" x-text="confirmed?.order_number"></div>
            </div>

            {{-- Live Item List --}}
            <div x-show="cart.length > 0 && !confirmed" x-cloak class="slim-scroll flex-1 divide-y divide-slate-100 overflow-y-auto px-6 py-2">
                <template x-for="(item, idx) in cart" :key="item.key || idx">
                    <div class="flex items-center justify-between gap-4 py-4">
                        <div class="flex min-w-0 items-center gap-3.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#1c1d52] text-sm font-bold text-white tabular-nums" x-text="item.quantity"></span>
                            <div class="min-w-0">
                                <div class="truncate text-base font-bold text-slate-900" x-text="item.name"></div>
                                <div class="flex flex-wrap gap-2 text-xs text-slate-500">
                                    <span x-show="item.variation_name" class="font-semibold text-indigo-600" x-text="item.variation_name"></span>
                                    <span x-show="item.modifier_names && item.modifier_names.length" x-text="'+ ' + item.modifier_names.join(', ')"></span>
                                    <span x-show="item.special_instructions" class="italic text-amber-700" x-text="item.special_instructions"></span>
                                </div>
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            <div class="text-base font-extrabold text-slate-900 tabular-nums" x-text="formatLkr(lineTotal(item))"></div>
                            <div class="text-xs text-slate-400 tabular-nums" x-text="formatLkr(Number(item.unit_price) + Number(item.modifier_total || 0)) + ' each'"></div>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- Right Pane: Bill Summary --}}
        <aside class="flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-4">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-500">
                    <i data-lucide="receipt" class="h-4 w-4"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Bill Summary</h2>
                    <p class="text-xs text-slate-400" x-text="statusSubtitle"></p>
                </div>
            </div>

            <div class="flex flex-1 flex-col justify-between p-5">
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Items in Cart</div>
                            <div class="mt-1 text-xl font-extrabold text-slate-900 tabular-nums" x-text="totalQty"></div>
                        </div>
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Status</div>
                            <div class="mt-1 text-xl font-extrabold"
                                 :class="confirmed ? 'text-indigo-600' : (cart.length ? 'text-amber-600' : 'text-emerald-600')"
                                 x-text="confirmed ? 'Confirmed' : (cart.length ? 'Active' : 'Ready')"></div>
                        </div>
                    </div>

                    <div x-show="cart.length > 0 && !confirmed" x-cloak class="space-y-2.5 rounded-xl border border-slate-100 bg-slate-50/50 p-4 text-sm">
                        <div class="flex justify-between text-slate-600"><span>Order Type</span><span class="font-bold capitalize text-slate-900" x-text="(orderType || 'dine_in').replace('_', ' ')"></span></div>
                        <div class="flex justify-between text-slate-600"><span>Subtotal</span><span class="font-semibold tabular-nums" x-text="formatLkr(subtotal)"></span></div>
                        <div x-show="discountAmount > 0" class="flex justify-between text-emerald-600"><span>Discount</span><span class="font-semibold tabular-nums" x-text="'-' + formatLkr(discountAmount)"></span></div>
                        <div x-show="serviceChargeAmount > 0" class="flex justify-between text-slate-600"><span>Service Charge</span><span class="font-semibold tabular-nums" x-text="formatLkr(serviceChargeAmount)"></span></div>
                        <div x-show="taxAmount > 0" class="flex justify-between text-slate-600"><span>Tax</span><span class="font-semibold tabular-nums" x-text="formatLkr(taxAmount)"></span></div>
                        <div x-show="deliveryCharge > 0" class="flex justify-between text-slate-600"><span>Delivery</span><span class="font-semibold tabular-nums" x-text="formatLkr(deliveryCharge)"></span></div>
                    </div>
                </div>

                <div class="mt-6 space-y-3">
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#14153d] via-[#1c1d52] to-[#3a1f45] p-5 text-white shadow-lg">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-widest text-indigo-200/90">Total Payable</span>
                            <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold text-white">{{ setting('currency', 'LKR') }}</span>
                        </div>
                        <div class="mt-4 text-right text-3xl font-extrabold tracking-tight tabular-nums sm:text-4xl" x-text="formatLkr(grandTotal)"></div>
                    </div>

                    <div class="flex items-center justify-center gap-1.5 rounded-xl bg-slate-50 px-4 py-2.5 text-xs text-slate-600">
                        <i data-lucide="heart" class="h-3.5 w-3.5 text-rose-500"></i>
                        <span>Thank you for dining with <strong>{{ setting('restaurant_name', 'Restaurant365') }}</strong>!</span>
                    </div>
                </div>
            </div>
        </aside>
    </main>

    <script>
        function customerDisplay() {
            return {
                cart: [],
                orderType: 'dine_in',
                subtotal: 0,
                discountAmount: 0,
                serviceChargeAmount: 0,
                taxAmount: 0,
                deliveryCharge: 0,
                grandTotal: 0,
                confirmed: null,
                clock: '',
                dateLabel: '',
                init() {
                    this.updateClock();
                    setInterval(() => this.updateClock(), 1000);

                    // Restore latest snapshot
                    try {
                        const saved = localStorage.getItem('r365_customer_display');
                        if (saved) this.applyState(JSON.parse(saved));
                    } catch (e) {}

                    // Real-time BroadcastChannel listener
                    if ('BroadcastChannel' in window) {
                        const ch = new BroadcastChannel('r365-pos-display');
                        ch.onmessage = (ev) => this.applyState(ev.data);
                    }

                    // Storage event fallback across tabs
                    window.addEventListener('storage', (ev) => {
                        if (ev.key === 'r365_customer_display' && ev.newValue) {
                            try { this.applyState(JSON.parse(ev.newValue)); } catch (e) {}
                        }
                    });
                },
                applyState(state) {
                    if (!state) return;
                    if (state.type === 'confirmed') {
                        this.confirmed = state;
                        this.cart = [];
                        this.grandTotal = Number(state.grand_total || 0);
                        setTimeout(() => {
                            this.confirmed = null;
                            this.grandTotal = 0;
                        }, 6000);
                        return;
                    }
                    this.confirmed = null;
                    this.cart = state.cart || [];
                    this.orderType = state.order_type || 'dine_in';
                    this.subtotal = Number(state.subtotal || 0);
                    this.discountAmount = Number(state.discount_amount || 0);
                    this.serviceChargeAmount = Number(state.service_charge_amount || 0);
                    this.taxAmount = Number(state.tax_amount || 0);
                    this.deliveryCharge = Number(state.delivery_charge || 0);
                    this.grandTotal = Number(state.grand_total || 0);
                },
                get totalQty() {
                    return this.cart.reduce((s, i) => s + Number(i.quantity || 0), 0);
                },
                get statusSubtitle() {
                    if (this.confirmed) return 'Order sent to kitchen!';
                    if (this.cart.length) return 'Live order calculation';
                    return 'Ready for next customer';
                },
                lineTotal(item) {
                    return (Number(item.unit_price || 0) + Number(item.modifier_total || 0)) * Number(item.quantity || 0);
                },
                formatLkr(val) {
                    return '{{ setting("currency", "LKR") }} ' + Number(val || 0).toLocaleString('en-LK', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    });
                },
                updateClock() {
                    const now = new Date();
                    this.clock = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                    this.dateLabel = now.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
                },
                toggleFullscreen() {
                    if (!document.fullscreenElement) document.documentElement.requestFullscreen?.();
                    else document.exitFullscreen?.();
                }
            };
        }
    </script>
</body>
</html>
