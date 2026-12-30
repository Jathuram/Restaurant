@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<div class="r365-card overflow-hidden">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
        <h2 class="text-sm font-bold text-slate-900">Notification Center</h2>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
            <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">Mark All Read</button>
        </form>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($notifications as $n)
            <div class="flex items-center justify-between gap-4 px-5 py-3.5 {{ !$n->read_at ? 'bg-orange-50/40' : '' }}">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold text-slate-900">{{ $n->title }}</span>
                        <x-status-badge :status="$n->severity === 'danger' ? 'cancelled' : ($n->severity === 'warning' ? 'pending' : ($n->severity === 'success' ? 'completed' : 'reserved'))" />
                    </div>
                    <p class="mt-0.5 text-xs text-slate-600">{{ $n->message }}</p>
                    <p class="mt-1 text-[10px] text-slate-400">{{ $n->created_at->diffForHumans() }}</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    @if($n->link)<a href="{{ $n->link }}" class="text-xs font-semibold text-orange-600 hover:underline">Open</a>@endif
                    @if(!$n->read_at)
                        <form method="POST" action="{{ route('notifications.read', $n) }}">@csrf
                            <button type="submit" class="r365-btn-secondary !py-1 !px-2 !text-[11px]">Mark Read</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="py-10 text-center text-sm text-slate-500">No notifications yet.</div>
        @endforelse
    </div>
    <div class="border-t border-slate-200 px-4 py-3">{{ $notifications->links() }}</div>
</div>
@endsection
