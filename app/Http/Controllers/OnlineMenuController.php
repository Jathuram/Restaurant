<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CustomerFeedback;
use App\Models\DeliveryZone;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Services\OrderService;
use App\Services\SettingService;
use Illuminate\Http\Request;

class OnlineMenuController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function index(Request $request)
    {
        $branches = Branch::where('is_active', true)->orderByDesc('is_default')->get();
        $branchId = (int) ($request->query('branch_id') ?: ($branches->first()?->id ?? 1));
        $branch = $branches->firstWhere('id', $branchId) ?? $branches->first();

        return $this->renderMenu($branch, null, $branches);
    }

    public function qrTable(string $token)
    {
        $table = RestaurantTable::with('branch')->where('qr_token', $token)->firstOrFail();
        $branches = Branch::where('is_active', true)->get();
        return $this->renderMenu($table->branch, $table, $branches);
    }

    private function renderMenu(?Branch $branch, ?RestaurantTable $table, $branches)
    {
        $branchId = $branch?->id;
        $categories = MenuCategory::where('is_active', true)->orderBy('sort_order')->get();
        $items = MenuItem::with(['variations', 'modifiers', 'branchSettings', 'category'])
            ->where('is_active', true)
            ->where('is_online_visible', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($i) => $i->isAvailableForBranch($branchId))
            ->values()
            ->map(fn ($item) => [
                'id' => $item->id,
                'category_id' => $item->category_id,
                'name' => $item->name,
                'description' => $item->description,
                'image' => $item->image,
                'price' => $item->effectivePrice($branchId),
                'base_price' => (float) $item->base_price,
                'has_offer' => $item->offer_price !== null && $item->effectivePrice($branchId) < (float) $item->base_price,
                'is_veg' => $item->is_veg,
                'is_spicy' => $item->is_spicy,
                'prep_time' => $item->prep_time_minutes,
                'variations' => $item->variations->where('is_active', true)->map(fn ($v) => [
                    'id' => $v->id, 'name' => $v->name, 'price' => (float) $v->selling_price,
                ])->values(),
                'modifiers' => $item->modifiers->where('is_active', true)->map(fn ($m) => [
                    'id' => $m->id, 'name' => $m->name, 'price' => (float) $m->price,
                ])->values(),
            ]);

        $zones = DeliveryZone::where('branch_id', $branchId)->where('is_active', true)->get();
        $feedbacks = CustomerFeedback::where('is_public', true)->latest()->limit(6)->get();
        $taxRate = (float) SettingService::get('tax_rate', 8, $branchId);
        $serviceChargeRate = (float) SettingService::get('service_charge_rate', 10, $branchId);

        return view('online.menu', compact('branch', 'branches', 'table', 'categories', 'items', 'zones', 'feedbacks', 'taxRate', 'serviceChargeRate'));
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'order_type' => ['required', 'in:dine_in,takeaway,delivery'],
            'qr_token' => ['nullable', 'string'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'delivery_zone_id' => ['nullable', 'exists:delivery_zones,id'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'exists:menu_items,id'],
            'items.*.menu_variation_id' => ['nullable', 'exists:menu_variations,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:1'],
            'items.*.modifier_ids' => ['nullable', 'array'],
        ]);

        $tableId = null;
        $source = 'online';
        $branchId = (int) $data['branch_id'];

        if (!empty($data['qr_token'])) {
            $table = RestaurantTable::where('qr_token', $data['qr_token'])->first();
            if (!$table) {
                return response()->json(['ok' => false, 'message' => 'Invalid table QR code.'], 422);
            }
            $tableId = $table->id;
            $branchId = $table->branch_id;
            $source = 'qr';
        }

        $order = $this->orderService->createOrder([
            'branch_id' => $branchId,
            'order_type' => $source === 'qr' ? 'dine_in' : ($data['order_type'] === 'delivery' ? 'delivery' : 'online'),
            'order_source' => $source,
            'table_id' => $tableId,
            'delivery_zone_id' => $data['delivery_zone_id'] ?? null,
            'delivery_address' => $data['delivery_address'] ?? null,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'notes' => trim(($data['customer_name'] . ' (' . $data['customer_phone'] . ') ' . ($data['notes'] ?? ''))),
            'items' => $data['items'],
            'send_to_kitchen' => true,
        ]);

        return response()->json([
            'ok' => true,
            'order_number' => $order->order_number,
            'grand_total' => (float) $order->grand_total,
            'track_url' => route('online.track', ['order_number' => $order->order_number]),
        ], 201);
    }

    public function track(Request $request)
    {
        $order = null;
        if ($request->filled('order_number')) {
            $order = Order::with(['items', 'branch', 'table', 'deliveryOrder'])
                ->where('order_number', trim($request->order_number))
                ->first();
        }
        return view('online.track', compact('order'));
    }

    public function storeFeedback(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'order_number' => ['nullable', 'string'],
            'customer_name' => ['required', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'food_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'service_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        $order = !empty($data['order_number']) ? Order::where('order_number', $data['order_number'])->first() : null;
        CustomerFeedback::create([
            'branch_id' => $data['branch_id'],
            'order_id' => $order?->id,
            'customer_name' => $data['customer_name'],
            'rating' => $data['rating'],
            'food_rating' => $data['food_rating'] ?? $data['rating'],
            'service_rating' => $data['service_rating'] ?? $data['rating'],
            'comment' => $data['comment'],
            'is_public' => true,
        ]);

        return back()->with('success', 'Thank you for your feedback!');
    }
}
