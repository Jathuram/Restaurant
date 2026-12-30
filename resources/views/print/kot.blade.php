@php
    $tpl = $template ?? \App\Http\Controllers\PrintDesignerController::getTemplate('kot', $order->branch_id);
    $f = $tpl['fields'] ?? [];
    $blocks = $tpl['blocks'] ?? [];
    $paperWidth = ($tpl['paper_width'] ?? '80') === '58' ? '58' : '80';
    $fontFamily = $tpl['font_family'] ?? "'Courier New', monospace";
    $headerFont = !empty($tpl['header_font_family']) ? $tpl['header_font_family'] : $fontFamily;
    $fontSize = (float) ($tpl['font_size'] ?? 12);
    $lineHeight = (float) ($tpl['line_height'] ?? 1.4);
    $padding = (int) ($tpl['padding'] ?? 14);
    $accent = $tpl['accent_color'] ?? '#1c1d52';
    $textColor = $tpl['text_color'] ?? '#000000';
    $divStyle = $tpl['divider_style'] ?? 'dashed';
    $borderStyle = $tpl['border_style'] ?? 'none';
    $align = $tpl['header_align'] ?? 'center';
    $logoAlign = $tpl['logo_align'] ?? 'center';
    $logoUrl = $tpl['logo_url'] ?? null;
    $logoWidth = (int) ($tpl['logo_width'] ?? 64);
    $logoRadius = (int) ($tpl['logo_radius'] ?? 12);
    $logoGray = !empty($tpl['logo_grayscale']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>KOT {{ $order->order_number }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Cinzel:wght@600;700&family=Cormorant+Garamond:wght@500;700&family=Dancing+Script:wght@600;700&family=DM+Sans:wght@400;500;700&family=Fira+Code:wght@400;600&family=IBM+Plex+Mono:wght@400;600&family=Inter:wght@400;600;700&family=JetBrains+Mono:wght@400;600;700&family=Lato:wght@400;700&family=Lobster&family=Lora:wght@400;600;700&family=Merriweather:wght@400;700&family=Montserrat:wght@400;600;700&family=Nunito:wght@400;600;700&family=Open+Sans:wght@400;600;700&family=Oswald:wght@500;700&family=Pacifico&family=Playfair+Display:wght@500;700&family=Poppins:wght@400;600;700&family=Roboto:wght@400;500;700&family=Roboto+Mono:wght@400;600&family=Source+Code+Pro:wght@400;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: {!! $fontFamily !!}; background: #eef1fa; padding: 20px; color: {{ $textColor }}; }
        .ticket {
            width: {{ $paperWidth }}mm;
            margin: 0 auto;
            background: #fff;
            padding: {{ $padding }}px;
            font-size: {{ $paperWidth === '58' ? max(9, $fontSize - 1.5) : $fontSize }}px;
            line-height: {{ $lineHeight }};
            box-shadow: 0 4px 20px rgba(28,29,82,0.12);
            @if($borderStyle !== 'none') border: {{ $borderStyle === 'double' ? '3px double' : '1.5px ' . $borderStyle }} {{ $accent }}; @endif
        }
        .bold { font-weight: bold; }
        .hr { border-top: {{ $divStyle === 'double' ? '3px double' : '2px ' . $divStyle }} {{ $accent }}; margin: 8px 0; }
        .btn-bar { text-align: center; margin-bottom: 14px; font-family: system-ui, sans-serif; }
        .btn { display: inline-block; background: linear-gradient(to right, #4f46e5, #7c3aed); color: #fff; border: 0; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: 700; text-decoration: none; font-size: 12px; margin: 0 4px; }
        .btn-light { background: #fff; color: #1c1d52; border: 1px solid #c7d2fe; }
        @media print { body { background: #fff; padding: 0; } .ticket { box-shadow: none; width: {{ $paperWidth }}mm; } .no-print { display: none !important; } }
    </style>
</head>
<body>
    <div class="btn-bar no-print">
        <button onclick="window.print()" class="btn">Print KOT</button>
        @if(auth()->user()?->hasPermission('settings.manage'))
            <a href="{{ route('print-designer.index', ['tab' => 'kot']) }}" class="btn btn-light">Customize KOT Design</a>
        @endif
    </div>

    <div class="ticket">
        @foreach($blocks as $blk)
            @if(empty($blk['enabled'])) @continue @endif

            @switch($blk['id'])
                @case('logo')
                    @if(!empty($tpl['show_logo']))
                        <div style="text-align: {{ $logoAlign }}; margin-bottom: 6px;">
                            @if($logoUrl)
                                <img src="{{ $logoUrl }}" alt="Logo"
                                     style="display:inline-block; width:{{ $logoWidth }}px; max-width:100%; height:auto; border-radius:{{ $logoRadius }}%; {{ $logoGray ? 'filter:grayscale(100%) contrast(1.2);' : '' }}">
                            @else
                                <div style="display:inline-flex; align-items:center; justify-content:center; width:{{ min(56, $logoWidth) }}px; height:{{ min(56, $logoWidth) }}px; border-radius:{{ $logoRadius }}%; border:2px solid {{ $accent }}; color:{{ $accent }}; font-weight:900; font-size:15px;">R3</div>
                            @endif
                        </div>
                    @endif
                    @break

                @case('header')
                    <div style="text-align: {{ $align }};">
                        <div class="bold" style="font-size:1.35em; color:{{ $accent }}; font-family:{!! $headerFont !!};">{{ $tpl['custom_title'] ?: 'KITCHEN ORDER TICKET' }}</div>
                        @if(!empty($tpl['custom_subtitle']))
                            <div style="font-size:0.88em; opacity:0.8;">{{ $tpl['custom_subtitle'] }}</div>
                        @endif
                        @if(!empty($f['show_branch']) && $order->branch?->name)
                            <div>{{ $order->branch->name }}</div>
                        @endif
                        @if(!empty($tpl['header_note']))
                            <div style="font-size:0.88em; font-style:italic; margin-top:2px;">{{ $tpl['header_note'] }}</div>
                        @endif
                    </div>
                    @break

                @case('divider_1')
                @case('divider_2')
                    <div class="hr"></div>
                    @break

                @case('priority')
                    @if(!empty($f['show_priority']) && $order->is_priority)
                        <div style="background:{{ $accent }}; color:#fff; text-align:center; padding:4px 6px; font-weight:bold; margin:4px 0; letter-spacing:1px;">*** PRIORITY / RUSH ORDER ***</div>
                    @endif
                    @break

                @case('table_banner')
                    @if(!empty($f['show_table_banner']))
                        <div class="bold" style="font-size:1.3em; color:{{ $accent }}; margin-bottom:2px;">
                            {{ $order->table?->table_number ? 'TABLE: ' . $order->table->table_number : strtoupper(str_replace('_',' ',$order->order_type)) }}
                        </div>
                    @endif
                    @break

                @case('meta')
                    <div>
                        @if(!empty($f['show_order_no']))<div>Order #: <span class="bold">{{ $order->order_number }}</span></div>@endif
                        @if(!empty($f['show_date']))<div>Time: {{ $order->created_at->format('Y-m-d H:i') }}</div>@endif
                        @if(!empty($f['show_waiter']))<div>Waiter: {{ $order->waiter?->name ?? 'POS' }}</div>@endif
                        @if(!empty($f['show_station']) && $order->kitchenTickets->first()?->kitchen_station)
                            <div>Station: {{ $order->kitchenTickets->pluck('kitchen_station')->unique()->implode(', ') }}</div>
                        @endif
                        @if(!empty($f['show_customer']) && $order->customer)
                            <div>Customer: {{ $order->customer->name }}</div>
                        @endif
                    </div>
                    @break

                @case('items')
                    @foreach($order->items as $it)
                        <div style="margin-bottom:8px;">
                            <div class="bold" style="font-size:1.12em;">{{ (float)$it->quantity }}× {{ $it->item_name }} @if($it->variation_name)({{ $it->variation_name }})@endif</div>
                            @if(!empty($f['show_modifiers']) && $it->modifiers->count())
                                <div style="font-size:0.92em; padding-left:10px;">+ {{ $it->modifiers->pluck('modifier_name')->implode(', ') }}</div>
                            @endif
                            @if(!empty($f['show_notes']) && $it->special_instructions)
                                <div style="font-size:0.92em; font-weight:bold; padding-left:10px;">NOTE: {{ $it->special_instructions }}</div>
                            @endif
                        </div>
                    @endforeach
                    @break

                @case('kitchen_note')
                    @if(!empty($f['show_kitchen_note']) && $order->kitchen_notes)
                        <div class="hr"></div>
                        <div class="bold">KITCHEN NOTE: {{ $order->kitchen_notes }}</div>
                    @endif
                    @break

                @case('item_summary')
                    @if(!empty($f['show_item_count']))
                        <div class="hr"></div>
                        <div class="bold" style="display:flex; justify-content:space-between;">
                            <span>Total Items</span>
                            <span>{{ $order->items->count() }} lines / {{ (float)$order->items->sum('quantity') }} qty</span>
                        </div>
                    @endif
                    @break

                @case('footer')
                    @if(!empty($f['show_footer']) && (!empty($tpl['footer_text']) || !empty($tpl['footer_subtext'])))
                        <div style="text-align:center; margin-top:8px; font-size:0.9em;">
                            @if(!empty($tpl['footer_text']))<div>{{ $tpl['footer_text'] }}</div>@endif
                            @if(!empty($tpl['footer_subtext']))<div style="opacity:0.7;">{{ $tpl['footer_subtext'] }}</div>@endif
                        </div>
                    @endif
                    @break
            @endswitch
        @endforeach
    </div>
</body>
</html>
