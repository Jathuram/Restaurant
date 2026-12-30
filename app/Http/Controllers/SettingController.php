<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\SettingService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = SettingService::allGrouped();
        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $fields = [
            'restaurant_name' => ['general', 'string'],
            'tagline' => ['general', 'string'],
            'address' => ['general', 'string'],
            'phone' => ['general', 'string'],
            'email' => ['general', 'string'],
            'currency' => ['general', 'string'],
            'timezone' => ['general', 'string'],
            'tax_rate' => ['billing', 'number'],
            'service_charge_rate' => ['billing', 'number'],
            'invoice_prefix' => ['billing', 'string'],
            'loyalty_points_per_100' => ['billing', 'number'],
            'receipt_header' => ['receipt', 'string'],
            'receipt_footer' => ['receipt', 'string'],
            'receipt_paper_width' => ['receipt', 'string'],
            'printer_driver' => ['printer', 'string'],
            'printer_network_ip' => ['printer', 'string'],
            'printer_network_port' => ['printer', 'number'],
            'stock_consumption_stage' => ['inventory', 'string'],
            'kds_delayed_minutes' => ['kds', 'number'],
            'enable_online_ordering' => ['online', 'boolean'],
            'enable_qr_ordering' => ['online', 'boolean'],
            'backup_enabled' => ['backup', 'boolean'],
            'backup_frequency' => ['backup', 'string'],
            'backup_retention_days' => ['backup', 'number'],
        ];

        foreach ($fields as $key => [$group, $type]) {
            if ($type === 'boolean') {
                SettingService::set($key, $request->boolean($key), $group, $type);
            } elseif ($request->has($key)) {
                SettingService::set($key, $request->input($key), $group, $type);
            }
        }

        if ($request->hasFile('logo')) {
            $request->validate(['logo' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
            $path = '/storage/' . $request->file('logo')->store('branding', 'public');
            SettingService::set('logo_url', $path, 'general', 'file');
        }

        AuditLogService::log('updated', 'settings', 'Updated system settings.');
        return back()->with('success', 'System settings saved successfully.');
    }
}
