@extends('layouts.app')
@section('title', 'System Settings')
@section('content')
<form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-2">
    @csrf @method('PUT')

    <div class="r365-card p-6 space-y-4">
        <h2 class="text-base font-bold text-slate-900">Business &amp; Localization</h2>
        <div><label class="r365-label">Restaurant Name</label><input name="restaurant_name" value="{{ $settings['general']['restaurant_name'] ?? 'Restaurant365' }}" class="r365-input"></div>
        <div><label class="r365-label">Tagline</label><input name="tagline" value="{{ $settings['general']['tagline'] ?? '' }}" class="r365-input"></div>
        <div><label class="r365-label">Address</label><input name="address" value="{{ $settings['general']['address'] ?? '' }}" class="r365-input"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="r365-label">Phone</label><input name="phone" value="{{ $settings['general']['phone'] ?? '' }}" class="r365-input"></div>
            <div><label class="r365-label">Email</label><input name="email" value="{{ $settings['general']['email'] ?? '' }}" class="r365-input"></div>
            <div><label class="r365-label">Currency</label><input name="currency" value="{{ $settings['general']['currency'] ?? 'LKR' }}" class="r365-input"></div>
            <div><label class="r365-label">Time Zone</label><input name="timezone" value="{{ $settings['general']['timezone'] ?? 'Asia/Colombo' }}" class="r365-input"></div>
        </div>
        <div><label class="r365-label">Logo Upload</label><input type="file" name="logo" accept="image/*" class="r365-input !py-1.5 !text-xs"></div>
    </div>

    <div class="r365-card p-6 space-y-4">
        <h2 class="text-base font-bold text-slate-900">Tax, Billing &amp; Inventory Rules</h2>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="r365-label">Default Tax Rate (%)</label><input type="number" step="0.01" name="tax_rate" value="{{ $settings['billing']['tax_rate'] ?? 8 }}" class="r365-input"></div>
            <div><label class="r365-label">Dine-In Service Charge (%)</label><input type="number" step="0.01" name="service_charge_rate" value="{{ $settings['billing']['service_charge_rate'] ?? 10 }}" class="r365-input"></div>
            <div><label class="r365-label">Invoice Prefix</label><input name="invoice_prefix" value="{{ $settings['billing']['invoice_prefix'] ?? 'INV' }}" class="r365-input"></div>
            <div><label class="r365-label">Loyalty Pts / LKR 100</label><input type="number" name="loyalty_points_per_100" value="{{ $settings['billing']['loyalty_points_per_100'] ?? 1 }}" class="r365-input"></div>
        </div>
        <div>
            <label class="r365-label">Stock Consumption Stage</label>
            <select name="stock_consumption_stage" class="r365-input">
                <option value="sent_to_kitchen" @selected(($settings['inventory']['stock_consumption_stage'] ?? '') === 'sent_to_kitchen')>When Sent to Kitchen (Recommended)</option>
                <option value="completed" @selected(($settings['inventory']['stock_consumption_stage'] ?? '') === 'completed')>When Order Completed</option>
            </select>
        </div>
        <div><label class="r365-label">KDS Delayed Indicator (minutes)</label><input type="number" name="kds_delayed_minutes" value="{{ $settings['kds']['kds_delayed_minutes'] ?? 15 }}" class="r365-input"></div>
        <div class="flex flex-wrap gap-6 pt-1 text-xs">
            <label class="flex items-center gap-2"><input type="checkbox" name="enable_online_ordering" value="1" @checked($settings['online']['enable_online_ordering'] ?? true) class="rounded"> Enable Online Ordering</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="enable_qr_ordering" value="1" @checked($settings['online']['enable_qr_ordering'] ?? true) class="rounded"> Enable QR Ordering</label>
        </div>
        <div class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 sm:grid-cols-3 sm:items-end">
            <label class="flex items-center gap-2 pb-2 text-xs"><input type="checkbox" name="backup_enabled" value="1" @checked($settings['backup']['backup_enabled'] ?? false) class="rounded"> Scheduled Backup Policy</label>
            <div>
                <label class="r365-label">Backup Frequency</label>
                <select name="backup_frequency" class="r365-input !py-1.5 !text-xs">
                    <option value="daily" @selected(($settings['backup']['backup_frequency'] ?? 'daily') === 'daily')>Daily</option>
                    <option value="weekly" @selected(($settings['backup']['backup_frequency'] ?? '') === 'weekly')>Weekly</option>
                </select>
            </div>
            <div>
                <label class="r365-label">Retention (Days)</label>
                <input type="number" min="1" max="365" name="backup_retention_days" value="{{ $settings['backup']['backup_retention_days'] ?? 30 }}" class="r365-input !py-1.5 !text-xs">
            </div>
        </div>
    </div>

    <div class="r365-card p-6 space-y-4 lg:col-span-2">
        <h2 class="text-base font-bold text-slate-900">Receipts &amp; Thermal Printer Configuration</h2>
        <div class="grid gap-4 md:grid-cols-3">
            <div><label class="r365-label">Receipt Header</label><input name="receipt_header" value="{{ $settings['receipt']['receipt_header'] ?? '' }}" class="r365-input"></div>
            <div><label class="r365-label">Receipt Footer</label><input name="receipt_footer" value="{{ $settings['receipt']['receipt_footer'] ?? '' }}" class="r365-input"></div>
            <div>
                <label class="r365-label">Default Paper Width</label>
                <select name="receipt_paper_width" class="r365-input">
                    <option value="80mm" @selected(($settings['receipt']['receipt_paper_width'] ?? '80mm') === '80mm')>80mm Thermal</option>
                    <option value="58mm" @selected(($settings['receipt']['receipt_paper_width'] ?? '') === '58mm')>58mm Thermal</option>
                </select>
            </div>
            <div>
                <label class="r365-label">Printer Driver Adapter</label>
                <select name="printer_driver" class="r365-input">
                    <option value="browser" @selected(($settings['printer']['printer_driver'] ?? 'browser') === 'browser')>Browser Print (Active)</option>
                    <option value="network_escpos" @selected(($settings['printer']['printer_driver'] ?? '') === 'network_escpos')>Network ESC/POS (Future Hardware)</option>
                    <option value="usb_escpos" @selected(($settings['printer']['printer_driver'] ?? '') === 'usb_escpos')>USB ESC/POS (Future Hardware)</option>
                </select>
            </div>
            <div><label class="r365-label">Network Printer IP</label><input name="printer_network_ip" value="{{ $settings['printer']['printer_network_ip'] ?? '192.168.1.200' }}" class="r365-input"></div>
            <div><label class="r365-label">Network Printer Port</label><input type="number" name="printer_network_port" value="{{ $settings['printer']['printer_network_port'] ?? 9100 }}" class="r365-input"></div>
        </div>
        <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
            Note: Browser-based printing is verified and active. USB/Network ESC/POS drivers are provided as a configurable integration layer and have not been tested against physical thermal printer hardware.
        </p>
        <div class="flex justify-end"><button type="submit" class="r365-btn-primary !px-6">Save All Settings</button></div>
    </div>
</form>
@endsection
