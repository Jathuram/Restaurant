@props(['dark' => false, 'compact' => false])
<div {{ $attributes->merge(['class' => 'flex items-center min-w-0 shrink-0']) }}>
    @if($dark)
        <div class="inline-flex items-center rounded-xl bg-white {{ $compact ? 'px-2 py-1' : 'px-3 py-1.5' }} shadow-sm">
            <img src="/images/restaurant365-logo.png"
                 alt="{{ setting('restaurant_name', 'Restaurant365') }}"
                 class="{{ $compact ? 'h-7' : 'h-10' }} w-auto max-w-full object-contain">
        </div>
    @else
        <img src="/images/restaurant365-logo.png"
             alt="{{ setting('restaurant_name', 'Restaurant365') }}"
             class="{{ $compact ? 'h-9' : 'h-12' }} w-auto max-w-full object-contain">
    @endif
</div>
