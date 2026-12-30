@props(['label', 'value', 'icon' => 'activity', 'color' => 'indigo', 'sub' => null, 'variant' => 'light', 'valueColor' => null])
@php
    $isDark = $variant === 'dark';
    $iconColors = [
        'dark' => 'bg-white/15 text-white',
        'orange' => 'bg-indigo-50 text-indigo-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'sky' => 'bg-blue-50 text-blue-600',
        'blue' => 'bg-indigo-50 text-indigo-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'rose' => 'bg-rose-50 text-rose-600',
        'slate' => 'bg-slate-100 text-slate-700',
        'indigo' => 'bg-indigo-50 text-indigo-600',
    ];
    $cls = $isDark ? $iconColors['dark'] : ($iconColors[$color] ?? $iconColors['indigo']);
    $valCls = $isDark
        ? 'text-white'
        : ($valueColor === 'rose' ? 'text-rose-600' : 'text-[#1a1c42]');
@endphp
<div class="{{ $isDark ? 'r365-card-dark' : 'r365-card' }} flex flex-col justify-between p-5">
    <div class="flex items-start justify-between gap-2.5">
        <p class="text-[12px] font-semibold uppercase tracking-wide {{ $isDark ? 'text-indigo-200' : 'text-slate-500' }}">{{ $label }}</p>
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $cls }}">
            <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
        </div>
    </div>
    <div class="mt-3">
        <p class="text-xl font-extrabold leading-tight tracking-tight tabular-nums xl:text-2xl {{ $valCls }}">{{ $value }}</p>
        @if($sub)
            <p class="mt-1.5 text-xs {{ $isDark ? 'text-indigo-200/80' : 'text-slate-500' }}">{{ $sub }}</p>
        @endif
    </div>
</div>
