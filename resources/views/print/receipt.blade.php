@php
    $tpl = $template ?? \App\Http\Controllers\PrintDesignerController::getTemplate('bill', $order->branch_id);
    $f = $tpl['fields'] ?? [];
    $blocks = $tpl['blocks'] ?? [];
    $paperWidth = ($width ?? ($tpl['paper_width'] ?? '80')) === '58' ? '58' : '80';
    $fontFamily = $tpl['font_family'] ?? "'Courier New', monospace";
    $headerFont = !empty($tpl['header_font_family']) ? $tpl['header_font_family'] : $fontFamily;
    $fontSize = (float) ($tpl['font_size'] ?? 11.5);
    $lineHeight = (float) ($tpl['line_height'] ?? 1.45);
    $padding = (int) ($tpl['padding'] ?? 14);
    $accent = $tpl['accent_color'] ?? '#1c1d52';
    $textColor = $tpl['text_color'] ?? '#000000';
    $divStyle = $tpl['divider_style'] ?? 'dashed';
    $borderStyle = $tpl['border_style'] ?? 'none';
    $align = $tpl['header_align'] ?? 'center';
    $logoAlign = $tpl['logo_align'] ?? 'center';
    $logoUrl = $tpl['logo_url'] ?? null;
    $logoWidth = (int) ($tpl['logo_width'] ?? 72);
    $logoRadius = (int) ($tpl['logo_radius'] ?? 12);
    $logoGray = !empty($tpl['logo_grayscale']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $order->order_number }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Cinzel:wght@600;700&family=Cormorant+Garamond:wght@500;700&family=Dancing+Script:wght@600;700&family=DM+Sans:wght@400;500;700&family=Fira+Code:wght@400;600&family=IBM+Plex+Mono:wght@400;600&family=Inter:wght@400;600;700&family=JetBrains+Mono:wght@400;600;700&family=Lato:wght@400;700&family=Lobster&family=Lora:wght@400;600;700&family=Merriweather:wght@400;700&family=Montserrat:wght@400;600;700&family=Nunito:wght@400;600;700&family=Open+Sans:wght@400;600;700&family=Oswald:wght@500;700&family=Pacifico&family=Playfair+Display:wght@500;700&family=Poppins:wght@400;600;700&family=Roboto:wght@400;500;700&family=Roboto+Mono:wght@400;600&family=Source+Code+Pro:wght@400;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: {!! $fontFamily !!}; background: #eef1fa; padding: 20px; color: {{ $textColor }}; }
        .paper {
            width: {{ $paperWidth }}mm;
            margin: 0 auto;
            background: #fff;
            padding: {{ $padding }}px;
            font-size: {{ $paperWidth === '58' ? max(8.5, $fontSize - 1.5) : $fontSize }}px;
            line-height: {{ $lineHeight }};
            box-shadow: 0 4px 20px rgba(28,29,82,0.12);
            @if($borderStyle !== 'none') border: {{ $borderStyle === 'double' ? '3px double' : '1.5px ' . $borderStyle }} {{ $accent }}; @endif
        }
        .bold { font-weight: bold; }
        .hr { border-top: {{ $divStyle === 'double' ? '3px double' : '1px ' . $divStyle }} {{ $accent }}; margin: 8px 0; opacity: 0.7; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 4px 2px 0; }
        .right { text-align: right; white-space: nowrap; padding-left: 8px; }
        .btn-bar { text-align: center; margin-bottom: 14px; font-family: system-ui, sans-serif; }
        .btn { display: inline-block; background: linear-gradient(to right, #4f46e5, #7c3aed); color: #fff; border: 0; padding: 8px 16px; border-radius: 8px; font-weight: 700; cursor: pointer; margin: 0 4px; text-decoration: none; font-size: 12px; }
        .btn-dark { background: #1c1d52; }
        .btn-light { background: #fff; color: #1c1d52; border: 1px solid #c7d2fe; }
        .promo { border: 1px dashed {{ $accent }}; padding: 6px 8px; margin: 6px 0; text-align: center; font-weight: bold; font-size: 0.92em; color: {{ $accent }}; }
        @media print {
            body { background: #fff; padding: 0; }
            .paper { box-shadow: none; width: {{ $paperWidth }}mm; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="btn-bar no-print">
        <button onclick="window.print()" class="btn">Print {{ $paperWidth }}mm Receipt</button>
        <a href="{{ route('print.receipt', ['order' => $order->id, 'width' => $paperWidth === '80' ? '58' : '80']) }}" class="btn btn-dark">Switch to {{ $paperWidth === '80' ? '58' : '80' }}mm</a>
        @if(auth()->user()?->hasPermission('settings.manage'))
            <a href="{{ route('print-designer.index', ['tab' => 'bill']) }}" class="btn btn-light">Customize Design</a>
        @endif
    </div>

    <div class="paper">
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
                                <div style="display:inline-flex; align-items:center; justify-content:center; width:{{ min(64, $logoWidth) }}px; height:{{ min(64, $logoWidth) }}px; border-radius:{{ $logoRadius }}%; border:2px solid {{ $accent }}; color:{{ $accent }}; font-weight:900; font-size:16px;">R3</div>
                            @endif
                        </div>
                    @endif
                    @break

                @case('header')
                    <div style="text-align: {{ $align }};">
                        <div class="bold" style="font-size:1.35em; color:{{ $accent }}; font-family:{!! $headerFont !!};">{{ $tpl['custom_title'] ?: setting('restaurant_name', 'Restaurant365') }}</div>
                        @if(!empty($tpl['custom_subtitle']))
                            <div style="font-size:0.88em; opacity:0.8;">{{ $tpl['custom_subtitle'] }}</div>
                        @endif
                        @if(!empty($f['show_branch']) && $order->branch?->name)
                            <div>{{ $order->branch->name }}</div>
                        @endif
                        @if(!empty($f['show_address']))
                            <div>{{ $order->branch?->address ?: setting('address') }}</div>
                        @endif
                        @if(!empty($f['show_phone']))
                            <div>Tel: {{ $order->branch?->phone ?: setting('phone') }}</div>
                        @endif
                        @if(!empty($f['show_vat']) && $order->branch?->tax_number)
                            <div>VAT: {{ $order->branch->tax_number }}</div>
                        @endif
                        @if(!empty($tpl['header_note']))
                            <div style="margin-top:4px; font-style:italic; font-size:0.9em;">{{ $tpl['header_note'] }}</div>
                        @endif
                    </div>
                    @break

                @case('divider_1')
                @case('divider_2')
                @case('divider_3')
                @case('divider_4')
                    <div class="hr"></div>
                    @break

                @case('meta')
                    <div>
                        @if(!empty($f['show_invoice_no']))
                            <div>Inv #: <span class="bold">{{ $order->invoice?->invoice_number ?? $order->order_number }}</span></div>
                        @endif
                        @if(!empty($f['show_order_no']))
                            <div>Order: {{ $order->order_number }} ({{ strtoupper(str_replace('_',' ',$order->order_type)) }})</div>
                        @endif
                        @if(!empty($f['show_date']))
                            <div>Date: {{ $order->created_at->format('Y-m-d H:i') }}</div>
                        @endif
                        @if(!empty($f['show_cashier']))
                            <div>Cashier: {{ $order->cashier?->name ?? 'System' }}</div>
                        @endif
                        @if(!empty($f['show_waiter']) && $order->waiter)
                            <div>Waiter: {{ $order->waiter->name }}</div>
                        @endif
                        @if(!empty($f['show_table']) && $order->table)
                            <div>Table: <span class="bold">{{ $order->table->table_number }}</span></div>
                        @endif
                        @if(!empty($f['show_customer']) && $order->customer)
                            <div>Customer: {{ $order->customer->name }}</div>
                        @endif
                    </div>
                    @break

                @case('items')
                    <table>
                        <tr class="bold" style="color:{{ $accent }};">
                            <td>Item</td>
                            <td class="right">Qty</td>
                            <td class="right">Amount</td>
                        </tr>
                        @foreach($order->items as $it)
                            <tr>
                                <td>
                                    {{ $it->item_name }}@if($it->variation_name) ({{ $it->variation_name }})@endif
                                    @if(!empty($f['show_modifiers']) && $it->modifiers->count())
                                        <div style="font-size:0.86em;opacity:0.8;">+ {{ $it->modifiers->pluck('modifier_name')->implode(', ') }}</div>
                                    @endif
                                    @if(!empty($f['show_notes']) && $it->special_instructions)
                                        <div style="font-size:0.86em;font-style:italic;">Note: {{ $it->special_instructions }}</div>
                                    @endif
                                </td>
                                <td class="right">{{ (float)$it->quantity }}</td>
                                <td class="right">{{ number_format($it->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </table>
                    @break

                @case('totals')
                    <table>
                        @if(!empty($f['show_subtotal']))
                            <tr><td>Subtotal</td><td class="right">{{ number_format($order->subtotal, 2) }}</td></tr>
                        @endif
                        @if(!empty($f['show_discounts']) && ($order->item_discount_total + $order->order_discount_amount > 0))
                            <tr><td>Discounts</td><td class="right">-{{ number_format($order->item_discount_total + $order->order_discount_amount, 2) }}</td></tr>
                        @endif
                        @if(!empty($f['show_service_charge']) && $order->service_charge_amount > 0)
                            <tr><td>Service Charge ({{ $order->service_charge_rate }}%)</td><td class="right">{{ number_format($order->service_charge_amount, 2) }}</td></tr>
                        @endif
                        @if(!empty($f['show_tax']))
                            <tr><td>Tax ({{ $order->tax_rate }}%)</td><td class="right">{{ number_format($order->tax_amount, 2) }}</td></tr>
                        @endif
                        @if(!empty($f['show_delivery']) && $order->delivery_charge > 0)
                            <tr><td>Delivery Charge</td><td class="right">{{ number_format($order->delivery_charge, 2) }}</td></tr>
                        @endif
                        <tr class="bold" style="font-size:1.18em; color:{{ $accent }};">
                            <td style="padding-top:4px;">GRAND TOTAL ({{ setting('currency', 'LKR') }})</td>
                            <td class="right" style="padding-top:4px;">{{ number_format($order->grand_total, 2) }}</td>
                        </tr>
                    </table>
                    @break

                @case('payments')
                    <table>
                        @if(!empty($f['show_payments']))
                            @foreach($order->payments as $p)
                                <tr><td>Paid ({{ strtoupper(str_replace('_',' ',$p->method)) }})</td><td class="right">{{ number_format($p->amount, 2) }}</td></tr>
                                @if(!empty($f['show_change']) && $p->change_amount > 0)
                                    <tr><td>Change Returned</td><td class="right">{{ number_format($p->change_amount, 2) }}</td></tr>
                                @endif
                            @endforeach
                        @endif
                        @if(!empty($f['show_balance']))
                            <tr class="bold"><td>Balance Due</td><td class="right">{{ number_format($order->balance_due, 2) }}</td></tr>
                        @endif
                    </table>
                    @break

                @case('promo')
                    @if(!empty($tpl['promo_badge']))
                        <div class="promo">{{ $tpl['promo_badge'] }}</div>
                    @endif
                    @break

                @case('qr')
                    @if(!empty($tpl['show_qr']) || !empty($f['show_qr']))
                        <div style="text-align:center; margin:8px 0;">
                            @php $qrData = $tpl['qr_text'] ?: url('/digital-menu'); @endphp
                            <div style="display:inline-block; padding:6px; border:1px solid {{ $accent }}; background:#fff;">
                                <svg width="76" height="76" viewBox="0 0 21 21" shape-rendering="crispEdges">
                                    <rect width="21" height="21" fill="#fff"/>
                                    <path d="M1 1h7v7H1zM2 2v5h5V2zM3 3h3v3H3zM13 1h7v7h-7zM14 2v5h5V2zM15 3h3v3h-3zM1 13h7v7H1zM2 14v5h5v-5zM3 15h3v3H3zM10 2h1v3h-1zM10 7h2v2h-2zM1 10h4v1H1zM7 10h2v2H7zM11 11h2v2h-2zM14 10h3v1h-3zM18 11h2v3h-2zM10 15h2v2h-2zM13 14h2v3h-2zM16 15h4v2h-4zM10 19h3v1h-3zM15 18h2v2h-2zM19 18h1v2h-1z" fill="{{ $accent }}"/>
                                </svg>
                            </div>
                            <div style="font-size:0.82em; font-weight:bold; margin-top:3px;">{{ $tpl['qr_label'] ?: 'Scan for Digital Menu' }}</div>
                            <div style="font-size:0.74em; opacity:0.65; word-break:break-all;">{{ $qrData }}</div>
                        </div>
                    @endif
                    @break

                @case('footer')
                    @if(!empty($f['show_footer']))
                        <div style="text-align:center; margin-top:8px;">
                            @if(!empty($tpl['footer_text']))
                                <div class="bold">{{ $tpl['footer_text'] }}</div>
                            @endif
                            @if(!empty($tpl['footer_subtext']))
                                <div style="font-size:0.85em; opacity:0.75; margin-top:3px;">{{ $tpl['footer_subtext'] }}</div>
                            @endif
                        </div>
                    @endif
                    @break
            @endswitch
        @endforeach
    </div>
</body>
</html>
