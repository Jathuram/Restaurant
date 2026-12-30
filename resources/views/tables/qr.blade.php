<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><title>QR Menu — Table {{ $table->table_number }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-6">
    <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
        <div class="text-lg font-bold text-slate-900">{{ setting('restaurant_name', 'Restaurant365') }}</div>
        <div class="text-xs text-slate-500">{{ $table->branch?->name }}</div>
        <div class="mt-4 text-3xl font-black text-orange-500">Table {{ $table->table_number }}</div>
        <div class="my-5 flex justify-center">{!! $svg !!}</div>
        <p class="text-xs font-medium text-slate-600">Scan to browse menu &amp; order directly to your table.</p>
        <p class="mt-2 break-all font-mono text-[10px] text-slate-400">{{ $url }}</p>
        <button onclick="window.print()" class="r365-btn-primary mt-5 w-full no-print">Print QR Stand</button>
    </div>
</body>
</html>
