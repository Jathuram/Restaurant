<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #0f172a; }
        h1 { color: #f97316; font-size: 18px; margin-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #e2e8f0; padding: 6px 8px; text-align: left; }
        th { background: #0f172a; color: #fff; font-size: 10px; }
    </style>
</head>
<body>
    <h1>{{ setting('restaurant_name', 'Restaurant365') }} — {{ $title }}</h1>
    <p>Period: {{ $dateFrom->toDateString() }} to {{ $dateTo->toDateString() }} | Generated: {{ now()->format('Y-m-d H:i') }} | Currency: {{ setting('currency', 'LKR') }}</p>
    <table>
        <thead><tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach($rows as $row)
                <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
