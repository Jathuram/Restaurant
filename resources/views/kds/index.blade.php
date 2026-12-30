@extends('layouts.app')
@section('title', 'Kitchen Display System (KDS)')
@section('content')
<div x-data="kdsApp()" x-init="init()" class="space-y-5">
    {{-- KDS Header Controls --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border-b-[3px] border-rose-500 bg-gradient-to-r from-[#14143a] via-[#1e215e] to-[#2e1f63] px-4 py-3 text-white shadow-sm">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('kds.index', ['station' => 'all']) }}"
               class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $station === 'all' ? 'bg-gradient-to-r from-indigo-500 to-violet-500 text-white shadow-sm' : 'bg-white/10 text-indigo-100 hover:bg-white/20' }}">All Stations</a>
            @foreach($stations as $st)
                <a href="{{ route('kds.index', ['station' => $st]) }}"
                   class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $station === $st ? 'bg-gradient-to-r from-indigo-500 to-violet-500 text-white shadow-sm' : 'bg-white/10 text-indigo-100 hover:bg-white/20' }}">{{ $st }}</a>
            @endforeach
        </div>
        <div class="flex items-center gap-3 text-xs">
            <span class="flex items-center gap-1.5 text-emerald-400">
                <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-400"></span> Live Auto-Refresh (5s)
            </span>
            <span class="font-mono text-slate-400" x-text="serverTime"></span>
        </div>
    </div>

    {{-- Ticket Grid --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <template x-for="t in tickets" :key="t.id">
            <div :class="t.is_delayed ? 'border-rose-500 ring-2 ring-rose-200' : (t.is_priority ? 'border-indigo-500 ring-2 ring-indigo-200' : 'border-indigo-100')"
                 class="flex flex-col overflow-hidden rounded-xl border-2 bg-white shadow-sm">
                {{-- Ticket Top --}}
                <div :class="t.status === 'preparing' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white' : (t.status === 'accepted' ? 'bg-gradient-to-r from-sky-600 to-indigo-600 text-white' : 'bg-gradient-to-r from-[#14143a] to-[#2e1f63] text-white')"
                     class="flex items-center justify-between px-4 py-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-base font-bold" x-text="t.table_label"></span>
                            <span x-show="t.is_priority" class="rounded bg-white px-1.5 py-0.5 text-[10px] font-bold text-rose-600">RUSH</span>
                        </div>
                        <div class="text-[11px] opacity-85" x-text="t.ticket_number + ' • ' + t.station"></div>
                    </div>
                    <div class="text-right">
                        <div :class="t.is_delayed ? 'text-rose-200 font-bold' : ''" class="text-sm font-bold tabular-nums" x-text="t.elapsed_minutes + ' min'"></div>
                        <div class="text-[10px] uppercase tracking-wider opacity-85" x-text="t.status"></div>
                    </div>
                </div>

                {{-- Items --}}
                <div class="flex-1 divide-y divide-slate-100 p-4">
                    <template x-for="item in t.items" :key="item.id">
                        <div class="flex items-center justify-between gap-2 py-2">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900">
                                    <span class="mr-1.5 inline-flex h-5 min-w-5 items-center justify-center rounded bg-slate-900 px-1 text-xs text-white" x-text="item.quantity"></span>
                                    <span x-text="item.item_name"></span>
                                    <span x-show="item.variation_name" class="text-xs font-normal text-indigo-600" x-text="'(' + item.variation_name + ')'"></span>
                                </div>
                                <div x-show="item.modifiers_summary" class="mt-0.5 text-xs text-slate-500" x-text="'+ ' + item.modifiers_summary"></div>
                                <div x-show="item.special_instructions" class="mt-0.5 text-xs font-semibold text-amber-700" x-text="'⚠ ' + item.special_instructions"></div>
                            </div>
                            <button type="button" x-show="item.status !== 'ready'" @click="markItemReady(item.id)"
                                    class="shrink-0 rounded-md border border-emerald-300 bg-emerald-50 px-2 py-1 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100">Ready</button>
                            <span x-show="item.status === 'ready'" class="text-xs font-bold text-emerald-600">✓ Ready</span>
                        </div>
                    </template>
                    <div x-show="t.notes" class="mt-2 rounded-lg bg-amber-50 p-2 text-xs font-medium text-amber-800" x-text="'Order Note: ' + t.notes"></div>
                </div>

                {{-- Action Buttons --}}
                <div class="grid grid-cols-2 gap-2 border-t border-slate-100 bg-slate-50 p-3">
                    <button type="button" x-show="t.status === 'pending'" @click="updateTicket(t.id, 'accepted')"
                            class="rounded-lg bg-sky-600 py-2 text-xs font-bold text-white hover:bg-sky-700">Accept Order</button>
                    <button type="button" x-show="t.status === 'pending' || t.status === 'accepted'" @click="updateTicket(t.id, 'preparing')"
                            class="rounded-lg bg-amber-500 py-2 text-xs font-bold text-white hover:bg-amber-600">Start Preparing</button>
                    <button type="button" @click="updateTicket(t.id, 'ready')"
                            :class="t.status === 'preparing' ? 'col-span-2' : 'col-span-2'"
                            class="rounded-lg bg-emerald-600 py-2 text-xs font-bold text-white hover:bg-emerald-700">Mark Entire Order Ready</button>
                </div>
            </div>
        </template>
    </div>

    <div x-show="loading" class="r365-card py-16 text-center">
        <p class="text-sm font-semibold text-slate-500">Loading live kitchen tickets...</p>
    </div>

    <div x-show="!loading && tickets.length === 0" x-cloak class="r365-card py-16 text-center">
        <p class="text-base font-bold text-slate-700">All caught up!</p>
        <p class="mt-1 text-xs text-slate-500">New incoming kitchen orders will appear here automatically.</p>
    </div>

    {{-- Completed History --}}
    <div class="r365-card p-5">
        <h2 class="mb-3 text-sm font-bold text-slate-900">Recently Completed / Ready Tickets</h2>
        <div class="flex flex-wrap gap-2">
            @forelse($completedTickets as $ct)
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                    <div class="font-bold text-slate-800">{{ $ct->table_label }} — {{ $ct->ticket_number }}</div>
                    <div class="text-slate-500">{{ ucfirst($ct->status) }} • {{ $ct->updated_at->format('H:i') }}</div>
                </div>
            @empty
                <span class="text-xs text-slate-400">No completed tickets yet today.</span>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function kdsApp() {
    return {
        tickets: [],
        loading: true,
        serverTime: '',
        station: @json($station),
        lastCount: 0,
        init() {
            this.fetchFeed();
            setInterval(() => this.fetchFeed(), 5000);
        },
        async fetchFeed() {
            try {
                const res = await fetch(`{{ route('kds.feed') }}?station=${encodeURIComponent(this.station)}`, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (this.lastCount > 0 && data.tickets.length > this.lastCount) {
                    window.toast('New kitchen order arrived!', 'warning');
                }
                this.lastCount = data.tickets.length;
                this.tickets = data.tickets;
                this.serverTime = data.server_time;
            } catch (e) {} finally {
                this.loading = false;
            }
        },
        async updateTicket(id, status) {
            await fetch(`/kds/tickets/${id}/status`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ status })
            });
            window.toast(`Ticket marked ${status}.`, 'success');
            this.fetchFeed();
        },
        async markItemReady(itemId) {
            await fetch(`/kds/items/${itemId}/status`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ status: 'ready' })
            });
            this.fetchFeed();
        }
    };
}
</script>
@endpush
