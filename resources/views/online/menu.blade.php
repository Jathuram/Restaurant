@extends('layouts.public')
@section('title', 'Online Menu & Ordering')
@section('content')
<div x-data="onlineMenu()" class="pb-16">
    {{-- Hero Banner --}}
    <div class="relative overflow-hidden bg-slate-900">
        <img src="/images/hero-restaurant.jpg" alt="Restaurant365" class="h-56 w-full object-cover opacity-45 sm:h-72">
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/40 to-transparent"></div>
        <div class="absolute inset-0 mx-auto flex max-w-7xl flex-col justify-end px-4 pb-8 sm:px-6">
            @if($table)
                <span class="mb-2 inline-flex w-fit items-center gap-1.5 rounded-full bg-orange-500 px-3 py-1 text-xs font-bold text-white">Dine-In QR Order • Table {{ $table->table_number }} ({{ $branch->name }})</span>
            @endif
            <h1 class="text-2xl font-bold text-white sm:text-4xl">{{ setting('restaurant_name', 'Restaurant365') }}</h1>
            <p class="mt-1.5 max-w-xl text-sm text-slate-200">{{ $branch?->name }} • {{ $branch?->address }} • Freshly prepared to order.</p>
        </div>
    </div>

    <div class="mx-auto mt-6 max-w-7xl px-4 sm:px-6">
        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Menu Side --}}
            <div class="lg:col-span-8">
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <div class="relative min-w-[200px] flex-1">
                        <i data-lucide="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400"></i>
                        <input type="text" x-model="search" placeholder="Search dishes..." class="r365-input !pl-10">
                    </div>
                    @if(!$table && $branches->count() > 1)
                        <form method="GET" action="{{ route('online.menu') }}">
                            <select name="branch_id" onchange="this.form.submit()" class="r365-input !w-auto">
                                @foreach($branches as $b)<option value="{{ $b->id }}" @selected($b->id === $branch?->id)>{{ $b->name }}</option>@endforeach
                            </select>
                        </form>
                    @endif
                </div>

                <div class="slim-scroll mb-5 flex gap-2 overflow-x-auto pb-1">
                    <button @click="cat = 'all'" :class="cat === 'all' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200'" class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold">All</button>
                    @foreach($categories as $c)
                        <button @click="cat = {{ $c->id }}" :class="cat === {{ $c->id }} ? 'bg-orange-500 text-white' : 'bg-white text-slate-700 border border-slate-200'" class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold">{{ $c->name }}</button>
                    @endforeach
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <template x-for="item in filteredItems" :key="item.id">
                        <div class="r365-card flex overflow-hidden p-0">
                            <img :src="item.image" :alt="item.name" class="h-full w-28 shrink-0 object-cover sm:w-32">
                            <div class="flex flex-1 flex-col justify-between p-3">
                                <div>
                                    <div class="flex items-start justify-between gap-1">
                                        <h3 class="text-sm font-bold text-slate-900" x-text="item.name"></h3>
                                    </div>
                                    <p class="mt-0.5 line-clamp-2 text-[11px] text-slate-500" x-text="item.description"></p>
                                    <div class="mt-1 flex gap-1">
                                        <span x-show="item.is_veg" class="rounded bg-emerald-100 px-1.5 py-0.5 text-[9px] font-bold text-emerald-700">VEG</span>
                                        <span x-show="item.is_spicy" class="rounded bg-rose-100 px-1.5 py-0.5 text-[9px] font-bold text-rose-700">SPICY</span>
                                    </div>
                                </div>
                                <div class="mt-2 flex items-center justify-between">
                                    <span class="text-sm font-bold text-orange-600 tabular-nums" x-text="'LKR ' + Number(item.price).toLocaleString()"></span>
                                    <button type="button" @click="add(item)" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-orange-500">+ Add</button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Cart / Checkout --}}
            <div class="lg:col-span-4">
                <div class="r365-card sticky top-20 p-5">
                    <h2 class="text-base font-bold text-slate-900">Your Order (<span x-text="cart.reduce((s,i)=>s+i.quantity,0)"></span>)</h2>
                    <div class="mt-3 max-h-60 divide-y divide-slate-100 overflow-y-auto">
                        <template x-if="!cart.length"><p class="py-6 text-center text-xs text-slate-400">Your cart is empty.</p></template>
                        <template x-for="(c, idx) in cart" :key="c.menu_item_id">
                            <div class="flex items-center justify-between py-2 text-xs">
                                <div><div class="font-bold text-slate-900" x-text="c.name"></div><div class="text-slate-500" x-text="'LKR ' + Number(c.price).toLocaleString()"></div></div>
                                <div class="flex items-center gap-1.5">
                                    <button @click="c.quantity--; if(c.quantity<=0) cart.splice(idx,1)" class="h-6 w-6 rounded bg-slate-100 font-bold">−</button>
                                    <span class="w-5 text-center font-bold" x-text="c.quantity"></span>
                                    <button @click="c.quantity++" class="h-6 w-6 rounded bg-slate-100 font-bold">+</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-4 space-y-2.5 border-t border-slate-200 pt-4 text-xs">
                        @if(!$table)
                            <div class="grid grid-cols-2 gap-1 rounded-lg bg-slate-100 p-1">
                                <button type="button" @click="orderType = 'takeaway'" :class="orderType === 'takeaway' ? 'bg-white text-orange-600 shadow-xs' : 'text-slate-600'" class="rounded py-1 font-bold">Takeaway</button>
                                <button type="button" @click="orderType = 'delivery'" :class="orderType === 'delivery' ? 'bg-white text-orange-600 shadow-xs' : 'text-slate-600'" class="rounded py-1 font-bold">Delivery</button>
                            </div>
                        @endif
                        <input x-model="customerName" placeholder="Your Full Name *" class="r365-input !text-xs">
                        <input x-model="customerPhone" placeholder="Mobile Number *" class="r365-input !text-xs">
                        <div x-show="orderType === 'delivery'" class="space-y-2">
                            <select x-model="deliveryZoneId" class="r365-input !text-xs">
                                <option value="">Select Delivery Area</option>
                                @foreach($zones as $z)<option value="{{ $z->id }}">{{ $z->name }} (LKR {{ number_format($z->charge, 0) }})</option>@endforeach
                            </select>
                            <textarea x-model="deliveryAddress" rows="2" placeholder="Delivery Address *" class="r365-input !text-xs"></textarea>
                        </div>
                        <input x-model="notes" placeholder="Order instructions (optional)" class="r365-input !text-xs">

                        <div class="flex justify-between pt-2 text-sm font-bold text-slate-900">
                            <span>Est. Subtotal</span><span class="text-orange-600 tabular-nums" x-text="'LKR ' + subtotal.toLocaleString()"></span>
                        </div>
                        <p x-show="errorMsg" class="text-xs font-semibold text-rose-600" x-text="errorMsg"></p>
                        <button type="button" @click="checkout()" :disabled="!cart.length || busy" class="r365-btn-primary w-full !py-2.5">
                            <span x-text="busy ? 'Submitting Order...' : 'Place Order Now'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Customer Feedback --}}
        <div class="mt-12 grid gap-6 lg:grid-cols-2">
            <div class="r365-card p-6">
                <h2 class="text-base font-bold text-slate-900">Share Your Feedback</h2>
                @if(session('success'))<div class="mt-3 rounded-lg bg-emerald-50 p-3 text-xs text-emerald-700">{{ session('success') }}</div>@endif
                <form method="POST" action="{{ route('online.feedback') }}" class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="branch_id" value="{{ $branch?->id }}">
                    <div class="grid grid-cols-2 gap-3">
                        <input name="customer_name" required placeholder="Your Name" class="r365-input">
                        <input name="order_number" placeholder="Order # (optional)" class="r365-input">
                    </div>
                    <select name="rating" class="r365-input">
                        <option value="5">★★★★★ — Excellent</option>
                        <option value="4">★★★★☆ — Very Good</option>
                        <option value="3">★★★☆☆ — Good</option>
                        <option value="2">★★☆☆☆ — Fair</option>
                        <option value="1">★☆☆☆☆ — Needs Improvement</option>
                    </select>
                    <textarea name="comment" required rows="2" placeholder="Tell us about your experience..." class="r365-input"></textarea>
                    <button type="submit" class="r365-btn-secondary">Submit Feedback</button>
                </form>
            </div>
            <div class="r365-card p-6">
                <h2 class="text-base font-bold text-slate-900">Guest Reviews</h2>
                <div class="mt-3 divide-y divide-slate-100 text-xs">
                    @forelse($feedbacks as $f)
                        <div class="py-3">
                            <div class="flex justify-between font-bold text-slate-900"><span>{{ $f->customer_name }}</span><span class="text-amber-500">{{ str_repeat('★', $f->rating) }}</span></div>
                            <p class="mt-1 text-slate-600">{{ $f->comment }}</p>
                        </div>
                    @empty
                        <p class="py-6 text-slate-400">Be the first to leave a review!</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Order Confirmation Modal --}}
    <div x-show="confirmation" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-xl">
            <h3 class="text-lg font-bold text-emerald-700">Order Placed!</h3>
            <p class="mt-2 text-xs text-slate-600">Your order has been sent straight to our kitchen.</p>
            <div class="my-4 rounded-xl bg-slate-100 p-3 font-mono text-lg font-bold text-slate-900" x-text="confirmation?.order_number"></div>
            <a :href="confirmation?.track_url" class="r365-btn-primary w-full">Track My Order</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function onlineMenu() {
    return {
        items: @json($items),
        cat: 'all',
        search: '',
        cart: [],
        orderType: @json($table ? 'dine_in' : 'takeaway'),
        customerName: '',
        customerPhone: '',
        deliveryZoneId: '',
        deliveryAddress: '',
        notes: '',
        busy: false,
        errorMsg: '',
        confirmation: null,
        get filteredItems() {
            return this.items.filter(i => (this.cat === 'all' || i.category_id === this.cat) && (!this.search || i.name.toLowerCase().includes(this.search.toLowerCase())));
        },
        add(item) {
            const found = this.cart.find(c => c.menu_item_id === item.id);
            if (found) found.quantity++;
            else this.cart.push({ menu_item_id: item.id, name: item.name, price: item.price, quantity: 1 });
        },
        get subtotal() { return this.cart.reduce((s, c) => s + c.price * c.quantity, 0); },
        async checkout() {
            this.errorMsg = '';
            if (!this.customerName || !this.customerPhone) { this.errorMsg = 'Please enter your name and mobile number.'; return; }
            this.busy = true;
            try {
                const res = await fetch('{{ route("online.checkout") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({
                        branch_id: {{ $branch?->id ?? 1 }},
                        qr_token: @json($table?->qr_token),
                        order_type: this.orderType,
                        customer_name: this.customerName,
                        customer_phone: this.customerPhone,
                        delivery_zone_id: this.deliveryZoneId || null,
                        delivery_address: this.deliveryAddress || null,
                        notes: this.notes || null,
                        items: this.cart.map(c => ({ menu_item_id: c.menu_item_id, quantity: c.quantity }))
                    })
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Order failed');
                this.cart = [];
                this.confirmation = data;
            } catch (e) { this.errorMsg = e.message; }
            finally { this.busy = false; }
        }
    };
}
</script>
@endpush
