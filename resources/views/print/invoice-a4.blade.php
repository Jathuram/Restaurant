<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><title>Invoice {{ $order->invoice?->invoice_number ?? $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 12px; margin: 0; padding: {{ !empty($isPdf) ? '20px' : '30px' }}; background: {{ !empty($isPdf) ? '#fff' : '#f1f5f9' }}; }
        .sheet { max-width: 780px; margin: 0 auto; background: #fff; padding: 32px; border: {{ !empty($isPdf) ? '0' : '1px solid #e2e8f0' }}; }
        .row { display: flex; justify-content: space-between; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 8px; text-align: left; }
        th { background: #f8fafc; font-size: 11px; text-transform: uppercase; color: #475569; }
        .right { text-align: right; }
        .totals { width: 280px; margin-left: auto; margin-top: 16px; }
        .totals td { border: 0; padding: 4px 0; }
        @media print { body { background: #fff; padding: 0; } .sheet { border: 0; padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    @if(empty($isPdf))
        <div class="no-print" style="text-align:center;margin-bottom:14px;">
            <button onclick="window.print()" style="background:#f97316;color:#fff;border:0;padding:8px 18px;border-radius:6px;cursor:pointer;font-weight:bold;">Print A4 Invoice</button>
        </div>
    @endif
    <div class="sheet">
        <table style="margin-top:0;border:0;">
            <tr>
                <td style="border:0;padding:0;">
                    <div style="font-size:22px;font-weight:bold;color:#f97316;">{{ setting('restaurant_name', 'Restaurant365') }}</div>
                    <div>{{ $order->branch?->name }} — {{ $order->branch?->address ?: setting('address') }}</div>
                    <div>{{ $order->branch?->phone ?: setting('phone') }} • {{ $order->branch?->email ?: setting('email') }}</div>
                    @if($order->branch?->tax_number)<div>VAT Reg: {{ $order->branch->tax_number }}</div>@endif
                </td>
                <td class="right" style="border:0;padding:0;">
                    <div style="font-size:20px;font-weight:bold;">TAX INVOICE</div>
                    <div><strong>{{ $order->invoice?->invoice_number ?? $order->order_number }}</strong></div>
                    <div>Date: {{ $order->created_at->format('Y-m-d H:i') }}</div>
                    <div>Status: <strong>{{ strtoupper($order->payment_status) }}</strong></div>
                </td>
            </tr>
        </table>

        <div style="margin-top:18px;padding:10px;background:#f8fafc;border-radius:6px;">
            <strong>Bill To:</strong> {{ $order->customer?->name ?? 'Walk-in Guest' }}
            @if($order->customer?->phone) • {{ $order->customer->phone }}@endif
            <br><strong>Order:</strong> {{ $order->order_number }} ({{ ucfirst(str_replace('_',' ',$order->order_type)) }})
            @if($order->table) • Table {{ $order->table->table_number }}@endif
        </div>

        <table>
            <thead><tr><th>Description</th><th class="right">Qty</th><th class="right">Unit Price</th><th class="right">Total ({{ setting('currency','LKR') }})</th></tr></thead>
            <tbody>
                @foreach($order->items as $it)
                    <tr>
                        <td>{{ $it->item_name }}@if($it->variation_name) ({{ $it->variation_name }})@endif</td>
                        <td class="right">{{ (float)$it->quantity }}</td>
                        <td class="right">{{ number_format($it->unit_price + $it->modifier_total, 2) }}</td>
                        <td class="right">{{ number_format($it->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td>Subtotal</td><td class="right">{{ number_format($order->subtotal, 2) }}</td></tr>
            @if($order->item_discount_total + $order->order_discount_amount > 0)
                <tr><td>Discounts</td><td class="right">-{{ number_format($order->item_discount_total + $order->order_discount_amount, 2) }}</td></tr>
            @endif
            <tr><td>Service Charge ({{ $order->service_charge_rate }}%)</td><td class="right">{{ number_format($order->service_charge_amount, 2) }}</td></tr>
            <tr><td>Tax ({{ $order->tax_rate }}%)</td><td class="right">{{ number_format($order->tax_amount, 2) }}</td></tr>
            @if($order->delivery_charge > 0)
                <tr><td>Delivery</td><td class="right">{{ number_format($order->delivery_charge, 2) }}</td></tr>
            @endif
            <tr style="font-size:15px;font-weight:bold;border-top:2px solid #0f172a;"><td>Grand Total</td><td class="right">{{ setting('currency','LKR') }} {{ number_format($order->grand_total, 2) }}</td></tr>
            <tr><td>Amount Paid</td><td class="right">{{ number_format($order->paid_amount, 2) }}</td></tr>
            <tr><td>Balance Due</td><td class="right"><strong>{{ number_format($order->balance_due, 2) }}</strong></td></tr>
        </table>

        <div style="margin-top:32px;text-align:center;color:#64748b;font-size:11px;">
            {{ setting('receipt_footer', 'Thank you for dining with Restaurant365!') }}
        </div>
    </div>
</body>
</html>
