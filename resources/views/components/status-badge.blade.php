@props(['status'])
@php
    $s = strtolower((string) $status);
    $map = [
        'available' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'received' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'present' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'open' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'confirmed' => 'bg-blue-50 text-blue-700 ring-blue-200/80',
        'reserved' => 'bg-blue-50 text-blue-700 ring-blue-200/80',
        'accepted' => 'bg-blue-50 text-blue-700 ring-blue-200/80',
        'dispatched' => 'bg-blue-50 text-blue-700 ring-blue-200/80',
        'out_for_delivery' => 'bg-blue-50 text-blue-700 ring-blue-200/80',
        'served' => 'bg-slate-900 text-white ring-slate-900',
        'seated' => 'bg-blue-50 text-blue-700 ring-blue-200/80',
        'ready' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        'preparing' => 'bg-amber-50 text-amber-700 ring-amber-200/80',
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-200/80',
        'pending_approval' => 'bg-amber-50 text-amber-700 ring-amber-200/80',
        'partial' => 'bg-amber-50 text-amber-700 ring-amber-200/80',
        'partially_refunded' => 'bg-amber-50 text-amber-700 ring-amber-200/80',
        'occupied' => 'bg-slate-900 text-white ring-slate-900',
        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
        'rejected' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
        'refunded' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
        'unpaid' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
        'absent' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
        'no_show' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
        'cleaning' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'draft' => 'bg-slate-100 text-slate-600 ring-slate-200',
        'held' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'closed' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
    $cls = $map[$s] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-medium capitalize ring-1 ring-inset whitespace-nowrap {$cls}"]) }}>
    {{ str_replace('_', ' ', $s) }}
</span>
