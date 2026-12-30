<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\BranchContextService;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class PrintDesignerController extends Controller
{
    public static function defaultTemplate(string $type = 'bill'): array
    {
        $logoPath = SettingService::get('print_logo_path', null) ?: '/images/restaurant365-logo.png';
        $restaurantName = (string) setting('restaurant_name', 'Restaurant365');

        if ($type === 'kot') {
            return [
                'paper_width' => '80',
                'font_family' => "'Courier New', monospace",
                'header_font_family' => "",
                'font_size' => 12,
                'line_height' => 1.4,
                'padding' => 14,
                'accent_color' => '#1c1d52',
                'text_color' => '#000000',
                'divider_style' => 'dashed',
                'border_style' => 'none',
                'header_align' => 'center',
                'show_logo' => false,
                'logo_width' => 64,
                'logo_align' => 'center',
                'logo_radius' => 12,
                'logo_grayscale' => true,
                'custom_title' => 'KITCHEN ORDER TICKET',
                'custom_subtitle' => '',
                'header_note' => '',
                'footer_text' => '--- Prepare with care ---',
                'footer_subtext' => '',
                'promo_badge' => '',
                'show_qr' => false,
                'qr_label' => 'Kitchen Copy',
                'qr_text' => '',
                'logo_url' => $logoPath,
                'fields' => [
                    'show_branch' => true,
                    'show_priority' => true,
                    'show_table_banner' => true,
                    'show_order_no' => true,
                    'show_date' => true,
                    'show_waiter' => true,
                    'show_station' => true,
                    'show_customer' => false,
                    'show_modifiers' => true,
                    'show_notes' => true,
                    'show_kitchen_note' => true,
                    'show_item_count' => true,
                    'show_footer' => true,
                ],
                'blocks' => [
                    ['id' => 'logo', 'label' => 'Logo', 'enabled' => false],
                    ['id' => 'header', 'label' => 'Ticket Title', 'enabled' => true],
                    ['id' => 'divider_1', 'label' => 'Divider Line', 'enabled' => true],
                    ['id' => 'priority', 'label' => 'Rush / Priority Banner', 'enabled' => true],
                    ['id' => 'table_banner', 'label' => 'Table / Order Type', 'enabled' => true],
                    ['id' => 'meta', 'label' => 'Order Meta Info', 'enabled' => true],
                    ['id' => 'divider_2', 'label' => 'Divider Line', 'enabled' => true],
                    ['id' => 'items', 'label' => 'Ordered Items & Add-ons', 'enabled' => true],
                    ['id' => 'kitchen_note', 'label' => 'Kitchen Note', 'enabled' => true],
                    ['id' => 'item_summary', 'label' => 'Total Items Count', 'enabled' => true],
                    ['id' => 'footer', 'label' => 'Footer Message', 'enabled' => true],
                ],
            ];
        }

        return [
            'paper_width' => '80',
            'font_family' => "'Courier New', monospace",
            'header_font_family' => "",
            'font_size' => 11.5,
            'line_height' => 1.45,
            'padding' => 14,
            'accent_color' => '#1c1d52',
            'text_color' => '#000000',
            'divider_style' => 'dashed',
            'border_style' => 'none',
            'header_align' => 'center',
            'show_logo' => true,
            'logo_width' => 72,
            'logo_align' => 'center',
            'logo_radius' => 12,
            'logo_grayscale' => false,
            'custom_title' => $restaurantName,
            'custom_subtitle' => (string) setting('tagline', 'All F&B Solutions'),
            'header_note' => '',
            'footer_text' => (string) setting('receipt_header', 'Thank you for dining with us!'),
            'footer_subtext' => (string) setting('receipt_footer', 'Powered by Restaurant365'),
            'promo_badge' => '',
            'show_qr' => false,
            'qr_label' => 'Scan for Digital Menu',
            'qr_text' => url('/digital-menu'),
            'logo_url' => $logoPath,
            'fields' => [
                'show_branch' => true,
                'show_address' => true,
                'show_phone' => true,
                'show_vat' => true,
                'show_invoice_no' => true,
                'show_order_no' => true,
                'show_date' => true,
                'show_cashier' => true,
                'show_waiter' => false,
                'show_table' => true,
                'show_customer' => true,
                'show_modifiers' => true,
                'show_notes' => true,
                'show_subtotal' => true,
                'show_discounts' => true,
                'show_service_charge' => true,
                'show_tax' => true,
                'show_delivery' => true,
                'show_payments' => true,
                'show_change' => true,
                'show_balance' => true,
                'show_footer' => true,
                'show_qr' => false,
            ],
            'blocks' => [
                ['id' => 'logo', 'label' => 'Logo', 'enabled' => true],
                ['id' => 'header', 'label' => 'Business Header', 'enabled' => true],
                ['id' => 'divider_1', 'label' => 'Divider Line', 'enabled' => true],
                ['id' => 'meta', 'label' => 'Invoice & Order Info', 'enabled' => true],
                ['id' => 'divider_2', 'label' => 'Divider Line', 'enabled' => true],
                ['id' => 'items', 'label' => 'Items Table & Add-ons', 'enabled' => true],
                ['id' => 'divider_3', 'label' => 'Divider Line', 'enabled' => true],
                ['id' => 'totals', 'label' => 'Totals & Tax Breakdown', 'enabled' => true],
                ['id' => 'divider_4', 'label' => 'Divider Line', 'enabled' => true],
                ['id' => 'payments', 'label' => 'Payments & Balance', 'enabled' => true],
                ['id' => 'promo', 'label' => 'Promo / Custom Box', 'enabled' => false],
                ['id' => 'qr', 'label' => 'QR Code', 'enabled' => false],
                ['id' => 'footer', 'label' => 'Footer & Thank You', 'enabled' => true],
            ],
        ];
    }

    public static function getTemplate(string $type = 'bill', ?int $branchId = null): array
    {
        $defaults = self::defaultTemplate($type);
        $key = $type === 'kot' ? 'kot_template' : 'bill_template';
        $saved = SettingService::get($key, null, $branchId);
        $logoPath = SettingService::get('print_logo_path', null) ?: '/images/restaurant365-logo.png';

        if (!is_array($saved) || empty($saved)) {
            $defaults['logo_url'] = $logoPath;
            return $defaults;
        }

        $merged = array_merge($defaults, $saved);
        $merged['fields'] = array_merge($defaults['fields'], $saved['fields'] ?? []);
        $merged['blocks'] = !empty($saved['blocks']) && is_array($saved['blocks']) ? $saved['blocks'] : $defaults['blocks'];
        $merged['logo_url'] = $logoPath;

        return $merged;
    }

    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $billTemplate = self::getTemplate('bill', $branchId);
        $kotTemplate = self::getTemplate('kot', $branchId);

        $sampleOrder = Order::with(['items.modifiers', 'payments', 'table', 'customer', 'cashier', 'waiter', 'branch', 'invoice'])
            ->where('branch_id', $branchId)
            ->latest()
            ->first();

        return view('settings.print-designer', compact(
            'billTemplate',
            'kotTemplate',
            'sampleOrder',
            'branchId'
        ));
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:bill,kot'],
            'template' => ['required', 'array'],
        ]);

        $type = $data['type'];
        $defaults = self::defaultTemplate($type);
        $input = $data['template'];

        $sanitized = [
            'paper_width' => in_array((string) ($input['paper_width'] ?? '80'), ['58', '80'], true) ? (string) $input['paper_width'] : '80',
            'font_family' => substr((string) ($input['font_family'] ?? $defaults['font_family']), 0, 120),
            'header_font_family' => substr((string) ($input['header_font_family'] ?? ''), 0, 120),
            'font_size' => max(8.5, min(18, (float) ($input['font_size'] ?? $defaults['font_size']))),
            'line_height' => max(1.1, min(2.2, (float) ($input['line_height'] ?? $defaults['line_height']))),
            'padding' => max(4, min(32, (int) ($input['padding'] ?? $defaults['padding']))),
            'accent_color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($input['accent_color'] ?? '')) ? $input['accent_color'] : '#1c1d52',
            'text_color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($input['text_color'] ?? '')) ? $input['text_color'] : '#000000',
            'divider_style' => in_array($input['divider_style'] ?? 'dashed', ['dashed', 'solid', 'dotted', 'double'], true) ? $input['divider_style'] : 'dashed',
            'border_style' => in_array($input['border_style'] ?? 'none', ['none', 'solid', 'dashed', 'double'], true) ? $input['border_style'] : 'none',
            'header_align' => in_array($input['header_align'] ?? 'center', ['left', 'center', 'right'], true) ? $input['header_align'] : 'center',
            'show_logo' => !empty($input['show_logo']),
            'logo_width' => max(32, min(220, (int) ($input['logo_width'] ?? $defaults['logo_width']))),
            'logo_align' => in_array($input['logo_align'] ?? 'center', ['left', 'center', 'right'], true) ? $input['logo_align'] : 'center',
            'logo_radius' => max(0, min(50, (int) ($input['logo_radius'] ?? 12))),
            'logo_grayscale' => !empty($input['logo_grayscale']),
            'custom_title' => substr((string) ($input['custom_title'] ?? ''), 0, 120),
            'custom_subtitle' => substr((string) ($input['custom_subtitle'] ?? ''), 0, 160),
            'header_note' => substr((string) ($input['header_note'] ?? ''), 0, 240),
            'footer_text' => substr((string) ($input['footer_text'] ?? ''), 0, 240),
            'footer_subtext' => substr((string) ($input['footer_subtext'] ?? ''), 0, 240),
            'promo_badge' => substr((string) ($input['promo_badge'] ?? ''), 0, 240),
            'show_qr' => !empty($input['show_qr']),
            'qr_label' => substr((string) ($input['qr_label'] ?? 'Scan for Digital Menu'), 0, 80),
            'qr_text' => substr((string) ($input['qr_text'] ?? ''), 0, 200),
            'fields' => [],
            'blocks' => [],
        ];

        foreach ($defaults['fields'] as $fk => $fv) {
            $sanitized['fields'][$fk] = isset($input['fields'][$fk]) ? (bool) $input['fields'][$fk] : $fv;
        }

        $allowedBlockIds = array_column($defaults['blocks'], 'id');
        $seen = [];
        foreach (($input['blocks'] ?? []) as $blk) {
            $bid = (string) ($blk['id'] ?? '');
            if (!in_array($bid, $allowedBlockIds, true) || isset($seen[$bid])) {
                continue;
            }
            $seen[$bid] = true;
            $sanitized['blocks'][] = [
                'id' => $bid,
                'label' => substr((string) ($blk['label'] ?? $bid), 0, 60),
                'enabled' => !empty($blk['enabled']),
            ];
        }
        // Ensure any newly introduced default blocks are preserved
        foreach ($defaults['blocks'] as $defBlk) {
            if (!isset($seen[$defBlk['id']])) {
                $sanitized['blocks'][] = $defBlk;
            }
        }

        $settingKey = $type === 'kot' ? 'kot_template' : 'bill_template';
        SettingService::set($settingKey, $sanitized, 'printing', 'json');

        return response()->json([
            'ok' => true,
            'message' => ($type === 'kot' ? 'KOT Ticket' : 'Bill / Receipt') . ' design saved successfully!',
            'template' => self::getTemplate($type),
        ]);
    }

    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp,gif', 'max:2048'],
        ]);

        $dir = public_path('uploads');
        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        // Remove previous print logo file if stored locally
        $oldPath = SettingService::get('print_logo_path', null);
        if ($oldPath && str_starts_with($oldPath, '/uploads/print-logo-')) {
            $fullOld = public_path(ltrim($oldPath, '/'));
            if (File::exists($fullOld)) {
                File::delete($fullOld);
            }
        }

        $file = $request->file('logo');
        $ext = strtolower($file->getClientOriginalExtension());
        $filename = 'print-logo-' . time() . '.' . $ext;
        $file->move($dir, $filename);

        $url = '/uploads/' . $filename;
        SettingService::set('print_logo_path', $url, 'printing', 'string');

        return response()->json([
            'ok' => true,
            'url' => $url,
            'message' => 'Logo uploaded!',
        ]);
    }

    public function removeLogo()
    {
        $oldPath = SettingService::get('print_logo_path', null);
        if ($oldPath && str_starts_with($oldPath, '/uploads/print-logo-')) {
            $fullOld = public_path(ltrim($oldPath, '/'));
            if (File::exists($fullOld)) {
                File::delete($fullOld);
            }
        }
        SettingService::set('print_logo_path', '', 'printing', 'string');

        return response()->json(['ok' => true, 'message' => 'Logo removed.']);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:bill,kot'],
        ]);
        $type = $data['type'];
        $settingKey = $type === 'kot' ? 'kot_template' : 'bill_template';
        SettingService::set($settingKey, self::defaultTemplate($type), 'printing', 'json');

        return response()->json([
            'ok' => true,
            'message' => ($type === 'kot' ? 'KOT Ticket' : 'Bill / Receipt') . ' reset to default.',
            'template' => self::getTemplate($type),
        ]);
    }
}
