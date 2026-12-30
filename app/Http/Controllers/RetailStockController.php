<?php

namespace App\Http\Controllers;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RetailStockController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'tracked');
        $search = trim((string) $request->query('search', ''));

        $allItems = MenuItem::with('category')->where('is_active', true)->orderBy('name')->get();
        $tracked = $allItems->where('track_retail_stock', true);

        $stats = [
            'tracked_count' => $tracked->count(),
            'total_units' => (float) $tracked->sum('stock_quantity'),
            'healthy_count' => $tracked->filter(fn ($i) => (float) $i->stock_quantity > (float) $i->low_stock_threshold)->count(),
            'low_count' => $tracked->filter(fn ($i) => (float) $i->stock_quantity > 0 && (float) $i->stock_quantity <= (float) $i->low_stock_threshold)->count(),
            'sold_out_count' => $tracked->filter(fn ($i) => (float) $i->stock_quantity <= 0)->count(),
            'all_count' => $allItems->count(),
        ];

        $items = match ($filter) {
            'healthy' => $tracked->filter(fn ($i) => (float) $i->stock_quantity > (float) $i->low_stock_threshold),
            'low' => $tracked->filter(fn ($i) => (float) $i->stock_quantity > 0 && (float) $i->stock_quantity <= (float) $i->low_stock_threshold),
            'sold_out' => $tracked->filter(fn ($i) => (float) $i->stock_quantity <= 0),
            'all' => $allItems,
            default => $tracked,
        };

        if ($search !== '') {
            $q = Str::lower($search);
            $items = $items->filter(fn ($i) => str_contains(Str::lower($i->name), $q) || str_contains(Str::lower($i->sku ?? ''), $q));
        }

        $categories = MenuCategory::where('is_active', true)->orderBy('sort_order')->get();

        return view('inventory.retail', [
            'items' => $items->values(),
            'stats' => $stats,
            'filter' => $filter,
            'search' => $search,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:menu_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:40', 'unique:menu_items,sku'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'numeric', 'min:0'],
            'low_stock_threshold' => ['required', 'numeric', 'min:0'],
            'stock_unit' => ['required', 'string', 'max:30'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $cat = MenuCategory::findOrFail($data['category_id']);
        $slug = Str::slug($data['name']);
        if (MenuItem::where('slug', $slug)->exists()) {
            $slug .= '-' . rand(100, 999);
        }

        $imagePath = $cat->image ?: '/images/menu/beverages.svg';
        if ($request->hasFile('image')) {
            $imagePath = '/storage/' . $request->file('image')->store('menu', 'public');
        }

        $item = MenuItem::create([
            'category_id' => $cat->id,
            'sku' => !empty($data['sku']) ? $data['sku'] : ('RET-' . strtoupper(Str::random(4))),
            'name' => $data['name'],
            'slug' => $slug,
            'image' => $imagePath,
            'base_price' => $data['base_price'],
            'cost_price' => $data['cost_price'] ?? 0,
            'kitchen_station' => $cat->kitchen_station ?: 'Bar Station',
            'prep_time_minutes' => 2,
            'is_available' => (float) $data['stock_quantity'] > 0,
            'is_online_visible' => true,
            'is_active' => true,
            'track_retail_stock' => true,
            'is_packaged_good' => true,
            'stock_quantity' => $data['stock_quantity'],
            'low_stock_threshold' => $data['low_stock_threshold'],
            'stock_unit' => $data['stock_unit'],
        ]);

        AuditLogService::log('created', 'inventory', "Added retail product {$item->name}", $item);
        return back()->with('success', "Retail product '{$item->name}' added with {$item->stock_quantity} {$item->stock_unit}.");
    }

    public function addStock(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0.01'],
        ]);
        $newQty = (float) $menuItem->stock_quantity + (float) $data['quantity'];
        $menuItem->update([
            'stock_quantity' => $newQty,
            'is_available' => $newQty > 0 ? true : $menuItem->is_available,
            'track_retail_stock' => true,
            'is_packaged_good' => true,
        ]);
        AuditLogService::log('retail_stock_added', 'inventory', "Added +{$data['quantity']} {$menuItem->stock_unit} to {$menuItem->name}", $menuItem);
        return back()->with('success', "Added {$data['quantity']} {$menuItem->stock_unit} to {$menuItem->name}. New balance: {$newQty}.");
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'stock_quantity' => ['required', 'numeric', 'min:0'],
            'low_stock_threshold' => ['required', 'numeric', 'min:0'],
            'stock_unit' => ['required', 'string', 'max:30'],
            'base_price' => ['required', 'numeric', 'min:0'],
        ]);
        $menuItem->update([
            ...$data,
            'is_packaged_good' => $request->boolean('is_packaged_good', true),
        ]);
        AuditLogService::log('retail_stock_updated', 'inventory', "Updated retail stock settings for {$menuItem->name}", $menuItem);
        return back()->with('success', "Updated {$menuItem->name}.");
    }

    public function toggle(MenuItem $menuItem)
    {
        $next = !$menuItem->track_retail_stock;
        $menuItem->update([
            'track_retail_stock' => $next,
            'is_packaged_good' => $next ? true : $menuItem->is_packaged_good,
        ]);
        return back()->with('success', $next ? "Tracking enabled for {$menuItem->name}." : "Tracking disabled for {$menuItem->name}.");
    }
}
