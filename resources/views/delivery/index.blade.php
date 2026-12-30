@extends('layouts.app')
@section('title', 'Delivery Management')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="r365-card min-w-0 overflow-hidden lg:col-span-2">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-bold text-slate-900">Delivery Orders &amp; Dispatch</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr><th class="r365-th">Order #</th><th class="r365-th">Customer &amp; Address</th><th class="r365-th">Status</th><th class="r365-th">Update / Driver</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($deliveries as $d)
                        <tr>
                            <td class="r365-td"><a href="{{ route('orders.show', $d->order_id) }}" class="font-bold text-orange-600">{{ $d->order?->order_number }}</a><div class="text-xs text-slate-500">Fee: {{ money($d->delivery_charge) }}</div></td>
                            <td class="r365-td text-xs"><div class="font-bold">{{ $d->customer_name }} ({{ $d->customer_phone }})</div><div class="text-slate-500">{{ $d->delivery_address }}</div>@if($d->cod_amount > 0)<div class="mt-0.5 font-semibold text-amber-700">COD: {{ money($d->cod_amount) }} {{ $d->cod_collected ? '(Settled)' : '(Pending)' }}</div>@endif</td>
                            <td class="r365-td"><x-status-badge :status="$d->status" /></td>
                            <td class="r365-td">
                                <form method="POST" action="{{ route('delivery.update', $d) }}" class="flex flex-col gap-1.5">
                                    @csrf
                                    <select name="driver_id" class="r365-input !py-1 !text-[11px]">
                                        <option value="">Assign Driver</option>
                                        @foreach($drivers as $dr)<option value="{{ $dr->id }}" @selected($d->driver_id === $dr->id)>{{ $dr->name }}</option>@endforeach
                                    </select>
                                    <select name="status" class="r365-input !py-1 !text-[11px]">
                                        @foreach(['pending','assigned','picked_up','out_for_delivery','delivered','failed'] as $st)<option value="{{ $st }}" @selected($d->status === $st)>{{ ucfirst(str_replace('_',' ',$st)) }}</option>@endforeach
                                    </select>
                                    <button type="submit" class="r365-btn-secondary !py-1 !text-[11px]">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-sm text-slate-500">No delivery orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="r365-card h-fit p-5">
        <h3 class="mb-3 text-sm font-bold text-slate-900">Delivery Zones</h3>
        <div class="mb-4 divide-y divide-slate-100 text-xs">
            @foreach($zones as $z)
                <div class="flex justify-between py-2">
                    <div><div class="font-bold">{{ $z->name }}</div><div class="text-slate-500">~{{ $z->estimated_minutes }} mins • Min {{ money($z->min_order_amount) }}</div></div>
                    <div class="font-bold text-orange-600 tabular-nums">{{ money($z->charge) }}</div>
                </div>
            @endforeach
        </div>
        <form method="POST" action="{{ route('delivery.zones.store') }}" class="space-y-2.5 border-t border-slate-100 pt-4">
            @csrf
            <div class="r365-label">Add Zone</div>
            <input name="name" placeholder="Zone Name" required class="r365-input !text-xs">
            <input type="number" step="0.01" name="charge" placeholder="Delivery Charge (LKR)" required class="r365-input !text-xs">
            <input type="number" step="0.01" name="min_order_amount" placeholder="Min Order" value="1500" class="r365-input !text-xs">
            <button type="submit" class="r365-btn-primary w-full !text-xs">Add Zone</button>
        </form>
    </div>
</div>
@endsection
