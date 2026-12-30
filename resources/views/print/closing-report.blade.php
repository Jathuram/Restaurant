<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><title>Closing Report — Shift #{{ $shift->id }}</title>
    <style>
        body { font-family: 'Courier New', monospace; background: #f1f5f9; padding: 20px; }
        .sheet { width: 80mm; margin: 0 auto; background: #fff; padding: 14px; font-size: 12px; }
        .hr { border-top: 1px dashed #000; margin: 8px 0; } .center { text-align: center; }
        table { width: 100%; border-collapse: collapse; } td { padding: 2px 0; } .right { text-align: right; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="center no-print" style="margin-bottom:12px;">
        <button onclick="window.print()" style="background:#f97316;color:#fff;border:0;padding:8px 16px;border-radius:6px;cursor:pointer;font-weight:bold;">Print Closing Report</button>
    </div>
    <div class="sheet">
        <div class="center"><strong>{{ setting('restaurant_name', 'Restaurant365') }}</strong><br>CASHIER CLOSING REPORT<br>{{ $shift->branch?->name }}</div>
        <div class="hr"></div>
        <div>Register: {{ $shift->register?->name }}</div>
        <div>Cashier: {{ $shift->user?->name }}</div>
        <div>Opened: {{ $shift->opened_at->format('Y-m-d H:i') }}</div>
        <div>Closed: {{ $shift->closed_at?->format('Y-m-d H:i') ?? 'OPEN' }}</div>
        <div class="hr"></div>
        <table>
            <tr><td>Opening Balance</td><td class="right">{{ number_format($shift->opening_balance, 2) }}</td></tr>
            <tr><td>Cash Sales</td><td class="right">{{ number_format($shift->total_cash_sales, 2) }}</td></tr>
            <tr><td>Card Sales</td><td class="right">{{ number_format($shift->total_card_sales, 2) }}</td></tr>
            <tr><td>Bank Transfers</td><td class="right">{{ number_format($shift->total_bank_sales, 2) }}</td></tr>
            <tr><td>QR Payments</td><td class="right">{{ number_format($shift->total_qr_sales, 2) }}</td></tr>
            <tr><td>Total Refunds</td><td class="right">-{{ number_format($shift->total_refunds, 2) }}</td></tr>
        </table>
        <div class="hr"></div>
        <table>
            <tr><td><strong>Expected Cash</strong></td><td class="right"><strong>{{ number_format($shift->expected_cash, 2) }}</strong></td></tr>
            <tr><td>Actual Counted</td><td class="right">{{ number_format($shift->actual_cash ?? 0, 2) }}</td></tr>
            <tr><td><strong>Variance</strong></td><td class="right"><strong>{{ number_format($shift->variance ?? 0, 2) }}</strong></td></tr>
        </table>
        @if($shift->closing_notes)<div class="hr"></div><div>Notes: {{ $shift->closing_notes }}</div>@endif
    </div>
</body>
</html>
